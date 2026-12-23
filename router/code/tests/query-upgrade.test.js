const {test}=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs'),os=require('node:os'),path=require('node:path');
const {upgradeQueries}=require('../src/upgrade-queries');
test('installer replaces draft placeholders, backs them up and preserves custom approved files',()=>{
 const root=fs.mkdtempSync(path.join(os.tmpdir(),'router-query-upgrade-'));
 try{
  const src=path.join(root,'src'),dst=path.join(root,'dst');fs.mkdirSync(src);fs.mkdirSync(dst);
  fs.writeFileSync(path.join(src,'patients.sql'),'SELECT completed');
  fs.writeFileSync(path.join(dst,'patients.sql'),'-- ROUTER_DRAFT');
  fs.writeFileSync(path.join(src,'doctors.sql'),'SELECT new');
  fs.writeFileSync(path.join(dst,'doctors.sql'),'SELECT custom');
  fs.writeFileSync(path.join(src,'appointment.sql'),'-- ROUTER_DRAFT incoming');
  fs.writeFileSync(path.join(dst,'appointment.sql'),'-- ROUTER_DRAFT existing');
  assert.equal(upgradeQueries(src,dst),1);
  assert.equal(fs.readFileSync(path.join(dst,'patients.sql'),'utf8'),'SELECT completed');
  assert.equal(fs.readFileSync(path.join(dst,'doctors.sql'),'utf8'),'SELECT custom');
  assert.equal(fs.readFileSync(path.join(dst,'appointment.sql'),'utf8'),'-- ROUTER_DRAFT existing');
  const backup=fs.readdirSync(dst).find(n=>n.startsWith('draft-backup-'));
  assert.equal(fs.readFileSync(path.join(dst,backup,'patients.sql'),'utf8'),'-- ROUTER_DRAFT');
 }finally{fs.rmSync(root,{recursive:true,force:true});}
});
test('installer upgrades only a known previous non-draft fingerprint',()=>{
 const root=fs.mkdtempSync(path.join(os.tmpdir(),'router-query-hash-'));
 try{
  const src=path.join(root,'src'),dst=path.join(root,'dst');fs.mkdirSync(src);fs.mkdirSync(dst);
  const old='SELECT old\n',hash=require('node:crypto').createHash('sha256').update(old).digest('hex');
  fs.writeFileSync(path.join(src,'patients.sql'),'-- ROUTER_REPLACES_SHA256: '+hash+'\nSELECT new');
  fs.writeFileSync(path.join(dst,'patients.sql'),old);
  assert.equal(upgradeQueries(src,dst),1);
  assert.match(fs.readFileSync(path.join(dst,'patients.sql'),'utf8'),/SELECT new/);
 }finally{fs.rmSync(root,{recursive:true,force:true});}
});
