@echo off
setlocal
cd /d "%~dp0"
if not exist "C:\xampp\php\php.exe" (echo ERROR: Install XAMPP first. & pause & exit /b 1)
set "PATH=C:\xampp\php;%PATH%"
where composer >nul 2>nul
if errorlevel 1 (echo ERROR: Composer not found. Install Composer for Windows. & pause & exit /b 1)
if not exist .env copy .env.example .env
call composer install --no-interaction
if errorlevel 1 goto error
for /f "tokens=1,* delims==" %%A in ('findstr /B "APP_KEY=" .env') do (if not "%%B"=="" goto skipkey)
"C:\xampp\php\php.exe" artisan key:generate
if errorlevel 1 goto error
:skipkey
"C:\xampp\php\php.exe" artisan migrate --seed --force
if errorlevel 1 goto error
"C:\xampp\php\php.exe" artisan storage:link
"C:\xampp\php\php.exe" artisan evently:admin
if errorlevel 1 goto error
echo.
echo READY. Double-click start-evently.bat
pause
exit /b 0
:error
echo Setup failed. Check .env database credentials, PHP extensions and Composer.
pause
exit /b 1
