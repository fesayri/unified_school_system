$inputFile = "c:\xampp\htdocs\unified_school_system\old_election_data.sql"
$outputFile = "c:\xampp\htdocs\unified_school_system\READY_TO_IMPORT.sql"

if (-not (Test-Path $inputFile)) {
    Write-Host "❌ Error: 'old_election_data.sql' not found!" -ForegroundColor Red
    Write-Host "Please save your SQL dump to that filename in the project root."
    exit
}

Write-Host "🧹 Starting Unified Migration..." -ForegroundColor Cyan

$content = Get-Content $inputFile -Raw

# 1. Rename User Columns
$content = $content -replace "`student_id`", "`id_number`"
$content = $content -replace "`fullname`", "`full_name`"
$content = $content -replace "`password`", "`password_hash`"

# 2. Update Roles
$content = $content -replace "'voter'", "'student'"

# 3. Clean up Database References
$content = $content -replace "Database: `school-election-system`", "Database: `school_platform_db`"
$content = $content -replace "USE `school-election-system`;", "USE `school_platform_db`;"

# 4. Fix Settings structure if it's an old version
$content = $content -replace "tinyint\(1\) DEFAULT 0", "int(11) DEFAULT 0"
$content = $content -replace "varchar\(20\) DEFAULT 'room-vote'", "varchar(50) DEFAULT 'room-vote'"

# 5. Handle Voters table resets
$content = $content -replace ", `reset_required` tinyint\(1\) DEFAULT 0", ""
$content = $content -replace ", `status` varchar\(20\) NOT NULL DEFAULT 'active'", ""

Set-Content $outputFile $content

Write-Host "✅ Migration Complete!" -ForegroundColor Green
Write-Host "Generated: READY_TO_IMPORT.sql"
Write-Host "Action: Import this file into 'school_platform_db' in phpMyAdmin."
