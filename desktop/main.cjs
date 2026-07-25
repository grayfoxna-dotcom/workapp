const {
    app,
    BrowserWindow,
    ipcMain,
    Menu,
    nativeImage,
    screen,
    session,
    shell,
    Tray,
} = require('electron');
const { spawn } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');

const DEFAULT_SERVER_URL = process.env.APPWORK_URL || 'http://127.0.0.1:8000';
const DEFAULT_PROJECT_PATH = process.env.APPWORK_PROJECT_PATH || 'C:\\laragon\\www\\workapp';
const BACKGROUND_MODE = process.argv.includes('--background');
const SYNC_INTERVAL_MS = 15_000;

let mainWindow;
let tray;
let webProcess;
let realtimeProcess;
let syncTimer;
let csrfToken;
let activeUserId;
let isQuitting = false;

const stickyWindows = new Map();
const reminderWindows = new Map();
const noteCache = new Map();
const positionTimers = new Map();

if (!app.requestSingleInstanceLock()) {
    app.quit();
} else {
    app.on('second-instance', () => showMainWindow());
}

const configPath = () => path.join(app.getPath('userData'), 'config.json');
const brandIconPath = () => app.isPackaged
    ? path.join(process.resourcesPath, 'Images', 'kbtech-icon.png')
    : path.join(__dirname, '..', 'public', 'Images', 'kbtech-icon.png');

function normalizeServerUrl(value) {
    const url = new URL(String(value || '').trim());

    if (!['http:', 'https:'].includes(url.protocol)) {
        throw new Error('Địa chỉ máy chủ phải bắt đầu bằng http:// hoặc https://');
    }

    url.pathname = '/';
    url.search = '';
    url.hash = '';

    return url.toString().replace(/\/$/, '');
}

function readServerUrl() {
    try {
        const config = JSON.parse(fs.readFileSync(configPath(), 'utf8'));
        return normalizeServerUrl(config.serverUrl);
    } catch {
        return DEFAULT_SERVER_URL;
    }
}

function writeServerUrl(value) {
    const serverUrl = normalizeServerUrl(value);
    fs.mkdirSync(path.dirname(configPath()), { recursive: true });
    fs.writeFileSync(configPath(), JSON.stringify({ serverUrl }, null, 2), { encoding: 'utf8', mode: 0o600 });
    return serverUrl;
}

function findPhpExecutable() {
    const candidates = [];

    if (process.env.APPWORK_PHP_PATH) {
        candidates.push(process.env.APPWORK_PHP_PATH);
    }

    const laragonPhpRoot = 'C:\\laragon\\bin\\php';
    try {
        const laragonVersions = fs.readdirSync(laragonPhpRoot, { withFileTypes: true })
            .filter((entry) => entry.isDirectory() && entry.name.startsWith('php-'))
            .map((entry) => entry.name)
            .sort()
            .reverse();

        for (const version of laragonVersions) {
            candidates.push(path.join(laragonPhpRoot, version, 'php.exe'));
        }
    } catch {
        // Laragon may be installed elsewhere; fall back to PATH below.
    }

    return candidates.find((candidate) => fs.existsSync(candidate)) || 'php';
}

async function serverIsHealthy(serverUrl) {
    try {
        const response = await fetch(`${serverUrl}/up`, { signal: AbortSignal.timeout(2500) });
        return response.ok;
    } catch {
        return false;
    }
}

async function ensureLocalBackend(serverUrl) {
    const url = new URL(serverUrl);
    const isLocal = ['127.0.0.1', 'localhost'].includes(url.hostname);

    if (!isLocal || await serverIsHealthy(serverUrl)) return;

    const projectPath = DEFAULT_PROJECT_PATH;
    if (!fs.existsSync(path.join(projectPath, 'artisan'))) return;
    const phpExecutable = findPhpExecutable();

    webProcess = spawn(phpExecutable, ['artisan', 'serve', '--host=127.0.0.1', '--port=8000'], {
        cwd: projectPath,
        windowsHide: true,
        stdio: 'ignore',
    });
    realtimeProcess = spawn(phpExecutable, ['artisan', 'reverb:start', '--host=127.0.0.1', '--port=8080'], {
        cwd: projectPath,
        windowsHide: true,
        stdio: 'ignore',
    });
    webProcess.on('error', () => {});
    realtimeProcess.on('error', () => {});

    for (let attempt = 0; attempt < 12; attempt++) {
        if (await serverIsHealthy(serverUrl)) return;
        await new Promise((resolve) => setTimeout(resolve, 350));
    }
}

