const { contextBridge, ipcRenderer } = require('electron');

contextBridge.exposeInMainWorld('appworkDesktop', {
    getConfig: () => ipcRenderer.invoke('config:get'),
    setServerUrl: (serverUrl) => ipcRenderer.invoke('config:set', serverUrl),
    retry: () => ipcRenderer.invoke('app:retry'),
    syncContext: (context) => ipcRenderer.invoke('desktop:sync-context', context),
    refreshNotes: () => ipcRenderer.invoke('desktop:refresh-notes'),
});
