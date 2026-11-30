param(
    [string]$SourceDatabase = "emprendelink_$([guid]::NewGuid().ToString('N'))_backup_source",
    [string]$RestoreDatabase = "emprendelink_$([guid]::NewGuid().ToString('N'))_restore_testing",
    [string]$DumpPath = 'storage\app\backups\emprendelink-synthetic.sql',
    [string]$PhpExecutable = 'php',
    [switch]$KeepDatabases
)

$ErrorActionPreference = 'Stop'
Set-StrictMode -Version Latest

function Get-ProjectEnvironmentValue {
    param([Parameter(Mandatory)][string]$Name)

    $processValue = [Environment]::GetEnvironmentVariable($Name, 'Process')
    if (-not [string]::IsNullOrWhiteSpace($processValue)) {
        return $processValue
    }

    $line = Get-Content -LiteralPath '.env' -ErrorAction Stop |
        Where-Object { $_ -match "^$([regex]::Escape($Name))=" } |
        Select-Object -First 1

    if ($null -eq $line) {
        return $null
    }

    $value = ($line -split '=', 2)[1].Trim()
    if (($value.StartsWith('"') -and $value.EndsWith('"')) -or
        ($value.StartsWith("'") -and $value.EndsWith("'"))) {
        return $value.Substring(1, $value.Length - 2)
    }

    return $value
}

function Invoke-CheckedCommand {
    param(
        [Parameter(Mandatory)][string]$Executable,
        [Parameter(Mandatory)][string[]]$Arguments
    )

    & $Executable @Arguments
    if ($LASTEXITCODE -ne 0) {
        throw "El comando [$Executable] finalizó con código $LASTEXITCODE."
    }
}

function Invoke-MySqlScalarLines {
    param(
        [Parameter(Mandatory)][string]$Database,
        [Parameter(Mandatory)][string]$Query
    )

    $output = & $script:MySqlExecutable @script:ConnectionArguments "--database=$Database" '--batch' '--skip-column-names' "--execute=$Query"
    if ($LASTEXITCODE -ne 0) {
        throw "La consulta de verificación falló con código $LASTEXITCODE."
    }

    return @($output | ForEach-Object { $_.Trim() } | Where-Object { $_ -ne '' })
}

if ($SourceDatabase -notmatch '^[A-Za-z0-9_]+_backup_source$') {
    throw 'La base de origen debe terminar en _backup_source y solo usar letras, números o guion bajo.'
}

if ($RestoreDatabase -notmatch '^[A-Za-z0-9_]+_restore_testing$') {
    throw 'La base de restauración debe terminar en _restore_testing y solo usar letras, números o guion bajo.'
}

if ($SourceDatabase -eq $RestoreDatabase) {
    throw 'Las bases de origen y restauración deben ser diferentes.'
}

$script:MySqlExecutable = (Get-Command 'mysql' -ErrorAction Stop).Source
$mySqlDumpExecutable = (Get-Command 'mysqldump' -ErrorAction Stop).Source
$phpCommand = Get-Command $PhpExecutable -ErrorAction SilentlyContinue
if ($null -eq $phpCommand) {
    throw 'No se encontró PHP. Use -PhpExecutable con la ruta del binario compatible.'
}
$php = $phpCommand.Source

$dbHost = Get-ProjectEnvironmentValue 'DB_HOST'
$dbPort = Get-ProjectEnvironmentValue 'DB_PORT'
$dbUser = Get-ProjectEnvironmentValue 'DB_USERNAME'
$dbPassword = Get-ProjectEnvironmentValue 'DB_PASSWORD'

if ([string]::IsNullOrWhiteSpace($dbHost) -or
    [string]::IsNullOrWhiteSpace($dbPort) -or
    [string]::IsNullOrWhiteSpace($dbUser)) {
    throw 'Faltan DB_HOST, DB_PORT o DB_USERNAME en el entorno o en .env.'
}

$script:ConnectionArguments = @(
    "--host=$dbHost",
    "--port=$dbPort",
    "--user=$dbUser",
    '--default-character-set=utf8mb4'
)

$originalEnvironment = @{}
foreach ($name in @(
    'APP_ENV', 'APP_DEBUG', 'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE',
    'DB_USERNAME', 'DB_PASSWORD', 'SESSION_DRIVER', 'CACHE_STORE', 'QUEUE_CONNECTION',
    'MAIL_MAILER', 'MYSQL_PWD', 'APP_CONFIG_CACHE', 'DB_URL', 'DB_SOCKET'
)) {
    $originalEnvironment[$name] = [Environment]::GetEnvironmentVariable($name, 'Process')
}

$allowedDumpRoot = [System.IO.Path]::GetFullPath((Join-Path (Get-Location) 'storage\app\backups'))
$absoluteDumpPath = [System.IO.Path]::GetFullPath((Join-Path (Get-Location) $DumpPath))
if (-not $absoluteDumpPath.StartsWith($allowedDumpRoot + [System.IO.Path]::DirectorySeparatorChar, [System.StringComparison]::OrdinalIgnoreCase)) {
    throw 'DumpPath debe permanecer dentro de storage/app/backups.'
}
$dumpDirectory = Split-Path -Parent $absoluteDumpPath
New-Item -ItemType Directory -Path $dumpDirectory -Force | Out-Null

