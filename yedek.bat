@echo off
REM UTSO veritabani yedegi (XAMPP). Cift tiklayin ya da terminalde: yedek.bat
REM MySQL sifreniz varsa asagidaki satirda  -u root  yanina  -pSIFRENIZ  ekleyin (bosluk birakmadan).
set TARIH=%date:~-4%%date:~3,2%%date:~0,2%
if not exist yedekler mkdir yedekler
C:\xampp\mysql\bin\mysqldump.exe -u root utso_ai_db > yedekler\utso_%TARIH%.sql
if %errorlevel%==0 (
  echo Yedek alindi: yedekler\utso_%TARIH%.sql
) else (
  echo HATA: Yedek alinamadi. XAMPP yolunu ve MySQL'in acik oldugunu kontrol edin.
)
REM Dosyalar icin storage klasorunu de ayrica kopyalayin.
pause
