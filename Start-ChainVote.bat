@echo off
setlocal
cd /d "%~dp0"
set "CV_PHP="
if exist "D:\XAMPP\php\php.exe" set "CV_PHP=D:\XAMPP\php\php.exe"
if not defined CV_PHP if exist "C:\xampp\php\php.exe" set "CV_PHP=C:\xampp\php\php.exe"
if not defined CV_PHP for %%P in (php.exe) do set "CV_PHP=%%~$PATH:P"
if not defined CV_PHP (
  echo Could not find PHP. Open PowerShell here and run your XAMPP php.exe followed by start.php.
  pause
  exit /b 1
)
if /I "%~1"=="--phone" (
    "%CV_PHP%" "%~dp0start.php" --phone
) else (
    "%CV_PHP%" "%~dp0start.php"
)
if errorlevel 1 pause
