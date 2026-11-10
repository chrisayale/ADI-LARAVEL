$files = Get-ChildItem resources/views -Recurse -Filter '*.blade.php' | Where-Object { $_.FullName -notmatch '\.backup$' }
foreach ($file in $files) {
    try {
        $content = Get-Content $file.FullName -Raw -Encoding UTF8
        # Force rewrite as UTF8 without BOM
        $bytes = [System.Text.Encoding]::UTF8.GetBytes($content)
        [System.IO.File]::WriteAllBytes($file.FullName, $bytes)
    } catch {
        Write-Host ("Error processing " + $file.FullName + ": " + $_.Exception.Message)
    }
}

# Also fix the translation files
$jsonFiles = @("lang/fr.json", "lang/en.json")
foreach ($jsonFile in $jsonFiles) {
    try {
        $content = Get-Content $jsonFile -Raw -Encoding UTF8
        $bytes = [System.Text.Encoding]::UTF8.GetBytes($content)
        [System.IO.File]::WriteAllBytes($jsonFile, $bytes)
    } catch {
        Write-Host ("Error processing " + $jsonFile + ": " + $_.Exception.Message)
    }
}

Write-Host "All files rewritten as UTF-8 without BOM"