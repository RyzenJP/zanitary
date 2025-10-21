# PowerShell Script to Export All Files from Sanitary Folder
# This script will copy all files and folders from the sanitary directory to a destination folder

param(
    [Parameter(Mandatory=$true)]
    [string]$DestinationPath,
    
    [Parameter(Mandatory=$false)]
    [string]$SourcePath = "C:\xampp\htdocs\sanitary"
)

# Function to copy files with progress
function Copy-FilesWithProgress {
    param(
        [string]$Source,
        [string]$Destination
    )
    
    Write-Host "Starting export from: $Source" -ForegroundColor Green
    Write-Host "Destination: $Destination" -ForegroundColor Green
    Write-Host "----------------------------------------" -ForegroundColor Yellow
    
    # Create destination directory if it doesn't exist
    if (!(Test-Path $Destination)) {
        New-Item -ItemType Directory -Path $Destination -Force | Out-Null
        Write-Host "Created destination directory: $Destination" -ForegroundColor Cyan
    }
    
    # Get all files and folders
    $items = Get-ChildItem -Path $Source -Recurse -Force
    
    $totalItems = $items.Count
    $currentItem = 0
    
    Write-Host "Total items to copy: $totalItems" -ForegroundColor Yellow
    Write-Host "----------------------------------------" -ForegroundColor Yellow
    
    foreach ($item in $items) {
        $currentItem++
        $progress = [math]::Round(($currentItem / $totalItems) * 100, 2)
        
        # Calculate relative path
        $relativePath = $item.FullName.Substring($Source.Length + 1)
        $destinationPath = Join-Path $Destination $relativePath
        
        try {
            if ($item.PSIsContainer) {
                # It's a directory
                if (!(Test-Path $destinationPath)) {
                    New-Item -ItemType Directory -Path $destinationPath -Force | Out-Null
                }
                Write-Host "[$progress%] Created directory: $relativePath" -ForegroundColor Blue
            } else {
                # It's a file
                $destinationDir = Split-Path $destinationPath -Parent
                if (!(Test-Path $destinationDir)) {
                    New-Item -ItemType Directory -Path $destinationDir -Force | Out-Null
                }
                Copy-Item -Path $item.FullName -Destination $destinationPath -Force
                Write-Host "[$progress%] Copied file: $relativePath" -ForegroundColor Green
            }
        }
        catch {
            Write-Host "[$progress%] ERROR copying: $relativePath - $($_.Exception.Message)" -ForegroundColor Red
        }
    }
    
    Write-Host "----------------------------------------" -ForegroundColor Yellow
    Write-Host "Export completed!" -ForegroundColor Green
    Write-Host "Files copied to: $Destination" -ForegroundColor Green
}

# Main execution
try {
    # Validate source path
    if (!(Test-Path $SourcePath)) {
        Write-Host "ERROR: Source path does not exist: $SourcePath" -ForegroundColor Red
        exit 1
    }
    
    # Validate destination path
    $destinationParent = Split-Path $DestinationPath -Parent
    if (!(Test-Path $destinationParent)) {
        Write-Host "ERROR: Destination parent directory does not exist: $destinationParent" -ForegroundColor Red
        exit 1
    }
    
    # Start the copy process
    Copy-FilesWithProgress -Source $SourcePath -Destination $DestinationPath
    
    # Create a summary file
    $summaryPath = Join-Path $DestinationPath "export_summary.txt"
    $summary = @"
Sanitary System Export Summary
=============================
Export Date: $(Get-Date)
Source: $SourcePath
Destination: $DestinationPath

Directory Structure:
- Main PHP files: $(Get-ChildItem -Path $SourcePath -Filter "*.php" | Measure-Object).Count files
- HTML files: $(Get-ChildItem -Path $SourcePath -Filter "*.html" | Measure-Object).Count files
- CSS files: $(Get-ChildItem -Path $SourcePath -Recurse -Filter "*.css" | Measure-Object).Count files
- JavaScript files: $(Get-ChildItem -Path $SourcePath -Recurse -Filter "*.js" | Measure-Object).Count files
- Image files: $(Get-ChildItem -Path $SourcePath -Recurse -Include "*.jpg","*.png","*.gif","*.svg" | Measure-Object).Count files
- SQL files: $(Get-ChildItem -Path $SourcePath -Filter "*.sql" | Measure-Object).Count files
- Markdown files: $(Get-ChildItem -Path $SourcePath -Filter "*.md" | Measure-Object).Count files

Key Directories:
- ajax/ - AJAX handlers
- api/ - API endpoints
- assets/ - CSS, JS, images, fonts
- config/ - Configuration files
- device/ - Device integration
- includes/ - PHP includes and services
- js/ - JavaScript files
- modals/ - Modal components
- partials/ - Partial templates
- phpmailer/ - Email library
- public/ - Public assets
- scripts/ - Utility scripts
- tests/ - Test files
- uploads/ - User uploaded files

Total files exported: $(Get-ChildItem -Path $SourcePath -Recurse -File | Measure-Object).Count
Total directories exported: $(Get-ChildItem -Path $SourcePath -Recurse -Directory | Measure-Object).Count
"@
    
    $summary | Out-File -FilePath $summaryPath -Encoding UTF8
    Write-Host "Export summary saved to: $summaryPath" -ForegroundColor Cyan
    
} catch {
    Write-Host "ERROR: $($_.Exception.Message)" -ForegroundColor Red
    exit 1
}

Write-Host "`nExport process completed successfully!" -ForegroundColor Green
Write-Host "You can now copy the exported folder to your desired location." -ForegroundColor Yellow
