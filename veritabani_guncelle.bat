@echo off
REM UTSO: veritabanini gunceller (eksik alanlari ekler). Cift tiklayin.
REM Once XAMPP Control Panel'de MySQL'in "Running" (yesil) oldugundan emin olun.
cd /d "%~dp0"
echo Veritabani guncelleniyor...
php artisan migrate --force
if errorlevel 1 (
  echo.
  echo HATA: Guncelleme yapilamadi.
  echo XAMPP Control Panel'i acin, MySQL satirinda Start'a basin, sonra bu dosyayi tekrar cift tiklayin.
  pause
  exit /b 1
)
php artisan route:clear
php artisan view:clear
php artisan config:clear
echo.
echo Tamam. Sistem guncel.
pause
