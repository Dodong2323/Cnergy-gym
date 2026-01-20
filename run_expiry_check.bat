@echo off
REM Automatic Expiry Checker - Windows Batch File
REM This script runs the automatic expiry checker
REM You can schedule this to run using Windows Task Scheduler

echo Starting automatic expiry check...
echo Time: %date% %time%

REM Change to the gym directory
cd /d "C:\Users\uygua\gym"

REM Run the PHP script
php api/automatic_expiry_checker.php

echo Expiry check completed.
echo Time: %date% %time%

REM Optional: Pause to see output (remove this line for scheduled tasks)
pause




