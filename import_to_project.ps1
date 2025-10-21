# PowerShell Script to Import/Merge Sanitary System into Another Project
# This script will merge the exported sanitary files into an existing project folder

param(
    [Parameter(Mandatory=$true)]
    [string]$SourcePath,
    
    [Parameter(Mandatory=$true)]
    [string]$TargetProjectPath,
    
    [Parameter(Mandatory=$false)]
    [switch]$OverwriteExisting = $false,
    
    [Parameter(Mandatory=$false)]
    [switch]$CreateBackup = $true,
    
    [Parameter(Mandatory=$false)]
    [string]$SanitarySubfolder = "sanitary"
)

# Function to create backup
function Create-Backup {
    param([string]$Path)
    
    $backupPath = "$Path.backup.$(Get-Date -Format 'yyyyMMdd_HHmmss')"
    Write-Host "Creating backup at: $backupPath" -ForegroundColor Yellow
    
    try {
        Copy-Item -Path $Path -Destination $backupPath -Recurse -Force
        Write-Host "Backup created successfully!" -ForegroundColor Green
        return $backupPath
    }
    catch {
        Write-Host "Failed to create backup: $($_.Exception.Message)" -ForegroundColor Red
        return $null
    }
}

# Function to merge files with conflict resolution
function Merge-FilesWithConflictResolution {
    param(
        [string]$Source,
        [string]$Destination,
        [bool]$Overwrite
    )
    
    Write-Host "Starting merge process..." -ForegroundColor Green
    Write-Host "Source: $Source" -ForegroundColor Cyan
    Write-Host "Destination: $Destination" -ForegroundColor Cyan
    Write-Host "Overwrite existing: $Overwrite" -ForegroundColor Cyan
    Write-Host "----------------------------------------" -ForegroundColor Yellow
    
    $conflicts = @()
    $copied = 0
    $skipped = 0
    $errors = 0
    
    # Get all items from source
    $sourceItems = Get-ChildItem -Path $Source -Recurse -Force
    
    foreach ($item in $sourceItems) {
        $relativePath = $item.FullName.Substring($Source.Length + 1)
        $destinationPath = Join-Path $Destination $relativePath
        $destinationDir = Split-Path $destinationPath -Parent
        
        try {
            if ($item.PSIsContainer) {
                # It's a directory
                if (!(Test-Path $destinationPath)) {
                    New-Item -ItemType Directory -Path $destinationPath -Force | Out-Null
                    Write-Host "Created directory: $relativePath" -ForegroundColor Blue
                }
            } else {
                # It's a file
                if (!(Test-Path $destinationDir)) {
                    New-Item -ItemType Directory -Path $destinationDir -Force | Out-Null
                }
                
                if (Test-Path $destinationPath) {
                    if ($Overwrite) {
                        Copy-Item -Path $item.FullName -Destination $destinationPath -Force
                        Write-Host "Overwritten: $relativePath" -ForegroundColor Yellow
                        $copied++
                    } else {
                        $conflicts += $relativePath
                        Write-Host "Conflict (skipped): $relativePath" -ForegroundColor Red
                        $skipped++
                    }
                } else {
                    Copy-Item -Path $item.FullName -Destination $destinationPath -Force
                    Write-Host "Copied: $relativePath" -ForegroundColor Green
                    $copied++
                }
            }
        }
        catch {
            Write-Host "ERROR copying: $relativePath - $($_.Exception.Message)" -ForegroundColor Red
            $errors++
        }
    }
    
    Write-Host "----------------------------------------" -ForegroundColor Yellow
    Write-Host "Merge Summary:" -ForegroundColor Green
    Write-Host "Files copied: $copied" -ForegroundColor Green
    Write-Host "Files skipped (conflicts): $skipped" -ForegroundColor Yellow
    Write-Host "Errors: $errors" -ForegroundColor Red
    
    return $conflicts
}

# Function to create integration report
function Create-IntegrationReport {
    param(
        [string]$TargetPath,
        [array]$Conflicts,
        [string]$BackupPath
    )
    
    $reportPath = Join-Path $TargetPath "sanitary_integration_report.txt"
    $report = @"
Sanitary System Integration Report
=================================
Integration Date: $(Get-Date)
Target Project: $TargetPath
Backup Location: $BackupPath

Integration Summary:
- Files successfully integrated: $($Conflicts.Count -eq 0 ? 'All files' : 'Most files')
- Conflicts found: $($Conflicts.Count)
- Backup created: $(if($BackupPath) { 'Yes' } else { 'No' })

$(if($Conflicts.Count -gt 0) {
"Conflict Files (need manual review):
$($Conflicts -join "`n")
"
} else {
"No conflicts found - all files integrated successfully!"
})

Next Steps:
1. Review any conflict files listed above
2. Update database configurations if needed
3. Update file paths in configuration files
4. Test the integrated application
5. Update any hardcoded paths in your main project

Important Files to Check:
- config/db_conn.php (database connection)
- config/email_config.php (email settings)
- config/sms_config.php (SMS settings)
- phpmailer_config.php (email library config)
- Any files with hardcoded paths to C:\xampp\htdocs\sanitary

Integration completed successfully!
"@
    
    $report | Out-File -FilePath $reportPath -Encoding UTF8
    Write-Host "Integration report saved to: $reportPath" -ForegroundColor Cyan
}

# Main execution
try {
    # Validate source path
    if (!(Test-Path $SourcePath)) {
        Write-Host "ERROR: Source path does not exist: $SourcePath" -ForegroundColor Red
        exit 1
    }
    
    # Validate target path
    if (!(Test-Path $TargetProjectPath)) {
        Write-Host "ERROR: Target project path does not exist: $TargetProjectPath" -ForegroundColor Red
        exit 1
    }
    
    # Determine final destination
    $finalDestination = Join-Path $TargetProjectPath $SanitarySubfolder
    
    Write-Host "========================================" -ForegroundColor Green
    Write-Host "Sanitary System Import/Merge Tool" -ForegroundColor Green
    Write-Host "========================================" -ForegroundColor Green
    Write-Host "Source (exported sanitary): $SourcePath" -ForegroundColor Cyan
    Write-Host "Target project: $TargetProjectPath" -ForegroundColor Cyan
    Write-Host "Final destination: $finalDestination" -ForegroundColor Cyan
    Write-Host "Create backup: $CreateBackup" -ForegroundColor Cyan
    Write-Host "Overwrite existing: $OverwriteExisting" -ForegroundColor Cyan
    Write-Host "========================================" -ForegroundColor Green
    
    # Create backup if requested
    $backupPath = $null
    if ($CreateBackup -and (Test-Path $finalDestination)) {
        $backupPath = Create-Backup -Path $finalDestination
    }
    
    # Perform the merge
    $conflicts = Merge-FilesWithConflictResolution -Source $SourcePath -Destination $finalDestination -Overwrite $OverwriteExisting
    
    # Create integration report
    Create-IntegrationReport -TargetPath $TargetProjectPath -Conflicts $conflicts -BackupPath $backupPath
    
    Write-Host "`n========================================" -ForegroundColor Green
    Write-Host "Integration completed successfully!" -ForegroundColor Green
    Write-Host "========================================" -ForegroundColor Green
    
    if ($conflicts.Count -gt 0) {
        Write-Host "`nWARNING: $($conflicts.Count) files had conflicts and were skipped." -ForegroundColor Yellow
        Write-Host "Check the integration report for details." -ForegroundColor Yellow
    }
    
} catch {
    Write-Host "ERROR: $($_.Exception.Message)" -ForegroundColor Red
    exit 1
}
