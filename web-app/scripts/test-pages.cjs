const assert=require('node:assert/strict');
(async()=>{
 const root='http://127.0.0.1:8080';
 let cookie='';
 async function request(path,opts={}){
  const response=await fetch(root+path,{redirect:'manual',...opts,headers:{Cookie:cookie,...opts.headers}});
  const c=response.headers.get('set-cookie');if(c)cookie=c.split(';')[0];
  return response;
 }
 let r=await request('/patient/login.php');
 assert.equal(r.status,200);
 const login=await r.text();
 assert.match(login,/Registration number/);
 const csrf=login.match(/name="_csrf" value="([^"]+)"/)[1];
 r=await request('/api/v1/index.php?op=login',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({_web_form:'1',_csrf:csrf,registration:'ANH45218',mobile:'9000000000'})});
 assert.equal(r.status,303);
 assert.match(r.headers.get('location'),/patient\/dashboard\.php/);
 r=await request('/patient/dashboard.php');assert.equal(r.status,200);
 const html=await r.text();assert.match(html,/Aarav Demo/);assert.match(html,/My registration/);
 r=await request('/patient/appointments.php');assert.equal(r.status,200);
 r=await request('/admin/login.php');assert.equal(r.status,200);
 const adminLogin=await r.text();
 let adminCsrf=adminLogin.match(/name="_csrf" value="([^"]+)"/)[1];
 r=await request('/api/v1/index.php?op=admin-login',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({_web_form:'1',_csrf:adminCsrf,username:'admin',password:'synthetic-admin-password-1234'})});
 assert.equal(r.status,303);
 r=await request('/admin/dashboard.php');assert.equal(r.status,200);
 r=await request('/admin/razorpay.php');assert.equal(r.status,200);
 const settings=await r.text();adminCsrf=settings.match(/name="_csrf" value="([^"]+)"/)[1];
 r=await request('/admin/razorpay.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({_csrf:adminCsrf,mode:'test','test[RAZORPAY_KEY_ID]':'rzp_test_synthetic','test[RAZORPAY_KEY_SECRET]':'synthetic-secret-not-real','test[RAZORPAY_WEBHOOK_SECRET]':'synthetic-webhook-not-real'})});
 assert.equal(r.status,302);
 r=await request('/admin/razorpay.php');const saved=await r.text();assert.match(saved,/Payment settings saved/);assert.match(saved,/Configured/);assert.doesNotMatch(saved,/synthetic-secret-not-real/);
 r=await request('/api/v1/index.php?op=state&area=admin');const apiState=await r.text();assert.doesNotMatch(apiState,/synthetic-secret-not-real|razorpay_credentials/);
 console.log('Admin login and encrypted payment settings UI passed');
 console.log('Native PHP form login, session and direct patient/admin pages passed');
})().catch(e=>{console.error(e);process.exitCode=1});
