@echo off
setlocal
cd /d "%~dp0"

set "PHP="
where php >nul 2>nul && set "PHP=php"
if not defined PHP if exist "C:\Users\Suhaib Abid\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.NTS.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe" set "PHP=C:\Users\Suhaib Abid\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.NTS.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe"

if not defined PHP (
  echo PHP not found. Install it with: winget install PHP.PHP.NTS.8.4
  pause
  exit /b 1
)

echo SkillGrab running at http://127.0.0.1:8080
echo Close this window to stop the server.
start "" "http://127.0.0.1:8080/"
"%PHP%" -S 127.0.0.1:8080 -t "%~dp0"
