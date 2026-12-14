!macro customInstall
  SetShellVarContext all
  CreateDirectory "$APPDATA\AnujClinicRouter"
  nsExec::ExecToLog 'icacls "$APPDATA\AnujClinicRouter" /inheritance:r /grant:r *S-1-5-18:(OI)(CI)F *S-1-5-32-544:(OI)(CI)F *S-1-5-19:(OI)(CI)M'
  nsExec::ExecToLog '"$INSTDIR\resources\runtime\AnujClinicSyncRouter.exe" stop'
  nsExec::ExecToLog '"$INSTDIR\resources\runtime\AnujClinicSyncRouter.exe" uninstall'
  nsExec::ExecToLog '"$INSTDIR\resources\runtime\AnujClinicSyncRouter.exe" install'
  nsExec::ExecToLog '"$INSTDIR\resources\runtime\AnujClinicSyncRouter.exe" start'
!macroend
!macro customUnInstall
  nsExec::ExecToLog '"$INSTDIR\resources\runtime\AnujClinicSyncRouter.exe" stop'
  nsExec::ExecToLog '"$INSTDIR\resources\runtime\AnujClinicSyncRouter.exe" uninstall'
!macroend
