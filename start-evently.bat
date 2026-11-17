@echo off
setlocal
cd /d "%~dp0"
if not exist "C:\xampp\php\php.exe" (echo ERROR: XAMPP PHP is missing. & pause & exit /b 1)
echo Evently: http://127.0.0.1:8000
echo Ensure MySQL is started in XAMPP first.
"C:\xampp\php\php.exe" artisan serve --host=127.0.0.1 --port=8000
pause