async function openApp() {
    const serverUrl = readServerUrl();
    await ensureLocalBackend(serverUrl);

    try {
        await mainWindow.loadURL(serverUrl, {
            userAgent: `${mainWindow.webContents.getUserAgent()} AppWorkDesktop/1.3`,
        });
    } catch {
        await mainWindow.loadFile(path.join(__dirname, 'offline.html'));
        if (!BACKGROUND_MODE) mainWindow.show();
    }
}

function showMainWindow(route = null) {
    if (!mainWindow) return;

    if (route) {
        const destination = `${readServerUrl()}${route.startsWith('/') ? route : `/${route}`}`;
        if (mainWindow.webContents.getURL() !== destination) {
            mainWindow.loadURL(destination);
        }
    }

    mainWindow.show();
    mainWindow.restore();
    mainWindow.focus();
}

function createWindow() {
    mainWindow = new BrowserWindow({
        width: 1440,
        height: 900,
        minWidth: 1024,
        minHeight: 680,
        show: false,
        backgroundColor: '#f7f6f1',
        title: 'AppWork',
        icon: brandIconPath(),
        autoHideMenuBar: true,
        webPreferences: {
            preload: path.join(__dirname, 'preload.cjs'),
            contextIsolation: true,
            nodeIntegration: false,
            sandbox: true,
            webSecurity: true,
            spellcheck: true,
        },
    });

    mainWindow.once('ready-to-show', () => {
        if (!BACKGROUND_MODE) mainWindow.show();
    });
    mainWindow.on('close', (event) => {
        if (!isQuitting) {
            event.preventDefault();
            mainWindow.hide();
        }
    });
    mainWindow.webContents.setWindowOpenHandler(({ url }) => {
        if (url.startsWith('https://') || url.startsWith('http://')) {
            shell.openExternal(url);
        }
        return { action: 'deny' };
    });
    mainWindow.webContents.on('will-navigate', (event, destination) => {
        const allowedOrigin = new URL(readServerUrl()).origin;
        const destinationUrl = new URL(destination);

        if (destinationUrl.protocol === 'file:' || destinationUrl.origin === allowedOrigin) {
            return;
        }

        event.preventDefault();
        if (['http:', 'https:'].includes(destinationUrl.protocol)) {
            shell.openExternal(destination);
        }
    });

    openApp();
}

function createTray() {
    const trayIcon = nativeImage.createFromPath(brandIconPath()).resize({ width: 16, height: 16 });
    tray = new Tray(trayIcon);
    tray.setToolTip('AppWork · Stick note & nhắc việc');
    tray.setContextMenu(Menu.buildFromTemplate([
        { label: 'Mở AppWork', click: () => showMainWindow() },
        { label: 'Mở Stick note', click: () => showMainWindow('/sticky-notes') },
        { label: 'Đồng bộ ngay', click: () => syncStickyNotes() },
        { type: 'separator' },
        {
            label: 'Thoát hoàn toàn',
            click: () => {
                isQuitting = true;
                app.quit();
            },
        },
    ]));
    tray.on('double-click', () => showMainWindow());
}

async function desktopRequest(endpoint, options = {}) {
    const headers = {
        Accept: 'application/json',
        ...(options.body ? { 'Content-Type': 'application/json' } : {}),
        ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
        ...(options.headers || {}),
    };

    const response = await session.defaultSession.fetch(`${readServerUrl()}${endpoint}`, {
        ...options,
        credentials: 'include',
        headers,
    });

    if (response.status === 401 || response.status === 403 || response.status === 419 || response.redirected) {
        if (response.status === 419) mainWindow?.webContents.reload();
        return null;
    }

    if (!response.ok) {
        throw new Error(`AppWork server returned ${response.status}`);
    }

    return response.status === 204 ? {} : response.json();
}

