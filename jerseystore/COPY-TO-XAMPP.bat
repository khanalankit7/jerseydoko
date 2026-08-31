@echo off
setlocal EnableExtensions
set "SOURCE=%~dp0"
set "SOURCE=%SOURCE:~0,-1%"
set "TARGET=C:\xampp\htdocs\jerseystore"

if not exist "C:\xampp\htdocs\" (
  echo ERROR: C:\xampp\htdocs not found. Install XAMPP or fix the path inside this .bat file.
  pause
  exit /b 1
)

echo Copying from:
echo   %SOURCE%
echo To:
echo   %TARGET%
echo.

if not exist "%TARGET%" mkdir "%TARGET%"

robocopy "%SOURCE%" "%TARGET%" /E /XD .git /NFL /NDL /NJH /NJS /nc /ns /np
if errorlevel 8 (
  echo ERROR: robocopy failed.
  pause
  exit /b 1
)

echo.
echo Done. In your browser open EXACTLY:
echo   http://localhost/jerseystore/index.php
echo.
echo If Apache is not running, start it from the XAMPP Control Panel.
pause
