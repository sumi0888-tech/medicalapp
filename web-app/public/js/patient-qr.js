'use strict';
const token=new URLSearchParams(location.hash.slice(1)).get('key');
history.replaceState(null,'',location.pathname);
if(/^[a-f0-9]{64}$/.test(token||'')){
    document.getElementById('qr-token').value=token;
    document.getElementById('qr-form').submit();
}else if(document.getElementById('qr-form').dataset.alreadySignedIn==='1')location.replace('appointments.php');
else document.getElementById('message').textContent='This QR is invalid. Please scan the original code.';

