Unicode true
Name "Anuj Nursing Home Sync Router"
Icon "..\desktop\logo.ico"
UninstallIcon "..\desktop\logo.ico"
!ifndef ROUTER_VERSION
 !define ROUTER_VERSION "0.1.7"
!endif
!include "LogicLib.nsh"
!include "x64.nsh"
!ifdef ROUTER_X86
 OutFile "..\dist\AnujNursingHome-SyncRouter-Setup-${ROUTER_VERSION}-x86.exe"
 InstallDir "$PROGRAMFILES32\Anuj Nursing Home Sync Router"
!else
 OutFile "..\dist\AnujNursingHome-SyncRouter-Setup-${ROUTER_VERSION}.exe"
 InstallDir "$PROGRAMFILES64\Anuj Nursing Home Sync Router"
 Function .onInit
  ${IfNot} ${RunningX64}
   MessageBox MB_OK|MB_ICONSTOP "This is the 64-bit installer. Use the x86 installer on 32-bit Windows."
   Abort
  ${EndIf}
 FunctionEnd
!endif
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
 CreateDirectory "$APPDATA\AnujClinicRouter\sql-queries"
 nsExec::ExecToStack 'icacls "$APPDATA\AnujClinicRouter\sql-queries" /inheritance:r /grant:r *S-1-5-18:(OI)(CI)F *S-1-5-32-544:(OI)(CI)F *S-1-5-19:(OI)(CI)RX'
 Pop $0
 Pop $1
 StrCmp $0 "0" +2
 Abort "Unable to secure SQL query folder."
 SetOutPath "$APPDATA\AnujClinicRouter\sql-queries"
 SetOverwrite off
 File /r "stage\resources\sql-queries\*"
 SetOverwrite on
 ; Upgrade only old marked draft placeholders from a completed local pack.
 nsExec::ExecToStack '"$INSTDIR\resources\runtime\node.exe" "$INSTDIR\resources\app\src\upgrade-queries.js" "$INSTDIR\resources\sql-queries" "$APPDATA\AnujClinicRouter\sql-queries"'
 Pop $0
 Pop $1
 StrCmp $0 "0" +2
 Abort "Unable to update SQL query files."
 SetOutPath "$INSTDIR"

 nsExec::ExecToStack '"$INSTDIR\resources\runtime\AnujClinicSyncRouter.exe" install'
 Pop $0
 Pop $1
 StrCmp $0 "0" +2
 Abort "Unable to install Windows background service."
 CreateShortcut "$DESKTOP\Anuj Clinic Sync Router.lnk" "$INSTDIR\electron.exe" "" "$INSTDIR\resources\app\desktop\logo.ico"
 WriteUninstaller "$INSTDIR\Uninstall.exe"
 WriteRegStr HKLM "Software\Microsoft\Windows\CurrentVersion\Uninstall\AnujClinicRouter" "DisplayName" "Anuj Nursing Home Sync Router"
 WriteRegStr HKLM "Software\Microsoft\Windows\CurrentVersion\Uninstall\AnujClinicRouter" "DisplayVersion" "${ROUTER_VERSION}"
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


