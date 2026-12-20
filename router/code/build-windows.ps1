# One-command x64 Windows installer build. Run from a trusted repository checkout.
[CmdletBinding()]
param([switch]$NoInstallNsis,[string]$ClinicSqlZip)
$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
if ($ClinicSqlZip) { $ClinicSqlZip=(Resolve-Path -LiteralPath $ClinicSqlZip -ErrorAction Stop).Path }
Set-Location -LiteralPath $PSScriptRoot
if ($env:OS -ne 'Windows_NT') { throw 'Run this script on Windows.' }
function Run-Checked {
    param([string]$Exe,[string[]]$Arguments)
    & $Exe @Arguments
    if ($LASTEXITCODE -ne 0) { throw "$Exe failed with exit code $LASTEXITCODE" }
}
function Copy-Tree {
    param([string]$From,[string]$To)
    New-Item -ItemType Directory -Path $To -Force | Out-Null
    Copy-Item -Path (Join-Path $From '*') -Destination $To -Recurse -Force
}
function Find-Nsis {
    $cmd = Get-Command makensis.exe -ErrorAction SilentlyContinue
    if ($cmd) { return $cmd.Source }
    foreach ($base in @(${env:ProgramFiles(x86)},$env:ProgramFiles)) {
        if ($base) {
            $p=Join-Path $base 'NSIS\makensis.exe'
            if (Test-Path -LiteralPath $p) { return $p }
        }
    }
    return $null
}
$node=(Get-Command node.exe -ErrorAction Stop).Source
$npm=(Get-Command npm.cmd -ErrorAction Stop).Source
$nodeInfo=& $node -p "process.platform+' '+process.arch+' '+process.versions.node.split('.')[0]"
if ($LASTEXITCODE -ne 0 -or $nodeInfo -notmatch '^win32 x64 \d+$' -or [int]($nodeInfo -split ' ')[2] -lt 22) {
    throw 'Install x64 Node.js 22 or later on the build computer first.'
}
$nsis=Find-Nsis
if (!$nsis -and !$NoInstallNsis) {
    Write-Host 'Installing NSIS compiler (Windows may request administrator permission)...'
    if (Get-Command choco.exe -ErrorAction SilentlyContinue) {
        Run-Checked 'choco.exe' @('install','nsis','-y','--no-progress')
    } elseif (Get-Command winget.exe -ErrorAction SilentlyContinue) {
        Run-Checked 'winget.exe' @('install','--id','NSIS.NSIS','--exact','--source','winget','--accept-package-agreements','--accept-source-agreements')
    }
    $nsis=Find-Nsis
}
if (!$nsis) { throw 'NSIS compiler not found. Install NSIS from https://nsis.sourceforge.io/Download and rerun this script.' }
$version=(Get-Content -Raw package.json | ConvertFrom-Json).version
Write-Host "[1/5] Installing dependencies and testing router $version..." -ForegroundColor Cyan
# Skip lifecycle scripts; Electron binary is downloaded and checked explicitly below.
Run-Checked $npm @('install','--ignore-scripts','--no-audit','--no-fund')
Run-Checked $npm @('test')
$electronVersion=(Get-Content -Raw node_modules/electron/package.json | ConvertFrom-Json).version
$electronExe=Join-Path $PSScriptRoot 'node_modules\electron\dist\electron.exe'
$electronDist=Split-Path -Parent $electronExe
# Always use a verified official binary, independent of npm's postinstall behavior.
$downloadDir=Join-Path $env:TEMP ('anuj-router-build-'+[guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Path $downloadDir | Out-Null
try {
    Write-Host '[2/5] Downloading and verifying Electron runtime...' -ForegroundColor Cyan
    $base="https://github.com/electron/electron/releases/download/v$electronVersion"
    $zipName="electron-v$electronVersion-win32-x64.zip"
    $zip=Join-Path $downloadDir $zipName
    $sums=Join-Path $downloadDir 'SHASUMS256.txt'
    Invoke-WebRequest -Uri "$base/$zipName" -OutFile $zip -UseBasicParsing
    Invoke-WebRequest -Uri "$base/SHASUMS256.txt" -OutFile $sums -UseBasicParsing
    $entry=Get-Content $sums | Where-Object { $_ -match ('^[0-9a-fA-F]{64}\s+\*?'+[regex]::Escape($zipName)+'$') } | Select-Object -First 1
    if (!$entry) { throw 'Electron SHA256 checksum is missing.' }
    $expected=($entry -split '\s+')[0]
    if ((Get-FileHash -LiteralPath $zip -Algorithm SHA256).Hash -ne $expected) { throw 'Electron download checksum mismatch.' }
    if (Test-Path $electronDist) { Remove-Item -LiteralPath $electronDist -Recurse -Force }
    Expand-Archive -LiteralPath $zip -DestinationPath $electronDist -Force
    if (!(Test-Path -LiteralPath $electronExe)) { throw 'Electron executable is missing after extraction.' }
    Set-Content -LiteralPath node_modules/electron/path.txt -Value 'electron.exe' -NoNewline -Encoding ASCII

    Write-Host '[3/5] Bundling Node and WinSW service wrapper...' -ForegroundColor Cyan
    # Only delete generated build staging folders, never ProgramData or clinic data.
    foreach ($p in @('installer/runtime','installer/worker-deps','installer/stage')) {
        if (Test-Path -LiteralPath $p) { Remove-Item -LiteralPath $p -Recurse -Force }
        New-Item -ItemType Directory -Path $p | Out-Null
    }
    Copy-Item -LiteralPath $node -Destination 'installer/runtime/node.exe'
    Invoke-WebRequest -Uri 'https://github.com/winsw/winsw/releases/download/v2.12.0/WinSW-x64.exe' -OutFile 'installer/runtime/AnujClinicSyncRouter.exe' -UseBasicParsing
    Copy-Item -LiteralPath 'installer/AnujClinicSyncRouter.xml' -Destination 'installer/runtime/'
    # Compile the native Shared Memory helper against the Windows .NET Framework.
    $csc=Join-Path $env:WINDIR 'Microsoft.NET\Framework64\v4.0.30319\csc.exe'
    if (!(Test-Path -LiteralPath $csc)) { throw '64-bit .NET Framework compiler missing; install/repair .NET Framework 4.8 on the build PC.' }
    $nativeHelper=Join-Path $PSScriptRoot 'installer\runtime\legacy-sql-client.exe'
    $nativeSource=(Resolve-Path -LiteralPath (Join-Path $PSScriptRoot 'src\legacy-sql-client.cs') -ErrorAction Stop).Path
    Run-Checked $csc @('/nologo','/target:exe','/platform:x64','/optimize+','/reference:System.Data.dll','/reference:System.Web.Extensions.dll',"/out:$nativeHelper",$nativeSource)
    if (!(Test-Path -LiteralPath $nativeHelper)) { throw 'Legacy SQL helper compilation failed.' }

    Copy-Item -LiteralPath package.json -Destination 'installer/worker-deps/package.json'
    if (Test-Path package-lock.json) { Copy-Item package-lock.json installer/worker-deps/ }
    Run-Checked $npm @('install','--omit=dev','--ignore-scripts','--no-audit','--no-fund','--prefix','installer/worker-deps')
    Write-Host '[4/5] Staging desktop app, worker and SQL templates...' -ForegroundColor Cyan
    Copy-Tree $electronDist 'installer/stage'
    $app='installer/stage/resources/app'
    $worker='installer/stage/resources/worker'
    Copy-Tree 'desktop' "$app/desktop"
    Copy-Tree 'src' "$app/src"
    Copy-Item -LiteralPath package.json -Destination "$app/package.json"
    Copy-Tree 'installer/worker-deps/node_modules' "$app/node_modules"
    Copy-Tree 'src' "$worker/src"
    Copy-Item -LiteralPath $nativeHelper -Destination "$app/src/legacy-sql-client.exe" -Force
    Copy-Item -LiteralPath $nativeHelper -Destination "$worker/src/legacy-sql-client.exe" -Force
    Copy-Tree 'installer/worker-deps/node_modules' "$worker/node_modules"
    Copy-Tree 'installer/runtime' 'installer/stage/resources/runtime'
    Copy-Tree 'sql-queries' 'installer/stage/resources/sql-queries'
    if ($ClinicSqlZip) {
        # The query pack is private and is only included in the local installer.
        # Never copy its contents into tracked source directories.
        $localQueryDir=Join-Path $downloadDir 'private-queries'
        Expand-Archive -LiteralPath $ClinicSqlZip -DestinationPath $localQueryDir -Force
        $allowed=@('README.txt','patients.sql','doctors.sql','register.sql','appointment.sql','payment.sql','paymentHistory.sql','clinicAppointmentHistory.sql','qrPending.sql','qrMark.sql','qrProgress.sql','qrKeyPending.sql','qrKeyAck.sql','followup.sql','last-booked-token.sql','setup-mapping-tables.sql','tokens.sql','appointmentStatuses.sql','cancel.sql')
        foreach ($name in $allowed) {
            $f=Join-Path $localQueryDir $name
            if (Test-Path -LiteralPath $f -PathType Leaf) { Copy-Item -LiteralPath $f -Destination 'installer/stage/resources/sql-queries/' -Force }
        }
        foreach ($required in @('patients.sql','doctors.sql','register.sql','appointment.sql','setup-mapping-tables.sql')) {
            if (!(Test-Path -LiteralPath (Join-Path $localQueryDir $required) -PathType Leaf)) { throw "Private SQL pack missing $required" }
        }
        Write-Host 'Private SQL pack included. Do not upload or publish this installer.' -ForegroundColor Yellow
    }
    New-Item -ItemType Directory -Path 'dist' -Force | Out-Null
    $setup=Join-Path $PSScriptRoot "dist/AnujNursingHome-SyncRouter-Setup-$version.exe"
    if (Test-Path -LiteralPath $setup) { Remove-Item -LiteralPath $setup -Force }
    Write-Host '[5/5] Compiling installable EXE...' -ForegroundColor Cyan
    Run-Checked $nsis @('/V3',"/DROUTER_VERSION=$version",'installer/direct.nsi')
    if (!(Test-Path -LiteralPath $setup)) { throw 'Installer was not generated.' }
    Get-FileHash -LiteralPath $setup -Algorithm SHA256 | Format-List
    Write-Host "Installer built: $setup" -ForegroundColor Green
    Write-Host 'This is an unsigned build. Test on a dedicated Windows computer before clinic deployment.'
} finally {
    Remove-Item -LiteralPath $downloadDir -Recurse -Force -ErrorAction SilentlyContinue
}



