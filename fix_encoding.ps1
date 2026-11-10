$files = Get-ChildItem resources/views -Recurse -Filter '*.blade.php' | Where-Object { $_.FullName -notmatch '\.backup$' }
foreach ($file in $files) {
    try {
        $content = Get-Content $file.FullName -Raw -Encoding UTF8
        # Check if file has corrupted characters
        if ($content -match '�') {
            Write-Host "Corrupted chars found in: $($file.FullName)"
            # Try to fix by reading as different encoding and rewriting as UTF8
            $content = Get-Content $file.FullName -Raw -Encoding Default
            $content | Set-Content $file.FullName -Encoding UTF8
            Write-Host "Fixed: $($file.FullName)"
        }
    } catch {
        Write-Host ("Error processing " + $file.FullName + ": " + $_.Exception.Message)
    }
}

# Also fix the translation files if needed
$jsonFiles = @("lang/fr.json", "lang/en.json")
foreach ($jsonFile in $jsonFiles) {
    try {
        $content = Get-Content $jsonFile -Raw -Encoding UTF8
        if ($content -match '�') {
            Write-Host ("Corrupted chars found in: " + $jsonFile)
            $content = Get-Content $jsonFile -Raw -Encoding Default
            $content | Set-Content $jsonFile -Encoding UTF8
            Write-Host ("Fixed: " + $jsonFile)
        }
    } catch {
        Write-Host ("Error processing " + $jsonFile + ": " + $_.Exception.Message)
    }
}

Write-Host "Done!"