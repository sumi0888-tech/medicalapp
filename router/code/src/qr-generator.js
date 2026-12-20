'use strict';
const fs=require('node:fs/promises'),path=require('node:path'),crypto=require('node:crypto');
async function generatePatientQR(directory,registration,reference,apiUrl,encoder){
    if(!/^\d{1,32}$/.test(String(registration))||!/^[a-f0-9]{64}$/.test(reference))throw Error('Invalid QR identity');
    const url=new URL('/patient/scan-appointment.php',apiUrl);
    url.hash='key='+reference;
    await fs.mkdir(directory,{recursive:true});
    const file=path.join(directory,String(registration)+'.png');
    const tmp=file+'.'+crypto.randomBytes(8).toString('hex')+'.tmp';
    try{
        await (encoder||require('qrcode')).toFile(tmp,url.toString(),{type:'png',width:500,margin:4,errorCorrectionLevel:'H'});
        await fs.rename(tmp,file);
        return file;
    }finally{await fs.rm(tmp,{force:true});}
}
module.exports={generatePatientQR};
