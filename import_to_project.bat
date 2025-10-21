@echo off
REM Batch file to import/merge exported sanitary system into another project
REM Usage: import_to_project.bat [source_path] [target_project_path] [overwrite]

setlocal enabledelayedexpansion

REM Check parameters
if "%~1"=="" (
    echo ERROR: Please provide source path (exported sanitary folder)
    echo Usage: import_to_project.bat "C:\backup\sanitary_export" "C:\my_project" [overwrite]
    echo Example: import_to_project.bat "C:\backup\sanitary_export" "C:\xampp\htdocs\my_project"
    echo Example: import_to_project.bat "C:\backup\sanitary_export" "C:\xampp\htdocs\my_project" overwrite
    pause
    exit /b 1
)

if "%~2"=="" (
    echo ERROR: Please provide target project path
    echo Usage: import_to_project.bat "C:\backup\sanitary_export" "C:\my_project" [overwrite]
    pause
    exit /b 1
)

set "SOURCE_PATH=%~1"
set "TARGET_PATH=%~2"
set "OVERWRITE=%~3"
set "SANITARY_FOLDER=sanitary"

REM Validate source path
if not exist "%SOURCE_PATH%" (
    echo ERROR: Source path does not exist: %SOURCE_PATH%
    pause
    exit /b 1
)

REM Validate target path
if not exist "%TARGET_PATH%" (
    echo ERROR: Target project path does not exist: %TARGET_PATH%
    pause
    exit /b 1
)

set "FINAL_DEST=%TARGET_PATH%\%SANITARY_FOLDER%"

echo.
echo ========================================
echo Sanitary System Import/Merge Tool
echo ========================================
echo Source: %SOURCE_PATH%
echo Target Project: %TARGET_PATH%
echo Final Destination: %FINAL_DEST%
echo Overwrite Mode: %OVERWRITE%
echo ========================================
echo.

REM Create backup if destination exists
if exist "%FINAL_DEST%" (
    set "BACKUP_PATH=%FINAL_DEST%.backup.%date:~-4,4%%date:~-10,2%%date:~-7,2%_%time:~0,2%%time:~3,2%%time:~6,2%"
    set "BACKUP_PATH=!BACKUP_PATH: =0!"
    echo Creating backup at: !BACKUP_PATH!
    xcopy "%FINAL_DEST%" "!BACKUP_PATH!\" /E /H /C /I /Y >nul
    if !ERRORLEVEL! EQU 0 (
        echo Backup created successfully!
    ) else (
        echo WARNING: Failed to create backup
    )
    echo.
)

REM Create destination directory if it doesn't exist
if not exist "%FINAL_DEST%" (
    echo Creating destination directory: %FINAL_DEST%
    mkdir "%FINAL_DEST%"
)

echo Starting import process...
echo This may take a few minutes depending on the number of files...
echo.

REM Copy files with appropriate flags
if /i "%OVERWRITE%"=="overwrite" (
    echo Using OVERWRITE mode - existing files will be replaced
    xcopy "%SOURCE_PATH%\*" "%FINAL_DEST%\" /E /H /C /I /Y
) else (
    echo Using SAFE mode - existing files will be skipped
    echo WARNING: Some files may be skipped if they already exist
    xcopy "%SOURCE_PATH%\*" "%FINAL_DEST%\" /E /H /C /I
)

if %ERRORLEVEL% EQU 0 (
    echo.
    echo ========================================
    echo Import completed successfully!
    echo ========================================
    echo Files imported to: %FINAL_DEST%
    echo.
    
    REM Create integration report
    echo Creating integration report...
    (
        echo Sanitary System Integration Report
        echo =================================
        echo Integration Date: %DATE% %TIME%
        echo Source: %SOURCE_PATH%
        echo Target Project: %TARGET_PATH%
        echo Final Destination: %FINAL_DEST%
        echo Overwrite Mode: %OVERWRITE%
        echo.
        echo Integration completed successfully!
        echo.
        echo Next Steps:
        echo 1. Review the imported files
        echo 2. Update database configurations if needed
        echo 3. Update file paths in configuration files
        echo 4. Test the integrated application
        echo.
        echo Important Files to Check:
        echo - db.php ^(database connection^)
        echo - config/email_config.php ^(email settings^)
        echo - config/sms_config.php ^(SMS settings^)
        echo - phpmailer_config.php ^(email library config^)
        echo - Any files with hardcoded paths
        echo.
        if exist "!BACKUP_PATH!" (
            echo Backup created at: !BACKUP_PATH!
        )
    ) > "%TARGET_PATH%\sanitary_integration_report.txt"
    
    echo Integration report saved to: %TARGET_PATH%\sanitary_integration_report.txt
    echo.
    echo IMPORTANT: Check the integration report for next steps!
) else (
    echo.
    echo ERROR: Import failed with error code %ERRORLEVEL%
    echo Please check the paths and try again.
)

echo.
pause
