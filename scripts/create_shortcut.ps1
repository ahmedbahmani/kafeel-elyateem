$ScriptDir = Split-Path -Parent $PSScriptRoot
$WshShell = New-Object -ComObject WScript.Shell
$DesktopPath = [Environment]::GetFolderPath("Desktop")
$ShortcutPath = Join-Path $DesktopPath "Kafil_El_Yateem.lnk"
$AppExe = Join-Path $ScriptDir "Kafeel_Elyateem.exe"

$Shortcut = $WshShell.CreateShortcut($ShortcutPath)
$Shortcut.TargetPath = $AppExe
$Shortcut.WorkingDirectory = $ScriptDir
$Shortcut.Description = "Kafil El Yateem - Association Management System"
$Shortcut.IconLocation = "$AppExe, 0"
$Shortcut.Save()

Write-Output "Shortcut created at: $ShortcutPath"
