const { app, BrowserWindow, dialog } = require("electron");
const { spawn } = require("child_process");
const path = require("path");
const fs = require("fs");
const net = require("net");

const PUERTO = 8765;
const HOST = "127.0.0.1";

let ventana = null;
let servidorPHP = null;

app.setAppUserModelId("com.marcador.desktop");

// Empaquetado: resources/icon.ico (extraResources). Desarrollo: build/icon.ico
function rutaIcono() {
  return app.isPackaged
    ? path.join(process.resourcesPath, "icon.ico")
    : path.join(__dirname, "build", "icon.ico");
}

function comprobarPuerto() {
  return new Promise(resolve => {
    const socket = net.createConnection({ host: HOST, port: PUERTO });

    socket.setTimeout(1000);

    socket.once("connect", () => {
      socket.destroy();
      resolve(true);
    });

    socket.once("error", () => {
      socket.destroy();
      resolve(false);
    });

    socket.once("timeout", () => {
      socket.destroy();
      resolve(false);
    });
  });
}

async function esperarPHP() {
  for (let i = 0; i < 80; i++) {
    if (servidorPHP && servidorPHP.exitCode !== null) {
      throw new Error("El servidor PHP se cerró inesperadamente.");
    }

    if (await comprobarPuerto()) {
      return;
    }

    await new Promise(resolve => setTimeout(resolve, 250));
  }

  throw new Error("PHP no respondió. Verifica php.exe y php.ini.");
}

function iniciarPHP() {
  // Empaquetado: carpeta resources. Desarrollo: carpeta del proyecto.
  const base = app.isPackaged ? process.resourcesPath : __dirname;

  const phpExe = path.join(base, "php", "php.exe");

  // Empaquetado: extraResources copia la web a resources/Marcador.
  // Desarrollo: index.php está en la raíz del proyecto.
  const carpetaWeb = app.isPackaged ? path.join(base, "Marcador") : base;

  if (!fs.existsSync(phpExe)) {
    throw new Error("No se encontró PHP: " + phpExe);
  }

  if (!fs.existsSync(path.join(carpetaWeb, "index.php"))) {
    throw new Error("No se encontró index.php en: " + carpetaWeb);
  }

  servidorPHP = spawn(
    phpExe,
    ["-S", `${HOST}:${PUERTO}`, "-t", carpetaWeb],
    {
      cwd: carpetaWeb,
      windowsHide: true,
      stdio: "ignore",
      env: { ...process.env, MARCADOR_DATA: app.getPath("userData") }
    }
  );

  servidorPHP.on("error", error => {
    console.error("Error iniciando PHP:", error);
  });
}

async function crearVentana() {
  try {
    iniciarPHP();
    await esperarPHP();

    ventana = new BrowserWindow({
      width: 1200,
      height: 800,
      minWidth: 800,
      minHeight: 600,
      show: false,
      autoHideMenuBar: true,
      title: "Marcador",
      icon: rutaIcono(),
      webPreferences: {
        nodeIntegration: false,
        contextIsolation: true,
        sandbox: true
      }
    });

    ventana.once("ready-to-show", () => {
      ventana.show();
    });

    ventana.on("closed", () => {
      ventana = null;
    });

    await ventana.loadURL(`http://${HOST}:${PUERTO}/index.php`);
  } catch (error) {
    dialog.showErrorBox("Error al iniciar Marcador", error.message);
    detenerPHP();
    app.quit();
  }
}

function detenerPHP() {
  if (servidorPHP && !servidorPHP.killed) {
    servidorPHP.kill();
  }
}

app.whenReady().then(crearVentana);

app.on("activate", () => {
  if (BrowserWindow.getAllWindows().length === 0) {
    crearVentana();
  }
});

app.on("before-quit", detenerPHP);

app.on("window-all-closed", () => {
  detenerPHP();

  if (process.platform !== "darwin") {
    app.quit();
  }
});