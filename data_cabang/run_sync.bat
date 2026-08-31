@echo off

echo ========================================
echo   AUTO SYNC CABANG RAJA EMAS
echo ========================================
echo.

set PHP="C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe"
set SCRIPT="C:\laragon\www\hr_raja_emas\data_cabang\sync_cabang.php"

echo Menjalankan PHP...
echo.

%PHP% %SCRIPT%

echo.
echo ========================================
echo   SYNC SELESAI
echo ========================================
pause