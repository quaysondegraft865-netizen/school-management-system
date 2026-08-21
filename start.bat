@echo off
echo Starting School Management System...
echo.

echo Starting Apache...
net start Apache2 >nul 2>&1 || echo Apache may already be running or needs to be started manually
echo.

echo Starting MySQL...
net start MySQL >nul 2>&1 || echo MySQL may already be running or needs to be started manually
echo.

echo School Management System is ready!
echo Open your browser and go to: http://localhost/school/login.php
echo Press any key to exit...
pause >nul