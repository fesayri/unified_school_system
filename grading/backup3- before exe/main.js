const { app, BrowserWindow } = require('electron');
const path = require('path');

let mainWindow;

function createWindow() {
    mainWindow = new BrowserWindow({
        width: 1280,
        height: 800,
        autoHideMenuBar: true,
        webPreferences: {
            nodeIntegration: false,
            contextIsolation: true
        },
        icon: path.join(__dirname, 'public/favicon.ico')
    });

    // Start the express server dynamically inside the Electron wrapper so routes still persist.
    require('./app.js');

    // Wait slightly to ensure Express completes its bind to port 3000
    setTimeout(() => {
        mainWindow.loadURL('http://localhost:3000/index.html');
    }, 1000);

    mainWindow.on('closed', function () {
        mainWindow = null;
    });
}

// Give startup events to Electron
app.on('ready', createWindow);

app.on('window-all-closed', function () {
    if (process.platform !== 'darwin') {
        app.quit();
    }
});
