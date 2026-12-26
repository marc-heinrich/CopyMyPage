# Run only after verifying TEST isolation and initializing the CLI profile from test/README.md.
param(
    [Parameter(Mandatory = $true)][string]$Php,
    [Parameter(Mandatory = $true)][string[]]$Options
)
$ErrorActionPreference = 'Stop'
$root = 'C:\wamp\copymypage-test-runtime\cli\tmp'
if ($env:TEMP -ne $root -or $env:TMP -ne $root -or $env:TMPDIR -ne $root -or
    $env:PHP_INI_SCAN_DIR -ne 'C:\wamp\copymypage-test-runtime\cli\ini' -or
    $Php -ne 'C:\wamp\bin\php\php8.4.28\php.exe') {
    throw 'Isolated PHP CLI profile required.'
}
foreach ($parent in 'C:\wamp','C:\wamp\copymypage-test-runtime','C:\wamp\copymypage-test-runtime\cli',$root) {
    if ((Get-Item -LiteralPath $parent -Force).Attributes -band [IO.FileAttributes]::ReparsePoint) {
        throw 'Unexpected linked runtime directory.'
    }
}
$cmpFixtureRoot = Join-Path $root ('cmp207-approval-' + [guid]::NewGuid().ToString('N'))
$web = Join-Path $cmpFixtureRoot 'www'
$alias = Join-Path $cmpFixtureRoot 'public_html'
$private = Join-Path $cmpFixtureRoot 'private'
$tool = Join-Path $private 'copymypage-mailing'
$linked = Join-Path $private 'linked'
$directories = @($cmpFixtureRoot, $web, (Join-Path $web 'test-copymypage'), $private, $linked,
    (Join-Path $private 'copymypage-webcron'))
if (Test-Path -LiteralPath $cmpFixtureRoot) { throw 'Fixture already exists.' }
try {
    foreach ($directory in $directories) { [IO.Directory]::CreateDirectory($directory) | Out-Null }
    New-Item -ItemType Junction -Path $alias -Target $web | Out-Null
    New-Item -ItemType Junction -Path $tool -Target $linked | Out-Null
    & $Php @Options (Join-Path $PSScriptRoot 'event-mailing.php') --approval $cmpFixtureRoot
    if ($LASTEXITCODE -ne 0) { throw 'Approval regression failed.' }
} finally {
    foreach ($junction in $tool,$alias) {
        $item = Get-Item -LiteralPath $junction -Force -ErrorAction SilentlyContinue
        if ($item.LinkType -eq 'Junction') { [IO.Directory]::Delete($junction) }
    }
    for ($index = $directories.Count - 1; $index -ge 0; --$index) {
        if (Test-Path -LiteralPath $directories[$index]) { [IO.Directory]::Delete($directories[$index]) }
    }
}
