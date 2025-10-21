@echo off
REM Batch file to export all files from sanitary folder
REM Usage: export_all_files.bat [destination_path]

setlocal enabledelayedexpansion

REM Set source path
set "SOURCE_PATH=C:\xampp\htdocs\sanitary"

REM Check if destination path is provided
if "%~1"=="" (
    echo ERROR: Please provide destination path
    echo Usage: export_all_files.bat "C:\path\to\destination"
    echo Example: export_all_files.bat "C:\backup\sanitary_export"
    pause
    exit /b 1
)

set "DEST_PATH=%~1"

REM Validate source path
if not exist "%SOURCE_PATH%" (
    echo ERROR: Source path does not exist: %SOURCE_PATH%
    pause
    exit /b 1
)

REM Create destination directory if it doesn't exist
if not exist "%DEST_PATH%" (
    echo Creating destination directory: %DEST_PATH%
    mkdir "%DEST_PATH%"
)

echo.
echo ========================================
echo Sanitary System Export Tool
echo ========================================
echo Source: %SOURCE_PATH%
echo Destination: %DEST_PATH%
echo ========================================
echo.

REM Copy all files and folders
echo Starting export process...
echo This may take a few minutes depending on the number of files...
echo.

xcopy "%SOURCE_PATH%\*" "%DEST_PATH%\" /E /H /C /I /Y

if %ERRORLEVEL% EQU 0 (
    echo.
    echo ========================================
    echo Export completed successfully!
    echo ========================================
    echo Files copied to: %DEST_PATH%
    echo.
    
    REM Create a simple summary
    echo Creating export summary...
    (
        echo Sanitary System Export Summary
        echo =============================
        echo Export Date: %DATE% %TIME%
        echo Source: %SOURCE_PATH%
        echo Destination: %DEST_PATH%
        echo.
        echo Export completed successfully!
        echo You can now copy this folder to your desired location.
    ) > "%DEST_PATH%\export_summary.txt"
    
    echo Export summary saved to: %DEST_PATH%\export_summary.txt
    echo.
    echo You can now copy the exported folder to your desired location.
) else (
    echo.
    echo ERROR: Export failed with error code %ERRORLEVEL%
    echo Please check the paths and try again.
)

echo.
pause
