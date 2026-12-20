const {chromium}=require('playwright'),assert=require('node:assert/strict'),fs=require('node:fs');
(async()=>{
 const root='http://127.0.0.1:8080';
 const browser=await chromium.launch({headless:true,channel:'chrome',args:['--no-sandbox']});
 const page=await browser.newPage({viewport:{width:400,height:780},deviceScaleFactor:1});
 const out=process.env.UI_ARTIFACT_DIR||'/tmp/patient-ui';fs.mkdirSync(out,{recursive:true});
 try{
  await page.route('https://checkout.razorpay.com/**',route=>route.abort());
  await page.goto(root+'/patient/login.php');
  const csrf=await page.locator('input[name="_csrf"]').first().inputValue();
  const login=await page.request.post(root+'/api/v1/index.php?op=login',{form:{_web_form:'1',_csrf:csrf,registration:'ANH45218',mobile:'9000000000'},maxRedirects:0});
  assert.equal(login.status(),303);
  await page.goto(root+'/patient/appointments.php');
  const href=await page.locator('a[href^="appointment.php?id="]').first().getAttribute('href');
  await page.goto(root+'/patient/'+href);
  await page.locator('.queue-grid').waitFor();
  assert.match(await page.locator('.payment-card').innerText(),/Payment details/);
  assert.match(await page.locator('.doctor-heading').innerText(),/Deepak Gangwar/);
  const receipt=await page.locator('a[href^="receipt.php?id="]').getAttribute('href');
  await page.screenshot({path:out+'/appointment.png',fullPage:true});
  const link=page.locator('.portal-menu-toggle');await link.click();assert.equal(await link.getAttribute('aria-expanded'),'true');await link.click();
  for(const width of [320,400,768,1280]){
   await page.setViewportSize({width,height:780});
   const size=await page.evaluate(()=>[document.documentElement.scrollWidth,innerWidth]);assert.ok(size[0]<=size[1], 'appointment overflow at '+width);
  }
  await page.setViewportSize({width:400,height:780});
  await page.goto(root+'/patient/'+receipt);
  const download=await page.locator('a[href*="format=pdf"]').getAttribute('href');
  const res=await page.request.get(root+'/patient/'+download);
  assert.equal(res.status(),200);assert.match(res.headers()['content-type'],/application\/pdf/);
  const bytes=await res.body();assert.equal(bytes.subarray(0,8).toString(),'%PDF-1.4');fs.writeFileSync(out+'/receipt-download.pdf',bytes);
  await page.screenshot({path:out+'/receipt.png',fullPage:true});
  await page.pdf({path:out+'/receipt-print.pdf',format:'A4',printBackground:true,preferCSSPageSize:true});
  const state=await page.request.get(root+'/api/v1/index.php?op=state');const j=await state.json();
  const parts=Object.fromEntries(new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Kolkata',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date()).map(p=>[p.type,p.value]));const date=parts.year+'-'+parts.month+'-'+parts.day;
  const book=await page.request.post(root+'/api/v1/index.php?op=book',{headers:{'X-CSRF-Token':j.data.csrf},data:{doctor:'poonam',date}});
  assert.equal(book.status(),201,await book.text());const booking=(await book.json()).data.id;
  await page.goto(root+'/patient/payment.php?id='+encodeURIComponent(booking));
  assert.match(await page.locator('.checkout-summary').innerText(),new RegExp(booking));
  assert.match(await page.locator('.checkout-summary').innerText(),/Patient/);
  assert.match(await page.locator('.checkout-payment').innerText(),/Total payable/);
  for(const width of [320,400,768,1280]){
   await page.setViewportSize({width,height:780});const size=await page.evaluate(()=>[document.documentElement.scrollWidth,innerWidth]);assert.ok(size[0]<=size[1],'checkout overflow at '+width);
  }
  await page.setViewportSize({width:400,height:780});await page.screenshot({path:out+'/payment.png',fullPage:true});
  const unauth=await browser.newContext();const privatePdf=await unauth.request.get(root+'/patient/'+download,{maxRedirects:0});assert.equal(privatePdf.status(),302);await unauth.close();
  console.log('Mobile appointment, payment summary, receipt PDF, authorization and 320/400/768/1280px overflow checks passed');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1});
