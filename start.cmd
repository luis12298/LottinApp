@echo off
title Servidor PHP

cd /d "%~dp0"

echo ==================================
echo       VERIFICANDO PROYECTO
echo ==================================
echo.
echo Carpeta actual:
echo %CD%
echo.

if not exist "%CD%\index.php" (
    echo ERROR: Windows no encuentra index.php
    echo.
    echo Archivos que comienzan con index:
    dir /b index.*
    pause
    exit /b
)

echo index.php encontrado correctamente.
echo Iniciando servidor...
echo.

start "" cmd /c "timeout /t 2 /nobreak >nul & start http://localhost:8000/index.php"

php -S localhost:8000 -t "%CD%"

pause