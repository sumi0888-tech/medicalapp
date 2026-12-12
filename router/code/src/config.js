const fs=require('node:fs'),path=require('node:path');
const dir=process.env.ROUTER_DATA_DIR||path.join(process.env.ProgramData||process.cwd(),'AnujClinicRouter');
function load(){const c=JSON.parse(fs.readFileSync(path.join(dir,'config.json'),'utf8'));if(!['mysql','mssql'].includes(c.provider)||!c.apiUrl||!c.apiKey||!c.database)throw Error('Router configuration incomplete');const url=new URL(c.apiUrl);if(url.protocol!=='https:'&&!(c.development===true&&['localhost','127.0.0.1'].includes(url.hostname)))throw Error('HTTPS required');return c;}
module.exports={dir,load};
