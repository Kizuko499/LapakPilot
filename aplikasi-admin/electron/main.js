const { app, BrowserWindow, Menu, shell, session } = require('electron');
const path = require('path');
const fs = require('fs');

const ASAL = process.env.LAPAKPILOT_ADMIN_URL || 'https://lapakpilot.my.id';
let jendela = null;
let urlTertunda = null;
let splash = null;
let splashAnimSelesai = false;
let webSiap = false;

function urlDariDeepLink(nilai) {
  try {
    const u = new URL(nilai);
    if (u.protocol === 'lapakpilotadmin:') {
      const jalur = u.hostname && u.hostname !== 'lapakpilot.my.id' ? `/admin/${u.hostname}${u.pathname || ''}` : (u.pathname && u.pathname.startsWith('/admin') ? u.pathname : '/admin/masuk');
      return new URL(jalur + u.search + u.hash, ASAL).toString();
    }
    if (u.origin === ASAL && (u.pathname === '/admin' || u.pathname.startsWith('/admin/') || u.pathname.startsWith('/api/admin/'))) return u.toString();
  } catch (_) {}
  return null;
}

function berkasKeadaan() { return path.join(app.getPath('userData'), 'jendela.json'); }
function bacaKeadaan() {
  try { return JSON.parse(fs.readFileSync(berkasKeadaan(), 'utf8')); }
  catch (_) { return { width: 1280, height: 800 }; }
}
function simpanKeadaan() {
  if (!jendela || jendela.isDestroyed()) return;
  try { fs.writeFileSync(berkasKeadaan(), JSON.stringify(jendela.getBounds())); } catch (_) {}
}

function tutupSplash() {
  if (!splashAnimSelesai || !webSiap || !splash || splash.isDestroyed()) return;
  const w = splash; splash = null;
  let op = 1;
  const t = setInterval(() => {
    op -= 0.08;
    if (op <= 0 || w.isDestroyed()) { clearInterval(t); if (!w.isDestroyed()) w.close(); }
    else w.setOpacity(op);
  }, 30);
}

function buatSplash() {
  // White logo animation for every theme; main window loads the web behind it.
  splash = new BrowserWindow({
    width: 440, height: 560, frame: false, resizable: false, center: true,
    backgroundColor: '#f7faff', show: false, alwaysOnTop: true, roundedCorners: true,
    webPreferences: { contextIsolation: true, nodeIntegration: false, sandbox: true }
  });
  splash.loadFile(path.join(__dirname, 'splash.html'));
  splash.once('ready-to-show', () => splash.show());
  setTimeout(() => { splashAnimSelesai = true; tutupSplash(); }, 1400);
  setTimeout(() => { webSiap = true; tutupSplash(); }, 12000); // never trap
}

function buatJendela(urlAwal) {
  const keadaan = bacaKeadaan();
  jendela = new BrowserWindow({
    width: Math.max(390, keadaan.width || 1280),
    height: Math.max(640, keadaan.height || 800),
    x: keadaan.x, y: keadaan.y,
    minWidth: 360, minHeight: 560,
    title: 'LapakPilot Admin',
    icon: path.join(__dirname, 'assets', 'icon.png'),
    backgroundColor: '#f7faff',
    autoHideMenuBar: true,
    show: false,
    webPreferences: {
      contextIsolation: true,
      nodeIntegration: false,
      sandbox: true,
      spellcheck: true
    }
  });
  Menu.setApplicationMenu(null);
  jendela.once('ready-to-show', () => jendela.show());
  jendela.webContents.once('did-finish-load', () => { webSiap = true; tutupSplash(); });
  jendela.on('resize', simpanKeadaan);
  jendela.on('move', simpanKeadaan);
  jendela.on('closed', () => { jendela = null; });

  const izinkanNavigasi = (event, url) => {
    try {
      const u = new URL(url);
      if ((u.origin === ASAL && (u.pathname === '/admin' || u.pathname.startsWith('/admin/') || u.pathname.startsWith('/api/admin/'))) || u.protocol === 'about:') return;
      event.preventDefault();
      if (u.protocol === 'https:' || u.protocol === 'http:') shell.openExternal(url);
    } catch (_) { event.preventDefault(); }
  };
  jendela.webContents.on('will-navigate', izinkanNavigasi);
  jendela.webContents.setWindowOpenHandler(({ url }) => {
    try {
      const u = new URL(url);
      if (u.origin === ASAL && (u.pathname === '/admin' || u.pathname.startsWith('/admin/') || u.pathname.startsWith('/api/admin/'))) { jendela.loadURL(url); return { action: 'deny' }; }
      if (u.protocol === 'https:' || u.protocol === 'http:') shell.openExternal(url);
    } catch (_) {}
    return { action: 'deny' };
  });
  jendela.webContents.on('did-fail-load', (_e, kode, _ket, url, bingkaiUtama) => {
    if (bingkaiUtama && kode !== -3 && !String(url).startsWith('file:')) {
      jendela.loadFile(path.join(__dirname, 'offline.html'));
    }
  });
  jendela.webContents.on('page-title-updated', (e) => {
    e.preventDefault();
    jendela.setTitle('LapakPilot Admin');
  });
  jendela.loadURL(urlAwal || ASAL + '/admin/masuk');
}

if (!app.requestSingleInstanceLock()) {
  app.quit();
} else {
  app.on('second-instance', (_e, argv) => {
    const url = argv.map(urlDariDeepLink).find(Boolean);
    if (jendela) {
      if (jendela.isMinimized()) jendela.restore();
      jendela.focus();
      if (url) jendela.loadURL(url);
    }
  });
  app.on('open-url', (e, url) => {
    e.preventDefault();
    const tujuan = urlDariDeepLink(url);
    if (jendela && tujuan) jendela.loadURL(tujuan); else urlTertunda = tujuan;
  });
  app.whenReady().then(() => {
    app.setAsDefaultProtocolClient('lapakpilotadmin');
    session.defaultSession.setPermissionRequestHandler((wc, izin, callback) => {
      let internal = false;
      try { internal = new URL(wc.getURL()).origin === ASAL; } catch (_) {}
      callback(internal && ['media', 'notifications', 'clipboard-sanitized-write'].includes(izin));
    });
    session.defaultSession.on('will-download', (_e, item) => {
      item.setSaveDialogOptions({ title: 'Simpan berkas LapakPilot Admin', defaultPath: item.getFilename() });
    });
    const dariArgv = process.argv.map(urlDariDeepLink).find(Boolean);
    buatSplash();
    buatJendela(urlTertunda || dariArgv);
    app.on('activate', () => { if (BrowserWindow.getAllWindows().length === 0) buatJendela(); });
  });
  app.on('window-all-closed', () => { if (process.platform !== 'darwin') app.quit(); });
}
