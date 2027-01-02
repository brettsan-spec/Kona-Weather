# upload-to-nas.ps1 - copies the website files that differ from the NAS copy (run from VS Code: Terminal > Run Task, or Ctrl+Shift+B).
# Safety rules (owner's request 2026-12-07: never forget a file, never put the wrong file on the NAS):
#   - only files Git tracks are candidates, so secret config files, caches, CLAUDE.md and *.original backups can never go up
#   - files only for this PC (documentation, README, LICENSE, .claude, .github, .vscode, the .example.php templates, the release maker) are left out by the list below
#   - it stops when anything is not committed (a new file Claude made but nobody committed would otherwise be missed)
#   - it compares each file's content with the NAS copy and copies only the different / missing ones, index.html LAST
#     (so the page's new ?v= tags never point at files that aren't there yet)
#   - it never deletes anything on the NAS (server-made files such as data/, admin_data/, caches live only there)
#   - it shows the list and asks before copying; -Preview only shows the list
# The NAS folder is read from .vscode/nas-path.txt (one line, e.g. \\NAS-NAME\web\pws; gitignored, it's this PC's setting).
# Windows PowerShell 5.1 compatible (no && / ternary), so it runs with the powershell.exe every Windows PC has.
param([switch]$Preview)
$ErrorActionPreference = 'Stop'
# VS Code may hand over PowerShell 7's module folders; Windows PowerShell 5.1 can't load those and then lacks Get-FileHash (2027-01-02). Use its own folder only.
if ($PSVersionTable.PSVersion.Major -le 5) { $env:PSModulePath = Join-Path $PSHOME 'Modules' }
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

function Say($t, $c = 'Gray') { Write-Host $t -ForegroundColor $c }

# Files that stay on this PC even though Git tracks them (wildcards allowed; / separators as Git prints them)
$keepHere = @('.claude/*', '.github/*', '.vscode/*', 'documentation/*', '.gitignore', '.gitattributes', 'README.md', 'LICENSE', '*.example.php', 'tools/make_release.php', 'admin/.htaccess')   # admin/.htaccess: the NAS copy keeps its home-network lock, which the download leaves off (2026-12-16)

# 1. Where is the NAS folder?
$cfg = Join-Path $PSScriptRoot 'nas-path.txt'
if (-not (Test-Path $cfg)) { Say "Missing .vscode\nas-path.txt. Put the NAS website folder in it, e.g. \\NAS-NAME\web\pws" 'Red'; exit 1 }
$target = (Get-Content $cfg -TotalCount 1).Trim()
if (-not (Test-Path (Join-Path $target 'index.html'))) {
  Say "Can't reach $target (or it has no index.html)." 'Red'
  Say "Is the NAS switched on? Try opening that address in File Explorer once (it may ask for your NAS login), then run this again." 'Yellow'
  exit 1
}

# 2. Everything committed?
$dirty = @(git -c core.quotepath=off status --porcelain)
if ($LASTEXITCODE -ne 0) { Say 'Git is not available here.' 'Red'; exit 1 }
if ($dirty.Count -gt 0) {
  Say 'Not uploaded: some changes are not committed yet.' 'Red'
  Say 'Commit them first (Source Control panel, or ask Claude), then run this again. The files:' 'Yellow'
  $dirty | ForEach-Object { Say ('   ' + $_) }
  Say '   (?? = a new file Git does not know yet, M = changed, D = deleted)' 'DarkGray'
  exit 1
}

# 3. Which tracked files belong on the website?
$files = @(git -c core.quotepath=off ls-files) | Where-Object {
  $f = $_; -not ($keepHere | Where-Object { $f -like $_ })
}

# 4. Compare with the NAS copy (size first, then the file's fingerprint)
$todo = @()
foreach ($f in $files) {
  $src = Join-Path $root $f; $dst = Join-Path $target $f
  if (-not (Test-Path -LiteralPath $dst)) { $todo += [pscustomobject]@{ f = $f; why = 'new' }; continue }
  $a = Get-Item -LiteralPath $src; $b = Get-Item -LiteralPath $dst
  if ($a.Length -ne $b.Length -or (Get-FileHash -LiteralPath $src).Hash -ne (Get-FileHash -LiteralPath $dst).Hash) {
    $todo += [pscustomobject]@{ f = $f; why = 'changed' }
  }
}
$commit = (git log -1 --format='%h %s')
Say ''
Say "Project: $root" 'DarkGray'
Say "NAS:     $target" 'DarkGray'
Say "Commit:  $commit" 'DarkGray'
Say ''
if ($todo.Count -eq 0) { Say 'The NAS already matches your last commit. Nothing to upload.' 'Green'; exit 0 }
$todo = @($todo | Where-Object { $_.f -ne 'index.html' }) + @($todo | Where-Object { $_.f -eq 'index.html' })   # index.html last
Say ("{0} file(s) differ from the NAS:" -f $todo.Count) 'Cyan'
$todo | ForEach-Object { Say ("   {0,-8} {1}" -f $_.why, $_.f) }
Say ''
$total = if ($todo.Count -eq 1) { 'Total: 1 file' } else { 'Total: {0} files' -f $todo.Count }   # repeated here so a long list needn't be scrolled back (owner's request 2026-12-07)
if ($Preview) { Say $total 'Cyan'; Say 'Preview only: nothing was copied.' 'Yellow'; exit 0 }

Say $total 'Cyan'
$ans = Read-Host 'Upload these files to the NAS? Type y and press Enter (anything else cancels)'
if ($ans -ne 'y' -and $ans -ne 'Y') { Say 'Cancelled: nothing was copied.' 'Yellow'; exit 0 }

# 5. Copy, then check each copy really matches
$bad = 0
foreach ($t in $todo) {
  $src = Join-Path $root $t.f; $dst = Join-Path $target $t.f
  $dir = Split-Path -Parent $dst
  if (-not (Test-Path -LiteralPath $dir)) { New-Item -ItemType Directory -Path $dir | Out-Null }
  try {
    Copy-Item -LiteralPath $src -Destination $dst -Force
    if ((Get-FileHash -LiteralPath $src).Hash -ne (Get-FileHash -LiteralPath $dst).Hash) { throw 'copy does not match' }
    Say ("   copied  {0}" -f $t.f) 'Green'
  } catch { $bad++; Say ("   FAILED  {0}: {1}" -f $t.f, $_.Exception.Message) 'Red' }
}
$line = '{0}  {1}  {2} file(s), {3} failed: {4}' -f (Get-Date -Format 'yyyy-MM-dd HH:mm'), $commit, $todo.Count, $bad, (($todo | ForEach-Object { $_.f }) -join ', ')
Add-Content -Path (Join-Path $PSScriptRoot 'upload-log.txt') -Value $line
Say ''
if ($bad -gt 0) { Say "$bad file(s) failed. Run the upload again; if it keeps failing, check the NAS folder permissions." 'Red'; exit 1 }
Say 'Done. Refresh the weather page in your browser to see the changes.' 'Green'
