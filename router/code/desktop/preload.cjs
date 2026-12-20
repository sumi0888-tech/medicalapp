const {contextBridge,ipcRenderer}=require('electron');contextBridge.exposeInMainWorld('router',{qrControl:(mode,limit)=>ipcRenderer.invoke('router:qr-control',mode,limit),status:()=>ipcRenderer.invoke('router:status'),service:a=>ipcRenderer.invoke('router:service',a),config:()=>ipcRenderer.invoke('router:config'),save:c=>ipcRenderer.invoke('router:save',c),validateMapping:c=>ipcRenderer.invoke('router:validate-mapping',c),openQueries:()=>ipcRenderer.invoke('router:open-queries')});


