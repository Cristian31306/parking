@echo off
title INSTALADOR PARKIALPP - CONFIGURACION INICIAL
echo =======================================================
echo           INSTALADOR AUTOMATICO DE PARKIAPP
echo =======================================================
echo.

:: Verificar si existe .env, si no, crearlo
if not exist .env (
    echo [1/5] Creando archivo de configuracion .env...
    copy .env.example .env
) else (
    echo [1/5] El archivo .env ya existe. saltando...
)

echo [2/5] Instalando dependencias de PHP (Composer)...
call composer install

echo [3/5] Instalando dependencias de Javascript (NPM)...
call npm install

echo [4/5] Configurando Base de Datos (SQLite)...
:: Crear el archivo sqlite si no existe
if not exist database\database.sqlite (
    type nul > database\database.sqlite
)
call php artisan key:generate
call php artisan migrate:fresh --seed

echo [5/5] Compilando archivos de diseño (Vite)...
call npm run build

echo.
echo =======================================================
echo        INSTALACION COMPLETADA EXITOSAMENTE
echo =======================================================
echo.
echo Puedes entrar con las credenciales por defecto:
echo USUARIO: admin
echo CLAVE: 123456
echo.
echo IMPORTANTE: Ahora usa 'iniciar.bat' para abrir la app.
echo =======================================================
pause
