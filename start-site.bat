@echo off
title Online Shop Website
cd /d "%~dp0"
echo Online shop website is starting...
echo This PC:        http://127.0.0.1:8100
echo Phone / other:  http://YOUR-IP:8100   (see IPv4 Address below, same Wi-Fi)
ipconfig | findstr /i "IPv4"
echo Admin panel:    http://127.0.0.1:8100/admin
echo.
echo The shop software (start-server.bat) must also be running for stock and prices.
echo Keep this window open. Closing it stops the website.
"C:\xampp\php\php.exe" artisan serve --host=0.0.0.0 --port=8100
pause
