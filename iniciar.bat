@echo off
REM Enciende el sistema en esta computadora: la pagina (puerto 8000) y el procesador de fotos y videos (cola).
REM Antes, enciende MySQL en el panel de XAMPP.
cd /d "%~dp0"
REM Ajustes de PHP de este proyecto (videos de hasta 100 MB): carpeta php\r
set PHP_INI_SCAN_DIR=%~dp0php
start "Catalogo - servidor" C:\php\8.4\php.exe artisan serve
start "Catalogo - cola (fotos y videos)" C:\php\8.4\php.exe artisan queue:work --timeout=900
timeout /t 2 >nul
start "" http://127.0.0.1:8000/panel
