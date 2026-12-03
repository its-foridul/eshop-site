' Runs the website's scheduled jobs (price/stock sync every 10 minutes) without a window.
' Windows Task Scheduler starts this every minute (task "Online Shop Scheduler").
Set fso = CreateObject("Scripting.FileSystemObject")
Set sh = CreateObject("WScript.Shell")
sh.CurrentDirectory = fso.GetParentFolderName(WScript.ScriptFullName)
sh.Run """C:\xampp\php\php.exe"" artisan schedule:run", 0, False
