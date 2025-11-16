@echo off
echo ========================================
echo CollegeOLX - Windows Setup Helper
echo ========================================
echo.

echo Checking XAMPP installation...
if exist "C:\xampp\apache\bin\httpd.exe" (
    echo [OK] XAMPP found at C:\xampp
) else (
    echo [ERROR] XAMPP not found at C:\xampp
    echo Please install XAMPP first!
    echo Download from: https://www.apachefriends.org
    pause
    exit
)

echo.
echo Checking current location...
cd /d "%~dp0"
echo Current directory: %CD%

echo.
echo ========================================
echo Step 1: Copy files to XAMPP
echo ========================================
echo.
set /p COPY="Copy files to C:\xampp\htdocs\collegeolx? (Y/N): "
if /i "%COPY%"=="Y" (
    echo Creating directory...
    if not exist "C:\xampp\htdocs\collegeolx" mkdir "C:\xampp\htdocs\collegeolx"
    echo Copying files...
    xcopy /E /I /Y "%CD%\*" "C:\xampp\htdocs\collegeolx\"
    echo [OK] Files copied!
) else (
    echo Skipped. Make sure files are in C:\xampp\htdocs\collegeolx
)

echo.
echo ========================================
echo Step 2: Check XAMPP Services
echo ========================================
echo.
echo Please check XAMPP Control Panel:
echo - Apache should be RUNNING (green)
echo - MySQL should be RUNNING (green)
echo.
set /p CONTINUE="Are Apache and MySQL running? (Y/N): "
if /i not "%CONTINUE%"=="Y" (
    echo Please start XAMPP services first!
    echo Opening XAMPP Control Panel...
    start "" "C:\xampp\xampp-control.exe"
    pause
    exit
)

echo.
echo ========================================
echo Step 3: Database Setup
echo ========================================
echo.
echo IMPORTANT: You need to import the database manually:
echo 1. Open browser: http://localhost/phpmyadmin
echo 2. Click "Import" tab
echo 3. Choose file: database\seed.sql
echo 4. Click "Go"
echo.
set /p DB_DONE="Have you imported the database? (Y/N): "
if /i not "%DB_DONE%"=="Y" (
    echo Opening phpMyAdmin...
    start http://localhost/phpmyadmin
    pause
)

echo.
echo ========================================
echo Step 4: Test Website
echo ========================================
echo.
echo Opening website in browser...
timeout /t 2
start http://localhost/collegeolx

echo.
echo ========================================
echo Setup Complete!
echo ========================================
echo.
echo Next steps:
echo 1. Test the website: http://localhost/collegeolx
echo 2. Run setup checker: http://localhost/collegeolx/check_setup.php
echo 3. Login with: admin@example.com / Admin@123
echo.
echo For detailed instructions, see SETUP_GUIDE.md
echo.
pause


