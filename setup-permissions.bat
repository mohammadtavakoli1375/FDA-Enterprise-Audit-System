@echo off
REM Script برای تنظیم سطح دسترسی فایل‌های سیستم در Windows
REM Run as Administrator

echo Setting up file permissions for FDA System on Windows...

REM تنظیم دسترسی برای IIS_IUSRS (برای IIS)
icacls "D:\FDA\database" /grant "IIS_IUSRS:(OI)(CI)M" /T
icacls "D:\FDA\logs" /grant "IIS_IUSRS:(OI)(CI)M" /T
icacls "D:\FDA\cache" /grant "IIS_IUSRS:(OI)(CI)M" /T
icacls "D:\FDA\backups" /grant "IIS_IUSRS:(OI)(CI)M" /T
icacls "D:\FDA\uploads" /grant "IIS_IUSRS:(OI)(CI)M" /T

REM محدود کردن دسترسی به فایل‌های حساس
icacls "D:\FDA\.env" /inheritance:r /grant "Administrators:F" /grant "SYSTEM:F"
icacls "D:\FDA\.env.production" /inheritance:r /grant "Administrators:F" /grant "SYSTEM:F"
icacls "D:\FDA\backend\config.secure.php" /inheritance:r /grant "Administrators:F" /grant "SYSTEM:F" /grant "IIS_IUSRS:R"

REM حذف دسترسی Users از فایل‌های حساس
icacls "D:\FDA\database" /remove "Users" /T
icacls "D:\FDA\logs" /remove "Users" /T
icacls "D:\FDA\cache" /remove "Users" /T
icacls "D:\FDA\backups" /remove "Users" /T

REM تنظیم دسترسی فقط خواندنی برای فایل‌های PHP
icacls "D:\FDA\backend" /grant "IIS_IUSRS:(OI)(CI)RX" /T
icacls "D:\FDA\api" /grant "IIS_IUSRS:(OI)(CI)RX" /T

echo File permissions set successfully!
echo Make sure to:
echo 1. Run this script as Administrator
echo 2. Adjust paths based on your installation
echo 3. Configure IIS application pool identity
echo 4. Test file operations after applying permissions

pause