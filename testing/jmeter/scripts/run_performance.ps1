param(
    [string]$Plan = "01_public_endpoints",
    [int]$Users = 1,
    [int]$Ramp = 1,
    [int]$Loops = 3,
    [int]$Samplers = 2
)

$ErrorActionPreference = "Stop"

$env:JMETER_HOME = "D:\Tools\apache-jmeter-5.6.3"
$env:HEAP = "-Xms128m -Xmx256m -XX:MaxMetaspaceSize=192m"

$stamp = Get-Date -Format "yyyyMMdd_HHmmss"
$name = "${Plan}_${Users}users_${stamp}"

$base = ".\testing\jmeter"
$jmx = "$base\plans\$Plan.jmx"
$result = "$base\results\$name.jtl"
$log = "$base\logs\$name.log"
$summary = "$base\reports\${name}_summary.csv"

if (!(Test-Path $jmx)) {
    throw "Test plan not found: $jmx"
}

Write-Host "`n=== GOPET PERFORMANCE TEST ==="
Write-Host "Plan: $Plan"
Write-Host "Users: $Users"
Write-Host "Ramp-up: $Ramp seconds"
Write-Host "Loops: $Loops"

Get-CimInstance Win32_OperatingSystem |
Select-Object @{
    N="FreeRAM_GB"
    E={[math]::Round($_.FreePhysicalMemory/1MB,2)}
} | Format-List

& "$env:JMETER_HOME\bin\jmeter.bat" `
    -n `
    -t "$jmx" `
    -l "$result" `
    -j "$log" `
    "-Jusers=$Users" `
    "-Jramp=$Ramp" `
    "-Jloops=$Loops"

if ($LASTEXITCODE -ne 0) {
    throw "JMeter execution failed"
}

if (!(Test-Path $result)) {
    throw "JMeter result not found"
}

$all = @(Import-Csv "$result")

$rows = @($all | Where-Object {
    $_.label -notmatch "-\d+$"
})

if ($rows.Count -eq 0) {
    throw "No parent samples recorded"
}

function Get-Percentile {
    param(
        [double[]]$Values,
        [double]$Percentile
    )

    $sorted = @($Values | Sort-Object)

    if ($sorted.Count -eq 0) {
        return 0
    }

    $index = [math]::Ceiling(
        $Percentile * $sorted.Count
    ) - 1

    $index = [math]::Max(0, $index)

    return $sorted[$index]
}

$stats = @(
    $rows | Group-Object label | ForEach-Object {

        $group = @($_.Group)
        $times = @($group | ForEach-Object {
            [double]$_.elapsed
        })

        $measure = $times |
            Measure-Object -Average -Minimum -Maximum

        $errors = @($group | Where-Object {
            $_.success -ne "true"
        }).Count

        [PSCustomObject]@{
            Scenario = $_.Name
            Users = $Users
            Samples = $group.Count
            Average_ms = [math]::Round($measure.Average,2)
            Min_ms = $measure.Minimum
            Max_ms = $measure.Maximum
            Median_ms = Get-Percentile $times 0.50
            P90_ms = Get-Percentile $times 0.90
            P95_ms = Get-Percentile $times 0.95
            P99_ms = Get-Percentile $times 0.99
            Errors = $errors
            ErrorRate_pct = [math]::Round(
                100 * $errors / $group.Count,2
            )
        }
    }
)

$stats | Export-Csv "$summary" -NoTypeInformation

$failed = @($rows | Where-Object {
    $_.success -ne "true"
})

$failedAll = @($all | Where-Object {
    $_.success -ne "true"
})

$expected = $Users * $Loops * $Samplers

$starts = @($rows | ForEach-Object {
    [double]$_.timeStamp
})

$ends = @($rows | ForEach-Object {
    [double]$_.timeStamp + [double]$_.elapsed
})

$duration = (
    ($ends | Measure-Object -Maximum).Maximum -
    ($starts | Measure-Object -Minimum).Minimum
) / 1000

$throughput = 0

if ($duration -gt 0) {
    $throughput = [math]::Round(
        $rows.Count / $duration,2
    )
}

Write-Host "`n=== PERFORMANCE SUMMARY ==="

$stats | Format-List

Write-Host "Expected parent samples: $expected"
Write-Host "Actual parent samples: $($rows.Count)"
Write-Host "All records: $($all.Count)"
Write-Host "Failed parent samples: $($failed.Count)"
Write-Host "Failed all records: $($failedAll.Count)"
Write-Host "Duration: $([math]::Round($duration,2)) s"
Write-Host "Throughput: $throughput samples/s"
Write-Host "Summary: $summary"
Write-Host "Raw results: $result"

if (
    $rows.Count -eq $expected -and
    $failedAll.Count -eq 0
) {
    Write-Host "PERFORMANCE RUN PASS" -ForegroundColor Green
} else {
    Write-Host "PERFORMANCE RUN FAIL" -ForegroundColor Red

    $failedAll |
        Select-Object label,responseCode,failureMessage |
        Format-List

    throw "Performance validation failed"
}

Write-Host "`n=== RESOURCE AFTER TEST ==="

Get-CimInstance Win32_OperatingSystem |
Select-Object @{
    N="FreeRAM_GB"
    E={[math]::Round($_.FreePhysicalMemory/1MB,2)}
} | Format-List

Get-CimInstance Win32_Processor |
Select-Object Name,LoadPercentage |
Format-List
