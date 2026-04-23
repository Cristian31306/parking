@echo off
title PARKIAPP - SERVIDOR ACTIVO
echo =======================================================
echo           INICIANDO SERVIDOR DE PARKIAPP
echo =======================================================
echo.
echo El programa se esta ejecutando...
echo NO CIERRES ESTA VENTANA mientras uses el sistema.
echo.
echo URL de acceso: http://127.0.0.1:8000
echo.
echo =======================================================
:: Abrir el navegador automaticamente
start http://127.0.0.1:8000
:: Correr el servidor
php artisan serve
pause