function colorHex(color) {
    return {
        yellow: '#fbe99a',
        rose: '#f5c1bb',
        blue: '#c4def5',
        green: '#c2e3cb',
        violet: '#d5c6ed',
    }[color] || '#fbe99a';
}

function suggestedStickyPosition(note, index) {
    const display = screen.getPrimaryDisplay().workArea;
    const width = Number(note.window_width) || 320;
    const height = Number(note.window_height) || 270;

    return {
        x: Number.isInteger(note.position_x)
            ? note.position_x
            : Math.max(display.x, display.x + display.width - width - 24 - (index % 3) * 28),
        y: Number.isInteger(note.position_y)
            ? note.position_y
            : Math.max(display.y, display.y + 24 + (index % 5) * 34),
        width,
        height,
    };
}

function createStickyWindow(note, index) {
    const bounds = suggestedStickyPosition(note, index);
    const window = new BrowserWindow({
        ...bounds,
        minWidth: 260,
        minHeight: 190,
        maxWidth: 700,
        maxHeight: 700,
        frame: false,
        alwaysOnTop: true,
        skipTaskbar: true,
        resizable: true,
        show: false,
        backgroundColor: colorHex(note.color),
        title: note.title,
        icon: brandIconPath(),
        webPreferences: {
            preload: path.join(__dirname, 'sticky-preload.cjs'),
            contextIsolation: true,
            nodeIntegration: false,
            sandbox: true,
            webSecurity: true,
        },
    });

    window.appworkNoteId = note.id;
    window.setAlwaysOnTop(true, 'floating');
    window.setVisibleOnAllWorkspaces(true, { visibleOnFullScreen: true });
    window.once('ready-to-show', () => window.showInactive());
    window.webContents.on('did-finish-load', () => window.webContents.send('sticky:data', note));
    window.on('move', () => schedulePositionSave(window));
    window.on('resize', () => schedulePositionSave(window));
    window.on('closed', () => stickyWindows.delete(note.id));
    window.loadFile(path.join(__dirname, 'sticky.html'));

    stickyWindows.set(note.id, window);
}

function createReminderWindow(note, index) {
    const display = screen.getPrimaryDisplay().workArea;
    const width = 430;
    const height = 420;
    const window = new BrowserWindow({
        x: Math.max(display.x, display.x + display.width - width - 25 - (index % 3) * 22),
        y: Math.max(display.y, display.y + display.height - height - 25 - (index % 3) * 22),
        width,
        height,
        frame: false,
        alwaysOnTop: true,
        skipTaskbar: false,
        resizable: false,
        show: false,
        backgroundColor: '#11100d',
        title: `Nhắc việc · ${note.title}`,
        icon: brandIconPath(),
        webPreferences: {
            preload: path.join(__dirname, 'sticky-preload.cjs'),
            contextIsolation: true,
            nodeIntegration: false,
            sandbox: true,
            webSecurity: true,
        },
    });

    window.appworkNoteId = note.id;
    window.appworkReminder = true;
    window.setAlwaysOnTop(true, 'screen-saver');
    window.once('ready-to-show', () => {
        window.show();
        window.focus();
        window.flashFrame(true);
    });
    window.webContents.on('did-finish-load', () => window.webContents.send('sticky:data', note));
    window.on('closed', () => reminderWindows.delete(note.id));
    window.loadFile(path.join(__dirname, 'reminder.html'));

    reminderWindows.set(note.id, window);
}

function schedulePositionSave(window) {
    const noteId = window.appworkNoteId;
    clearTimeout(positionTimers.get(noteId));

    positionTimers.set(noteId, setTimeout(() => {
        if (window.isDestroyed()) return;
        const [position_x, position_y] = window.getPosition();
        const [window_width, window_height] = window.getSize();
        performNoteAction(noteId, {
            action: 'position',
            position_x,
            position_y,
            window_width,
            window_height,
        }).catch(() => {});
    }, 700));
}

