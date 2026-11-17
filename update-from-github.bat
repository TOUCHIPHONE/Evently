@echo off
setlocal
cd /d "%~dp0"
set "PATH=C:\xampp\php;%PATH%"
where git >nul 2>nul || (echo Install Git for Windows. & exit /b 1)
where composer >nul 2>nul || (echo Install Composer. & exit /b 1)
if not exist .git (echo No Git repository. Set up origin first. & exit /b 1)
for /f "delims=" %%a in ('git status --porcelain') do (echo ERROR: Uncommitted local files. Stopping safely. & exit /b 1)
git fetch origin main || exit /b 1
git merge --ff-only origin/main || (echo ERROR: Cannot fast-forward. Changes were not overwritten. & exit /b 1)
call composer install --no-interaction --prefer-dist || exit /b 1
"C:\xampp\php\php.exe" artisan migrate --force || exit /b 1
"C:\xampp\php\php.exe" artisan optimize:clear || exit /b 1
"C:\xampp\php\php.exe" artisan storage:link

echo Evently update completed. Reload the browser.
