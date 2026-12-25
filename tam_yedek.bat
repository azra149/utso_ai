@echo off
chcp 65001 >nul
REM UTSO TAM YEDEK: veritabani + proje dosyalari (.env dahil) tek zip, Masaustune kaydedilir.
REM Cift tiklayarak calistirin. XAMPP'ta MySQL ACIK olmali.
cd /d "%~dp0"

for /f "usebackq delims=" %%i in (`powershell -NoProfile -Command "Get-Date -Format yyyyMMdd_HHmm"`) do set "TARIH=%%i"
for /f "usebackq delims=" %%d in (`powershell -NoProfile -Command "[Environment]::GetFolderPath('Desktop')"`) do set "MASA=%%d"

set "HEDEF=%MASA%\UTSO_YEDEK_%TARIH%"
mkdir "%HEDEF%"

echo [1/3] Veritabani yedekleniyor...
C:\xampp\mysql\bin\mysqldump.exe -u root utso_ai_db > "%HEDEF%\veritabani.sql"
if errorlevel 1 (
  echo HATA: Veritabani yedeklenemedi. XAMPP'ta MySQL acik mi kontrol edin.
  pause
  exit /b 1
)

echo [2/3] Proje dosyalari kopyalaniyor ^(vendor ve node_modules haric^)...
robocopy "%~dp0." "%HEDEF%\proje" /E /XD vendor node_modules yedekler /XF *.log /NFL /NDL /NJH /NJS /NP >nul

echo [3/3] Zip yapiliyor...
powershell -NoProfile -Command "Compress-Archive -Path '%HEDEF%\*' -DestinationPath '%HEDEF%.zip' -Force"
if errorlevel 1 (
  echo HATA: Zip yapilamadi. Klasor Masaustunde duruyor: %HEDEF%
  pause
  exit /b 1
)
rmdir /s /q "%HEDEF%"

echo.
echo TAMAM. Yedek: %HEDEF%.zip
echo UYARI: Bu zip .env ^(gizli anahtarlar^) icerir. Kimseyle paylasma, GitHub'a yukleme.
pause
