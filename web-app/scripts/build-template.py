from pathlib import Path
import shutil
root=Path(__file__).resolve().parents[2]
src=root/'html_mockup_template'; dst=root/'web-app/public'
for p in src.rglob('*'):
 if not p.is_file() or p.parts[-2] in ('docs','fixtures') or p.suffix in ('.md','.txt'): continue
 target=dst/p.relative_to(src);target.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,target)
for p in dst.rglob('*.html'):
 s=p.read_text()
 s=s.replace('demo-store.js','server-store.js').replace('href="login.html">Exit demo</a>','href="login.html" data-action="logout">Sign out</a>')
 # Remove fake demo reset and prefilled credentials.
 import re
 s=re.sub(r'<button[^>]*data-action="reset-demo"[^>]*>.*?</button>','',s,flags=re.S)
 s=re.sub(r'(name="(?:registration|mobile|username|password|otp)"[^>]*?) value="[^"]*"','\\1',s)
 if p.parent.name=="admin" and p.name=="login.html":
  s=s.replace('<!-- MFA -->','')
  s=s.replace('<button class="btn" type="submit">','<div class="field"><label for="totp">Authenticator code (production)</label><input name="totp" id="totp" inputmode="numeric" autocomplete="one-time-code"></div><button class="btn" type="submit">',1)
 p.write_text(s)
for name in ('server-store.js','patient.js','admin.js','booking.js','components.js'):
 p=root/'web-app/template-overrides'/name
 if p.exists():shutil.copy2(p,dst/'js'/name)
