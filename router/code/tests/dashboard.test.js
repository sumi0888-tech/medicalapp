const {test}=require('node:test'),assert=require('node:assert/strict');
const {controller,queryService}=require('../src/service-control');
const {dashboardHealth}=require('../src/dashboard-health');
test('restart waits for stopped state, then starts and verifies running',async()=>{
    let state=4,clock=0,pending=0;const calls=[];
    const exec=async(_,args)=>{
        calls.push(args[0]);
        if(args[0]==='stop'){state=3;pending=1;}
        if(args[0]==='start'){assert.equal(state,1);state=2;pending=4;}
        return {stdout:'STATE : '+state};
    };
    const c=controller(exec,{platform:'win32',now:()=>clock,wait:async()=>{clock+=500;if(pending)state=pending;pending=0;}});
    assert.equal((await c.run('restart')).state,'running');
    assert.deepEqual(calls.filter(x=>x!=='query'),['stop','start']);
});
test('restart starts a stopped service without issuing stop',async()=>{
    let state=1;const calls=[];
    const c=controller(async(_,args)=>{calls.push(args[0]);if(args[0]==='start')state=4;return {stdout:'STATE : '+state};},{platform:'win32'});
    assert.equal((await c.run('restart')).state,'running');
    assert.deepEqual(calls.filter(x=>x!=='query'),['start']);
});
test('service query recognizes missing service and permission failure',async()=>{
    const missing=await queryService(async()=>{throw Object.assign(Error(),{code:1060});},'win32');
    assert.equal(missing.state,'not-installed');
    const denied=await queryService(async()=>{throw Object.assign(Error(),{code:5});},'win32');
    assert.equal(denied.installed,null);
    assert.equal((await queryService(async()=>({stdout:'unexpected'}),'win32')).state,'unknown');
});
test('service control rejects simultaneous commands',async()=>{
    let release,state=1;
    const c=controller(async(_,args)=>{
        if(args[0]==='start'){await new Promise(r=>{release=r});state=4;}
        return {stdout:'STATE : '+state};
    },{platform:'win32'});
    const first=c.run('start');
    await assert.rejects(c.run('restart'),/already in progress/);
    while(!release)await new Promise(r=>setImmediate(r));
    release();await first;
});
test('dashboard never treats stopped or stale service as online',()=>{
    const now=Date.parse('2026-12-20T12:00:00Z');
    const last=new Date(now-1000).toISOString();
    const streams=Object.fromEntries(['appointments','tokens','masters','heartbeat'].map(k=>[k,{ok:true,last}]));
    const snapshot={phase:'running',updated:last,streams};
    assert.equal(dashboardHealth({state:'running'},snapshot,true,{},now).state,'online');
    assert.equal(dashboardHealth({state:'stopped'},snapshot,true,{},now).streams.appointments.state,'offline');
    assert.equal(dashboardHealth({state:'running'},{...snapshot,updated:'2020-01-01'},true,{},now).state,'stale');
    assert.equal(dashboardHealth({state:'running'},{...snapshot,streams:{...streams,tokens:{ok:false,last,code:'UNKNOWN'}}},true,{},now).streams.tokens.state,'offline');
    assert.equal(dashboardHealth({state:'running'},{...snapshot,phase:'starting',streams:{}},true,{},now).streams.tokens.state,'pending');
    assert.equal(dashboardHealth({state:'running'},snapshot,false,{},now).streams.tokens.state,'pending');
});
