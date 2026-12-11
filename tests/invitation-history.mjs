import assert from 'node:assert/strict';
import {invitationHistory,historyState,invitationAllowed,validPolicy,HISTORY_KEY} from '../assets/invitation-history.js';
const DAY=86400000, HOUR=3600000, start=Date.UTC(2026,11,11,12);
const policy={delay_seconds:45,max_per_session:1,cooldown_hours:24,max_per_week:2,repeat_days:30,dismiss_days:7,display_seconds:20};
let checks=0;const check=(test,message)=>{assert.ok(test,message);checks++;};
function fixture(){
 let time=start,held=false,disabled=false;const entries=new Map();
 const storage={getItem:k=>entries.get(k)??null,setItem:(k,v)=>entries.set(k,v)};
 const locks={async request(name,options,work){if(held){if(options.ifAvailable)return work(null);await new Promise(r=>setTimeout(r,0));}held=true;try{return await work({name});}finally{held=false;}}};
 const config={storage,locks,clock:()=>time,disabled:()=>disabled};
 return {config,entries,storage,get time(){return time;},advance:ms=>time+=ms,disable:()=>disabled=true};
}
{
 const f=fixture(),one=invitationHistory(f.config),two=invitationHistory(f.config);let shown=0;
 const results=await Promise.all([one.claim(policy,'tip-a',()=>true,()=>shown++),two.claim(policy,'tip-b',()=>true,()=>shown++)]);
 check(shown===1&&results.filter(Boolean).length===1,'Concurrent tabs atomically show at most one invitation');
 check(!await two.allowed(policy),'Navigation/new tab inherits the cap');
 f.advance(31*60000);check(!await invitationHistory(f.config).allowed(policy),'New session still observes cross-visit cooldown');
 f.advance(24*HOUR);check(!await two.allowed(policy,'tip-a'),'Same message remains quiet on a later visit');
 check(await two.claim(policy,'tip-b',()=>true,()=>shown++),'Different message may show after daily interval');
 f.advance(DAY);check(!await one.allowed(policy,'tip-c'),'Two per rolling week covers multiple visits');
 f.advance(6*DAY);check(await one.allowed(policy,'tip-c'),'Rolling window expires by elapsed time, not a calendar-week reset');
 check(!await one.allowed(policy,'tip-a'),'Message repeat cap outlasts week cap');
 f.advance(23*DAY);check(await one.allowed(policy,'tip-a'),'Same message can return after configured thirty days');
 const raw=f.entries.get(HISTORY_KEY);check(!/visitor|http|query|language|user_id/.test(raw),'Local record has no visitor ID, URL, query or language history');
}
{
 const f=fixture(),history=invitationHistory(f.config);await history.claim(policy,'tip-a',()=>true,()=>{});await history.dismiss(policy);
 f.advance(DAY);check(!await invitationHistory(f.config).allowed(policy,'tip-b'),'Not now survives reload and browser revisit');
 f.advance(6*DAY);check(await history.allowed(policy,'tip-b'),'Not now ends exactly at configured seven-day boundary');
}
{
 const f=fixture(),history=invitationHistory(f.config);await history.touch();await history.quietSession();
 f.advance(20*60000);await history.touch();f.advance(20*60000);check(!await history.allowed(policy),'Active page keeps quiet session alive');
 f.advance(30*60000);check(await history.allowed(policy),'Quiet session ends after thirty inactive minutes');
}
{
 const f=fixture(),history=invitationHistory(f.config);await history.claim(policy,'tip-a',()=>true,()=>{});
 f.advance(25*HOUR);check(await history.allowed(policy,'tip-b'),'Current policy permits a fresh message');
 check(!await history.allowed({...policy,cooldown_hours:72},'tip-b'),'Stricter saved policy applies to existing history');
 f.disable();check(!await invitationHistory(f.config).allowed(policy,'tip-b'),'Explicit opt-out has no automatic expiry');
}
{
 const f=fixture(),h=invitationHistory(f.config);let displayed=false;
 check(!await h.claim(policy,'tip-a',()=>false,()=>displayed=true)&&!displayed,'Changed visibility guard cancels reservation');
 check(await h.allowed(policy),'Cancelled reservation consumes no quota');
 f.storage.setItem=()=>{throw Error('Quota exceeded');};
 check(!await h.claim(policy,'tip-a',()=>true,()=>displayed=true)&&!displayed,'Storage failure never displays an unrecorded message');
 check(!h.available(),'Storage failure disables automatic invitations for this document');
 check(!await invitationHistory({...f.config,locks:null}).allowed(policy),'Missing Web Locks fails quietly');
}
{
 const f=fixture();f.entries.set(HISTORY_KEY,'broken JSON');
 check(!await invitationHistory(f.config).allowed(policy),'Corrupt storage is not reset into a fresh visit');
 f.entries.clear();const h=invitationHistory(f.config);await h.touch();f.advance(-HOUR);
 check(!await h.allowed(policy),'Clock rollback does not bypass quiet time');
 assert.throws(()=>historyState('{"v":1}',start));checks++;
 const state=historyState(null,start);check(!invitationAllowed(state,{...policy,max_per_week:100},start),'Unsafe/unrecognized policy rejected');
}
check(validPolicy({...policy,delay_seconds:10,bubble_height_percent:80}),"Ten-second delay and configured height are accepted");
check(!validPolicy({...policy,delay_seconds:0})&&!validPolicy({...policy,bubble_height_percent:101})&&!validPolicy({...policy,bubble_height_percent:NaN}),"Invalid timing and height are rejected");
console.log(JSON.stringify({passed:true,checks}));
