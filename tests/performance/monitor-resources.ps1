<#
  Sampling CPU/RAM proses server selama uji beban (observasi resource NFR-PERF).
  Contoh:
    pwsh -File monitor-resources.ps1 -ProcessIds "1234,5678" -OutCsv res.csv -DurationSec 300 -IntervalSec 2
  Kolom: waktu, CPU total sistem (%), RAM tersedia (MB), lalu per PID:
  cpu% (dinormalisasi ke seluruh core: 100% = semua core penuh), working set (MB), private bytes (MB), thread.
  Setiap baris langsung ditambahkan ke CSV sehingga data tetap ada bila skrip dihentikan.
#>
param(
    [Parameter(Mandatory)] [string] $ProcessIds,   # daftar PID dipisah koma, mis. "1234,5678"
    [Parameter(Mandatory)] [string] $OutCsv,
    [int] $DurationSec = 300,
    [int] $IntervalSec = 2
)
[System.Threading.Thread]::CurrentThread.CurrentCulture = [System.Globalization.CultureInfo]::InvariantCulture
$Pids = @($ProcessIds -split '[,; ]+' | Where-Object { $_ } | ForEach-Object { [int]$_ })
$cores = [Environment]::ProcessorCount
$prev = @{}
$names = @{}
foreach ($id in $Pids) {
    $p = Get-Process -Id $id -ErrorAction SilentlyContinue
    if ($p) { $prev[$id] = $p.TotalProcessorTime.TotalSeconds; $names[$id] = $p.ProcessName } else { $names[$id] = 'pid' }
}
$header = @('time', 'elapsed_s', 'sys_cpu_pct', 'sys_mem_avail_mb')
foreach ($id in $Pids) {
    $tag = "$($names[$id])_$id"
    $header += "${tag}_cpu_pct", "${tag}_ws_mb", "${tag}_priv_mb", "${tag}_threads"
}
Set-Content -Path $OutCsv -Value ($header -join ',') -Encoding utf8

$sysCpu = $null
foreach ($c in @(@('Processor Information', '% Processor Utility'), @('Processor', '% Processor Time'))) {
    try { $sysCpu = New-Object System.Diagnostics.PerformanceCounter($c[0], $c[1], '_Total'); $null = $sysCpu.NextValue(); break }
    catch { $sysCpu = $null }
}
function Get-SysCpu {
    if ($sysCpu) { try { return [math]::Round($sysCpu.NextValue(), 1) } catch {} }
    # cadangan bila performance counter tidak tersedia
    return [math]::Round((Get-CimInstance Win32_Processor | Measure-Object LoadPercentage -Average).Average, 1)
}
function Get-MemAvailMb {
    return [math]::Round((Get-CimInstance Win32_OperatingSystem).FreePhysicalMemory / 1KB, 0)
}
$t0 = Get-Date
$last = $t0
while (((Get-Date) - $t0).TotalSeconds -lt $DurationSec) {
    Start-Sleep -Seconds $IntervalSec
    $now = Get-Date
    $dt = ($now - $last).TotalSeconds
    $last = $now
    $vals = @($now.ToString('HH:mm:ss'),
        [math]::Round(($now - $t0).TotalSeconds, 1),
        (Get-SysCpu),
        (Get-MemAvailMb))
    foreach ($id in $Pids) {
        $p = Get-Process -Id $id -ErrorAction SilentlyContinue
        if ($p) {
            $cpuS = $p.TotalProcessorTime.TotalSeconds
            $pct = if ($prev.ContainsKey($id)) { 100 * ($cpuS - $prev[$id]) / ($dt * $cores) } else { 0 }
            $prev[$id] = $cpuS
            $vals += [math]::Round($pct, 1), [math]::Round($p.WorkingSet64 / 1MB, 1),
                     [math]::Round($p.PrivateMemorySize64 / 1MB, 1), $p.Threads.Count
        } else {
            $vals += '', '', '', ''
        }
    }
    Add-Content -Path $OutCsv -Value ($vals -join ',') -Encoding utf8
}
