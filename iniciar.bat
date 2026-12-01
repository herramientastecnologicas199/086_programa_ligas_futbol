@echo off
chcp 65001 >nul
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" set "PHP=php"
echo.
echo Plataforma de liga
echo Abre http://localhost:8080
echo Administrador: admin  /  Admin123!
echo Otras cuentas de prueba: README.md
echo.
start "" http://localhost:8080/login
"%PHP%" -S localhost:8080 -t public public/router.php
pause
