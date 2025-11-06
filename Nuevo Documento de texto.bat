@echo off
title Crear estructura MVC - Proyecto Gasolinera
color 0A

echo ================================
echo  CREANDO ESTRUCTURA DEL PROYECTO
echo ================================
echo.

REM ----- Directorio raíz -----
set ROOT=proyecto_gasolinera

REM Crear estructura principal
mkdir %ROOT%
cd %ROOT%

REM ----- PUBLIC -----
mkdir public
cd public
echo ^<?php echo "Sistema MVC Proyecto Gasolinera"; ?^> > index.php

mkdir css js img
cd css
type nul > main.css
type nul > login.css
type nul > register.css
type nul > user.css
type nul > admin.css
cd ..

cd js
type nul > main.js
type nul > login.js
type nul > register.js
type nul > user.js
type nul > admin.js
cd ..

mkdir img
cd img
type nul > logo.png
type nul > icon_user.png
mkdir combustibles
cd combustibles
type nul > gasolina.png
type nul > diesel.png
type nul > glp.png
cd ..\..\..

REM ----- APP -----
mkdir app
cd app

mkdir config models controllers views routes

REM Config
cd config
type nul > config.php
type nul > database.php
cd ..

REM Models
cd models
type nul > Usuario.php
type nul > Combustible.php
type nul > Turno.php
type nul > Lectura.php
type nul > Reporte.php
cd ..

REM Controllers
cd controllers
type nul > AuthController.php
type nul > AdminController.php
type nul > TurnoController.php
type nul > ReporteController.php
cd ..

REM Views
cd views

mkdir auth user admin includes error

cd auth
type nul > login.php
type nul > register.php
cd ..

cd user
type nul > dashboard.php
type nul > abrir_turno.php
type nul > cerrar_turno.php
type nul > reporte_final.php
cd ..

cd admin
type nul > dashboard.php
type nul > usuarios.php
type nul > combustibles.php
type nul > reportes.php
cd ..

cd includes
mkdir user admin

cd user
type nul > header_user.php
type nul > footer_user.php
cd ..

cd admin
type nul > header_admin.php
type nul > footer_admin.php
cd ..\..\

cd error
type nul > error404.php
type nul > error500.php
cd ..\..\

REM Routes
cd routes
type nul > web.php
cd ..\..

REM ----- DATABASE -----
mkdir database
cd database
type nul > esquema.sql
type nul > datos_iniciales.sql
cd ..

REM ----- STORAGE -----
mkdir storage
cd storage
mkdir reportes_pdf logs
cd .. 

REM Archivos raíz
type nul > .env.example
type nul > composer.json
type nul > README.md

echo.
echo ================================
echo  ESTRUCTURA CREADA CON EXITO ✅
echo  Carpeta: %cd%
echo ================================
pause
exit