$verificationQuery = @'
SELECT CONCAT('migrations=', COUNT(*)) FROM migrations
UNION ALL SELECT CONCAT('users=', COUNT(*)) FROM users
UNION ALL SELECT CONCAT('planes=', COUNT(*)) FROM planes
UNION ALL SELECT CONCAT('emprendimientos=', COUNT(*)) FROM emprendimientos
UNION ALL SELECT CONCAT('productos=', COUNT(*)) FROM productos
UNION ALL SELECT CONCAT('pedidos=', COUNT(*)) FROM pedidos
UNION ALL SELECT CONCAT('detalles=', COUNT(*)) FROM detalle_pedidos
UNION ALL SELECT CONCAT('historial=', COUNT(*)) FROM historial_estados
UNION ALL SELECT CONCAT('comisiones=', COUNT(*)) FROM comisiones
UNION ALL SELECT CONCAT('estados_cuenta=', COUNT(*)) FROM estados_cuenta;
'@

$createdDatabases = @()

try {
    $env:MYSQL_PWD = $dbPassword

    foreach ($database in @($SourceDatabase, $RestoreDatabase)) {
        $createSql = "CREATE DATABASE $database CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
        Invoke-CheckedCommand $script:MySqlExecutable ($script:ConnectionArguments + @("--execute=$createSql"))
        $createdDatabases += $database
    }

    $env:APP_ENV = 'testing'
    $env:APP_DEBUG = 'false'
    $env:APP_CONFIG_CACHE = Join-Path ([System.IO.Path]::GetTempPath()) "emprendelink-$([guid]::NewGuid()).php"
    $env:DB_CONNECTION = 'mysql'
    $env:DB_URL = '(null)'
    $env:DB_SOCKET = '(null)'
    $env:DB_HOST = $dbHost
    $env:DB_PORT = $dbPort
    $env:DB_DATABASE = $SourceDatabase
    $env:DB_USERNAME = $dbUser
    $env:DB_PASSWORD = $dbPassword
    $env:SESSION_DRIVER = 'array'
    $env:CACHE_STORE = 'array'
    $env:QUEUE_CONNECTION = 'sync'
    $env:MAIL_MAILER = 'array'

    Invoke-CheckedCommand $php @('artisan', 'migrate', '--force')
    Invoke-CheckedCommand $php @('artisan', 'db:seed', '--force')
    Invoke-CheckedCommand $php @('artisan', 'db:seed', '--class=Database\Seeders\DemoShowcaseSeeder', '--force')

    Invoke-CheckedCommand $mySqlDumpExecutable ($script:ConnectionArguments + @(
        '--single-transaction',
        '--no-tablespaces',
        '--set-gtid-purged=OFF',
        '--skip-comments',
        "--result-file=$absoluteDumpPath",
        $SourceDatabase
    ))

    $restoreProcess = Start-Process -FilePath $script:MySqlExecutable `
        -ArgumentList ($script:ConnectionArguments + @("--database=$RestoreDatabase")) `
        -RedirectStandardInput $absoluteDumpPath `
        -Wait `
        -NoNewWindow `
        -PassThru
    if ($restoreProcess.ExitCode -ne 0) {
        throw "La restauración finalizó con código $($restoreProcess.ExitCode)."
    }

    $sourceCounts = @(Invoke-MySqlScalarLines -Database $SourceDatabase -Query $verificationQuery)
    $restoredCounts = @(Invoke-MySqlScalarLines -Database $RestoreDatabase -Query $verificationQuery)

    if (Compare-Object -ReferenceObject $sourceCounts -DifferenceObject $restoredCounts) {
        throw 'Los conteos de la base restaurada no coinciden con la base sintética de origen.'
    }

    $foreignKeyErrors = @(Invoke-MySqlScalarLines -Database $RestoreDatabase -Query @'
SELECT
    (SELECT COUNT(*) FROM detalle_pedidos d LEFT JOIN pedidos p ON p.id = d.pedido_id WHERE p.id IS NULL) +
    (SELECT COUNT(*) FROM comisiones c LEFT JOIN pedidos p ON p.id = c.pedido_id WHERE p.id IS NULL) +
    (SELECT COUNT(*) FROM pedidos p LEFT JOIN emprendimientos e ON e.id = p.emprendimiento_id WHERE e.id IS NULL);
'@)

    if ($foreignKeyErrors.Count -ne 1 -or $foreignKeyErrors[0] -ne '0') {
        throw 'La restauración contiene referencias huérfanas en las relaciones críticas verificadas.'
    }

    Write-Output "BACKUP_VALIDATED=$absoluteDumpPath"
    Write-Output "SOURCE_DATABASE=$SourceDatabase"
    Write-Output "RESTORE_DATABASE=$RestoreDatabase"
    $restoredCounts | ForEach-Object { Write-Output "RESTORED_$_" }
}
finally {
    $cleanupFailed = @()
    if (-not $KeepDatabases) {
        foreach ($database in $createdDatabases) {
            & $script:MySqlExecutable @script:ConnectionArguments "--execute=DROP DATABASE $database;" | Out-Null
            if ($LASTEXITCODE -ne 0) {
                $cleanupFailed += $database
            }
        }
    }

    foreach ($entry in $originalEnvironment.GetEnumerator()) {
        [Environment]::SetEnvironmentVariable($entry.Key, $entry.Value, 'Process')
    }
    if ($cleanupFailed.Count -gt 0) {
        throw "No se pudieron eliminar estas bases desechables: $($cleanupFailed -join ', ')."
    }
}
