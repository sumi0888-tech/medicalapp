'use strict';
const fs=require('node:fs'),path=require('node:path'),crypto=require('node:crypto');
function read(dir,name){try{return JSON.parse(fs.readFileSync(path.join(dir,name),'utf8'))}catch{return null}}
function write(dir,name,data){fs.mkdirSync(dir,{recursive:true});const target=path.join(dir,name),tmp=target+'.'+process.pid+'.'+crypto.randomBytes(4).toString('hex')+'.tmp';try{fs.writeFileSync(tmp,JSON.stringify(data),{flag:'wx'});fs.renameSync(tmp,target)}finally{fs.rmSync(tmp,{force:true})}}
function command(dir){const c=read(dir,'qr-control.json');if(!c||!['paused','run','test'].includes(c.mode)||typeof c.id!=='string'||(c.mode==='test'&&(!Number.isInteger(c.limit)||c.limit<1||c.limit>100)))return {mode:'paused',id:'default'};return c;}
function progress(dir,c=command(dir)){const p=read(dir,'qr-test-progress.json');return p?.id===c.id&&Number.isInteger(p.used)&&p.used>=0?p.used:0;}
function setCommand(dir,mode,limit){if(!['paused','run','test'].includes(mode)||(mode==='test'&&(!Number.isInteger(limit)||limit<1||limit>100)))throw Error('Test count must be 1 to 100');const c={mode,id:crypto.randomBytes(16).toString('hex'),...(mode==='test'?{limit}:{})};write(dir,'qr-control.json',c);return c;}
function reserve(dir,id){const c=command(dir);if(c.id!==id||c.mode==='paused')return false;if(c.mode==='run')return true;const used=progress(dir,c);if(used>=c.limit)return false;write(dir,'qr-test-progress.json',{id:c.id,used:used+1});return true;}
module.exports={command,progress,setCommand,reserve};
