@echo off
REM UTSO gece yedegi (XAMPP). Cift tiklayin, terminalde yazin ya da Gorev Zamanlayici ile calistirin.
REM MySQL sifreniz varsa mysqldump satirinda  -u root  yanina  -pSIFRENIZ  ekleyin (bosluk birakmadan).
cd /d "%~dp0"
set TARIH=%date:~-4%%date:~3,2%%date:~0,2%
if not exist yedekler mkdir yedekler
C:\xampp\mysql\bin\mysqldump.exe -u root utso_ai_db > yedekler\utso_%TARIH%.sql
if %errorlevel%==0 (
  echo Yedek alindi: yedekler\utso_%TARIH%.sql
) else (
  echo HATA: Yedek alinamadi. XAMPP yolunu ve MySQL'in acik oldugunu kontrol edin.
)
REM Yuklenen dosyalar ve toplayici verisi
robocopy storage\app yedekler\storage_app /E /NFL /NDL /NJH /NJS /NP >nul
REM 14 gunden eski veritabani yedeklerini sil
forfiles /p yedekler /m utso_*.sql /d -14 /c "cmd /c del @path" >nul 2>&1