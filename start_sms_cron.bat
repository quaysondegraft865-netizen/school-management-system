@echo off
echo Starting SMS Cron...
"C:\xampp\php\php.exe" "C:\xampp\htdocs\school\sms_cron.php"
echo.
echo SMS Cron finished at %date% %time%
pause
