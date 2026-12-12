Unicode true
Name "Anuj Nursing Home Sync Router"
OutFile "..\dist\AnujNursingHome-SyncRouter-Setup-0.1.0.exe"
InstallDir "$PROGRAMFILES64\Anuj Nursing Home Sync Router"
RequestExecutionLevel admin
SetCompress off
ShowInstDetails show
Page directory
Page instfiles
UninstPage uninstConfirm
UninstPage instfiles
Section "Install"
 SetShellVarContext all
 SetOutPath "$INSTDIR"
 nsExec::ExecToLog '"$INSTDIR\resources\runtime\AnujClinicSyncRouter.exe" stop'
 nsExec::ExecToLog '"$INSTDIR\resources\runtime\AnujClinicSyncRouter.exe" uninstall'
 File /r "stage\*"
 CreateDirectory "$APPDATA\AnujClinicRouter"
 nsExec::ExecToStack 'icacls "$APPDATA\AnujClinicRouter" /inheritance:r /grant:r *S-1-5-18:(OI)(CI)F *S-1-5-32-544:(OI)(CI)F *S-1-5-19:(OI)(CI)M'
 Pop $0
 Pop $1
 StrCmp $0 "0" +2
 Abort "Unable to secure router settings folder."
 nsExec::ExecToStack '"$INSTDIR\resources\runtime\AnujClinicSyncRouter.exe" install'
 Pop $0
 Pop $1
 StrCmp $0 "0" +2
 Abort "Unable to install Windows background service."
 CreateShortcut "$DESKTOP\Anuj Clinic Sync Router.lnk" "$INSTDIR\electron.exe"
 WriteUninstaller "$INSTDIR\Uninstall.exe"
 WriteRegStr HKLM "Software\Microsoft\Windows\CurrentVersion\Uninstall\AnujClinicRouter" "DisplayName" "Anuj Nursing Home Sync Router"
 WriteRegStr HKLM "Software\Microsoft\Windows\CurrentVersion\Uninstall\AnujClinicRouter" "UninstallString" '"$INSTDIR\Uninstall.exe"'
SectionEnd
Section "Uninstall"
 SetShellVarContext all
 nsExec::ExecToLog '"$INSTDIR\resources\runtime\AnujClinicSyncRouter.exe" stop'
 nsExec::ExecToLog '"$INSTDIR\resources\runtime\AnujClinicSyncRouter.exe" uninstall'
 Delete "$DESKTOP\Anuj Clinic Sync Router.lnk"
 DeleteRegKey HKLM "Software\Microsoft\Windows\CurrentVersion\Uninstall\AnujClinicRouter"
 RMDir /r "$INSTDIR"
SectionEnd
