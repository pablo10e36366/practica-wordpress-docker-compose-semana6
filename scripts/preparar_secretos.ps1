param([switch]$CrearAccesoAdmin)
$ErrorActionPreference = 'Stop'
$raizPractica = Split-Path -Parent $PSScriptRoot
$directorioPrivado = Join-Path $raizPractica '.local'
$directorioSecretos = Join-Path $directorioPrivado 'secrets'
New-Item -ItemType Directory -Path $directorioSecretos -Force | Out-Null
$codificacion = New-Object System.Text.UTF8Encoding($false)

function Nueva-Clave {
    $bytesClave = New-Object byte[] 24
    $generadorClave = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $generadorClave.GetBytes($bytesClave) }
    finally { $generadorClave.Dispose() }
    return [Convert]::ToBase64String($bytesClave)
}

foreach ($nombreSecreto in @('db_password.txt', 'db_root_password.txt')) {
    $rutaSecreto = Join-Path $directorioSecretos $nombreSecreto
    if (-not (Test-Path -LiteralPath $rutaSecreto)) {
        [System.IO.File]::WriteAllText($rutaSecreto, (Nueva-Clave), $codificacion)
    }
}

if ($CrearAccesoAdmin) {
    $rutaAdmin = Join-Path $directorioPrivado 'admin.json'
    if (-not (Test-Path -LiteralPath $rutaAdmin)) {
        $datosAdmin = @{
            usuario = 'pablo_ortega'
            password = (Nueva-Clave)
            email = 'pablo@example.test'
        } | ConvertTo-Json
        [System.IO.File]::WriteAllText($rutaAdmin, $datosAdmin, $codificacion)
    }
}

# Los secretos son archivos locales; se limita el acceso en Windows.
$usuarioWindows = [System.Security.Principal.WindowsIdentity]::GetCurrent().Name
& icacls $directorioPrivado /inheritance:r /grant:r "${usuarioWindows}:(OI)(CI)F" 'SYSTEM:(OI)(CI)F' | Out-Null
if ($LASTEXITCODE -ne 0) { throw 'No se pudieron configurar los permisos privados.' }
Write-Output 'Secretos preparados. No se muestran contrasenas y no se reemplazan archivos existentes.'