async function performNoteAction(noteId, payload) {
    const result = await desktopRequest(`/desktop/sticky-notes/${noteId}/action`, {
        method: 'POST',
        body: JSON.stringify(payload),
    });

    if (result) await syncStickyNotes();
    return result;
}

async function syncStickyNotes() {
    if (!csrfToken || !activeUserId) return;

    try {
        const feed = await desktopRequest('/desktop/sticky-notes/feed');
        if (!feed) return;

        const pinnedIds = new Set(feed.pinned.map((note) => note.id));
        const dueIds = new Set(feed.due.map((note) => note.id));

        [...feed.pinned, ...feed.due].forEach((note) => noteCache.set(note.id, note));

        for (const [noteId, window] of stickyWindows) {
            if (!pinnedIds.has(noteId)) {
                window.destroy();
            }
        }
        feed.pinned.forEach((note, index) => {
            const window = stickyWindows.get(note.id);
            if (window && !window.isDestroyed()) {
                window.webContents.send('sticky:data', note);
            } else {
                createStickyWindow(note, index);
            }
        });

        for (const [noteId, window] of reminderWindows) {
            if (!dueIds.has(noteId)) {
                window.destroy();
            }
        }
        feed.due.forEach((note, index) => {
            if (!reminderWindows.has(note.id)) createReminderWindow(note, index);
        });
    } catch {
        // The next interval retries automatically; note data remains safe on the server.
    }
}

function stopOwnedServices() {
    clearInterval(syncTimer);
    webProcess?.kill();
    realtimeProcess?.kill();
}

app.whenReady().then(() => {
    session.defaultSession.setPermissionRequestHandler((_webContents, _permission, callback) => callback(false));
    Menu.setApplicationMenu(null);
    createWindow();
    createTray();
    syncTimer = setInterval(syncStickyNotes, SYNC_INTERVAL_MS);

    if (app.isPackaged) {
        app.setLoginItemSettings({
            openAtLogin: true,
            path: process.execPath,
            args: ['--background'],
        });
    }

    app.on('activate', () => {
        if (!mainWindow) createWindow();
        showMainWindow();
    });
});

app.on('window-all-closed', () => {
    // AppWork stays in the system tray so reminder windows continue to work.
});

app.on('before-quit', () => {
    isQuitting = true;
    stopOwnedServices();
});

ipcMain.handle('config:get', () => ({ serverUrl: readServerUrl() }));
ipcMain.handle('config:set', (_event, value) => ({ serverUrl: writeServerUrl(value) }));
ipcMain.handle('app:retry', async () => {
    await openApp();
    return true;
});
ipcMain.handle('desktop:sync-context', async (_event, context) => {
    if (!context || !Number.isInteger(Number(context.userId)) || typeof context.csrfToken !== 'string') {
        return false;
    }

    activeUserId = Number(context.userId);
    csrfToken = context.csrfToken;
    await syncStickyNotes();
    return true;
});
ipcMain.handle('desktop:refresh-notes', async () => {
    await syncStickyNotes();
    return true;
});
ipcMain.handle('sticky:action', async (event, payload) => {
    const window = BrowserWindow.fromWebContents(event.sender);
    const noteId = window?.appworkNoteId;
    if (!noteId || !payload || typeof payload.action !== 'string') return null;

    const result = await performNoteAction(noteId, payload);
    if (result && ['complete', 'snooze', 'dismiss', 'unpin'].includes(payload.action)) {
        window.destroy();
    }

    return result;
});
ipcMain.handle('sticky:open-app', (event) => {
    const window = BrowserWindow.fromWebContents(event.sender);
    const noteId = window?.appworkNoteId;
    showMainWindow(noteId ? `/sticky-notes?note=${noteId}` : '/sticky-notes');
    return true;
});
