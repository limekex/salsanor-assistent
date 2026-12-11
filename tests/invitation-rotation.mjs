import assert from 'node:assert/strict';
import {nextInvitation,validRotation} from '../assets/invitation-rotation.js';
import {invitationHistory,HISTORY_KEY} from '../assets/invitation-history.js';
let checks=0;const check=(value,name)=>{assert.ok(value,name);checks++;};
const items=[{id:'a',weight:100},{id:'b',weight:50},{id:'c',weight:25}];
for(let phase=0;phase<7;phase++){
 let previous,counts={a:0,b:0,c:0};
 for(let i=0;i<70;i++){
  const result=nextInvitation(items,previous,()=>phase/7);previous=JSON.parse(JSON.stringify(result.rotation));counts[result.invitation.id]++;
  assert.ok(validRotation(previous));
 }
 check(JSON.stringify(counts)===JSON.stringify({a:40,b:20,c:10}),'Every initial phase retains 4:2:1 proportions');
}
{
 const firstCounts={a:0,b:0,c:0};for(let phase=0;phase<7;phase++)firstCounts[nextInvitation(items,undefined,()=>phase/7).invitation.id]++;
 check(JSON.stringify(firstCounts)===JSON.stringify({a:4,b:2,c:1}),'New-browser first impressions have the same weighted distribution');
 let previous,randomCalls=0,counts={a:0,b:0};
 for(let i=0;i<20;i++){
  const pair=i%2?[{id:'b',weight:50},{id:'a',weight:50}]:[{id:'a',weight:50},{id:'b',weight:50}];
  const result=nextInvitation(pair,previous,()=>{randomCalls++;return 0;});previous=result.rotation;counts[result.invitation.id]++;
 }
 check(counts.a===10&&counts.b===10&&randomCalls===1,'Equal weights rotate evenly and response order does not reset progress');
 const result=nextInvitation([{id:'a',weight:1},{id:'b',weight:100}],previous,()=>0);
 check(result.invitation.id==='b','Weight changes immediately rebuild the rotation');
 check(nextInvitation([{id:'c',weight:1}],result.rotation,()=>0).invitation.id==='c','Removed sources are discarded from rotation');
 let rotation,low=0;for(let i=0;i<101;i++){const r=nextInvitation([{id:'a',weight:100},{id:'b',weight:1}],rotation,()=>0);rotation=r.rotation;if(r.invitation.id==='b')low++;}
 check(low===1,'Minimum-weight messages remain in the rotation');
}
const DAY=86400000,policy={delay_seconds:10,max_per_session:1,cooldown_hours:24,max_per_week:7,repeat_days:1,dismiss_days:7,display_seconds:20};
function fixture(){
 let time=Date.UTC(2026,11,11,12),held=false;const entries=new Map();
 const storage={getItem:k=>entries.get(k)??null,setItem:(k,v)=>entries.set(k,v)};
 const locks={async request(name,options,work){if(held)return work(null);held=true;try{return await work({name});}finally{held=false;}}};
 return {entries,config:{storage,locks,clock:()=>time,random:()=>0},advance:ms=>time+=ms};
}
{
 const f=fixture(),counts={a:0,b:0,c:0};
 for(let i=0;i<14;i++){
  assert.equal(await invitationHistory(f.config).claimFrom(policy,items,()=>true,item=>counts[item.id]++),true);f.advance(DAY);
 }
 check(counts.a===8&&counts.b===4&&counts.c===2,'Weighted progress survives reloads and new visits');
 const state=JSON.parse(f.entries.get(HISTORY_KEY));check(state.rotation.length===3&&state.shown.length===14,'One persisted record per actual impression');
}
{
 const f=fixture(),history=invitationHistory(f.config),limited={...policy,repeat_days:30},shown=[];
 for(let i=0;i<3;i++){await history.claimFrom(limited,items,()=>true,item=>shown.push(item.id));f.advance(DAY);}
 check(shown.join(',')==='a,b,c','Repeat-paused high weights let every remaining message through');
 const before=f.entries.get(HISTORY_KEY);
 check(!await history.claimFrom(limited,items,()=>true,()=>assert.fail())&&before===f.entries.get(HISTORY_KEY),'All messages paused: no impression or rotation advance');
}
{
 const f=fixture(),one=invitationHistory(f.config),two=invitationHistory(f.config),seen=[];
 await Promise.all([one.claimFrom(policy,items,()=>true,item=>seen.push(item.id)),two.claimFrom(policy,items,()=>true,item=>seen.push(item.id))]);
 check(seen.length===1&&JSON.parse(f.entries.get(HISTORY_KEY)).shown.length===1,'Concurrent tabs reserve one weighted impression atomically');
 const before=f.entries.get(HISTORY_KEY);f.advance(DAY);
 check(!await two.claimFrom(policy,items,()=>false,()=>assert.fail())&&before===f.entries.get(HISTORY_KEY),'Cancelled display does not advance the rotation');
 f.config.storage.setItem=()=>{throw Error('Storage full');};
 check(!await one.claimFrom(policy,items,()=>true,()=>assert.fail()),'Failed persistence cannot display an unrecorded weighted choice');
}
for(const bad of [[{id:'a',weight:0}],[{id:'a',weight:101}],[{id:'a',weight:1},{id:'a',weight:2}]]){
 const f=fixture();check(!await invitationHistory(f.config).claimFrom(policy,bad,()=>true,()=>assert.fail()),'Malformed pool is rejected');
}
console.log(JSON.stringify({passed:true,checks}));
