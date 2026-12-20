'use strict';
// Installer-only: replace shipped draft placeholders, never silently overwrite
// an already non-draft clinic mapping. Back up the originals.
const fs=require('node:fs'),path=require('node:path'),crypto=require('node:crypto');
function fingerprint(sql){return crypto.createHash('sha256').update(sql.replace(/^\uFEFF/,'').replace(/\r\n/g,'\n')).digest('hex');}
const names=['patients.sql','doctors.sql','register.sql','appointment.sql','cancel.sql','tokens.sql','appointmentStatuses.sql','payment.sql','paymentHistory.sql','clinicAppointmentHistory.sql','qrPending.sql','qrMark.sql','qrProgress.sql','qrKeyPending.sql','qrKeyAck.sql','followup.sql','last-booked-token.sql','setup-mapping-tables.sql'];
function upgradeQueries(source,target){
    fs.mkdirSync(target,{recursive:true});
    const backup=path.join(target,'draft-backup-'+Date.now());
    let replaced=0;
    for(const name of names){
        const incoming=path.join(source,name),existing=path.join(target,name);
        if(!fs.existsSync(incoming))continue;
        const next=fs.readFileSync(incoming,'utf8');
        if(!next.trim()||/ROUTER_DRAFT/i.test(next))continue;
        if(!fs.existsSync(existing)){fs.copyFileSync(incoming,existing,fs.constants.COPYFILE_EXCL);continue;}
        const old=fs.readFileSync(existing,'utf8');
        const replacements=Array.from(next.matchAll(/^-- ROUTER_REPLACES_SHA256: ([a-f0-9]{64})\s*$/gm),m=>m[1]);
        if(!/ROUTER_DRAFT/i.test(old)&&!replacements.includes(fingerprint(old)))continue;
        fs.mkdirSync(backup,{recursive:true});
        fs.copyFileSync(existing,path.join(backup,name),fs.constants.COPYFILE_EXCL);
        const tmp=existing+'.upgrade-'+process.pid;
        try{fs.copyFileSync(incoming,tmp,fs.constants.COPYFILE_EXCL);fs.renameSync(tmp,existing);replaced++;}
        finally{fs.rmSync(tmp,{force:true});}
    }
    return replaced;
}
if(require.main===module){
    try{const [source,target]=process.argv.slice(2);if(!source||!target)throw Error('Invalid arguments');console.log('Draft SQL placeholders replaced: '+upgradeQueries(source,target));}
    catch{console.error('SQL query installation failed');process.exitCode=1;}
}
module.exports={upgradeQueries};



