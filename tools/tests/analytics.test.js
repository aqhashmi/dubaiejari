'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = fs.readFileSync(path.join(__dirname, '../../public_html/assets/js/analytics.js'), 'utf8');
const key = 'ejari_analytics_consent_v1';
const id = 'G-TESTONLY123';
const stored = value => JSON.stringify({value, expires: Date.now()+100000});
function run({id: measurement = id, prior, eligible = true, search = '', hash = '', hostname = 'dubaiejariservices.com', storageBlocked = false, hasForm = false} = {}) {
  const handlers = {}, scripts = [], cookies = [], store = new Map();
  if (prior !== undefined) store.set(key, prior);
  const make = () => ({hidden: true, events: {}, addEventListener(n,f){this.events[n]=f}, setAttribute(){}, focus(){}, click(){this.events.click()}});
  const accept = make(), reject = make(), settings = make(), banner = make();
  banner.querySelector = selector => selector.includes('granted') ? accept : reject;
  const location = {protocol:'https:', hostname, search, hash, origin:'https://'+hostname, pathname:'/ar/', reloaded:0, reload(){this.reloaded++}};
  const document = {
    body:{dataset:{analyticsId:measurement, analyticsEligible:String(eligible), analyticsPath:'/ar/'}},
    referrer:'https://example.com/private?email=private@example.com',
    head:{append:s=>scripts.push(s)}, createElement:()=>({}),
    getElementById:()=>banner,
    querySelector:s=>s==='form'?(hasForm?{}:null):settings,
    addEventListener(){}, set cookie(value){cookies.push(value)}
  };
  const window = {addEventListener(n,f){handlers[n]=f}};
  const localStorage = {getItem(k){if(storageBlocked)throw Error('blocked');return store.get(k)||null},setItem(k,v){if(storageBlocked)throw Error('blocked');store.set(k,v)}};
  vm.runInNewContext(source,{window,document,location,localStorage,Date,URL,setTimeout:()=>1,clearTimeout:()=>{}});
  return {accept,reject,settings,banner,scripts,cookies,window,location,handlers,store};
}
let t=run();
assert.equal(t.scripts.length,0);
assert.equal(t.banner.hidden,false);
assert.equal(t.window.dataLayer,undefined);
t.reject.click(); assert.equal(t.scripts.length,0); assert.equal(t.banner.hidden,true);
t.settings.click(); assert.equal(t.banner.hidden,false);
t.accept.click(); assert.equal(t.scripts.length,1);
assert.equal(t.scripts[0].src,'https://www.googletagmanager.com/gtag/js?id='+id);
const commands=t.window.dataLayer.map(x=>Array.from(x));
assert.deepEqual(Array.from(commands,x=>x[0]),['consent','consent','js','config','event']);
assert.equal(commands[0][2].analytics_storage,'denied');
assert.equal(commands[1][2].analytics_storage,'granted');
for(const k of ['ad_storage','ad_user_data','ad_personalization']) assert.equal(commands[1][2][k],'denied');
assert.equal(commands[3][2].send_page_view,false);
assert.equal(commands[3][2].allow_google_signals,false);
assert.equal(commands[4][1],'page_view');
assert.equal(commands[4][2].page_location,'https://dubaiejariservices.com/ar/');
assert.equal(commands[4][2].page_referrer,'https://example.com/');
assert.ok(!JSON.stringify(commands).includes('private@example.com'));
t.handlers.pageshow(); assert.equal(t.scripts.length,1);
t.settings.click(); t.reject.click(); assert.equal(t.window['ga-disable-'+id],true);
assert.equal(t.location.reloaded,1); assert.ok(t.cookies.some(x=>x.startsWith('_ga_TESTONLY123=;')));
t=run({prior:stored('granted')}); assert.equal(t.scripts.length,1);
t.store.set(key,stored('denied'));t.handlers.storage({key});assert.equal(t.location.reloaded,1);
for(const opts of [{id:''},{id:'INVALID'},{prior:stored('denied')},{prior:'{"value":"granted","expires":1}'},{prior:stored('granted'),eligible:false},{prior:stored('granted'),hasForm:true},{prior:stored('granted'),search:'?session_id=secret'},{prior:stored('granted'),hash:'#secret'},{prior:stored('granted'),hostname:'staging.example.com'}]){
  t=run(opts); assert.equal(t.scripts.length,0,JSON.stringify(opts));
}
t=run({storageBlocked:true});t.accept.click();assert.equal(t.scripts.length,0);
console.log('PASS: blank/invalid ID, consent before network, reject, persistence, bilingual path, sanitized referrer, one page view, ads denied, withdrawal, cross-tab change, expired consent, sensitive routes/URL exclusion, storage failure, staging guard.');
