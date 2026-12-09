@echo off
REM Procesador de fotos y videos del catalogo (cola de Laravel): quita fondos y arma los giros 360.
REM Si se corta (por ejemplo, MySQL todavia apagado), espera 15 segundos y vuelve a arrancar.
cd /d "%~dp0"
:inicio
C:\php\8.4\php.exe artisan queue:work --timeout=900 --sleep=3
ping -n 16 127.0.0.1 >nul
goto inicio
