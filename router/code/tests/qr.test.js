const {test}=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs/promises'),path=require('node:path'),os=require('node:os'),{generatePatientQR}=require('../src/qr-generator');
test('local QR encodes only opaque credential in fragment and writes a real PNG',async()=>{
 const dir=await fs.mkdtemp(path.join(os.tmpdir(),'clinic-qr-'));
 try{
 const token='a'.repeat(64);let url;
 const file=await generatePatientQR(dir,'10000',token,'https://example.com/data/sync-service/v1/index.php',{toFile:async(file,value,opts)=>{url=new URL(value);await require('qrcode').toFile(file,value,opts);}});
 const data=await fs.readFile(file);
 assert.equal(data.subarray(0,8).toString('hex'),'89504e470d0a1a0a');
 assert.equal(url.pathname,'/patient/scan-appointment.php');assert.equal(url.search,'');assert.equal(url.hash,'#key='+token);assert.equal(path.basename(file),'10000.png');
 await assert.rejects(generatePatientQR(dir,'../bad',token,'https://example.com'),/Invalid QR identity/);
 }finally{await fs.rm(dir,{recursive:true,force:true});}
});
