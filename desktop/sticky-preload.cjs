const { contextBridge, ipcRenderer } = require('electron');

contextBridge.exposeInMainWorld('appworkSticky', {
    onNote: (callback) => {
        ipcRenderer.removeAllListeners('sticky:data');
        ipcRenderer.on('sticky:data', (_event, note) => callback(note));
    },
    action: (payload) => ipcRenderer.invoke('sticky:action', payload),
    openApp: () => ipcRenderer.invoke('sticky:open-app'),
});
