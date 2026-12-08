const {chromium,firefox,webkit}=require('playwright');
const axe=require('axe-core');
const assert=require('node:assert/strict');
const fs=require('node:fs/promises');
const base=process.env.APP_URL;
const engine=process.env.REVIEW_BROWSER;
const dir='design-review/acceptance';
const paths=['/','/academics','/admissions','/tuition-fees','/financial-aid','/academic-calendar','/faculty','/administration','/notices','/news','/research','/alumni','/galleries','/downloads','/contact','/navigation/directory','/search'];
(async()=>{
 assert.equal(base,'http://127.0.0.1:8173');
 assert.ok(['chromium','firefox','webkit'].includes(engine));
 await fs.mkdir(dir,{recursive:true});
 const browser=await {chromium,firefox,webkit}[engine].launch();
 const rows=[],failures=[];
 try{
 for(const viewport of [{width:1440,height:900},{width:390,height:844}]){
   for(const path of paths){
     const context=await browser.newContext({viewport,reducedMotion:'reduce'});
     const page=await context.newPage();
     const row={path,viewport:viewport.width,browser:engine,errors:[]};
     page.on('pageerror',error=>row.errors.push(String(error.message)));
     await page.route('**/*',route=>new URL(route.request().url()).origin===base?route.continue():route.abort());
     try{
       await page.addInitScript(()=>{
         window.__lab={lcp:null,cls:null};
         if(typeof PerformanceObserver==='undefined')return;
         const types=PerformanceObserver.supportedEntryTypes||[];
         if(types.includes('largest-contentful-paint')){
           new PerformanceObserver(list=>{for(const e of list.getEntries())window.__lab.lcp=e.startTime}).observe({type:'largest-contentful-paint',buffered:true});
         }
         if(types.includes('layout-shift')){
           window.__lab.cls=0;let start=0,last=0,value=0;
           new PerformanceObserver(list=>{for(const e of list.getEntries()){if(e.hadRecentInput)continue;if(e.startTime-last>1000||e.startTime-start>5000){start=e.startTime;value=0}value+=e.value;last=e.startTime;window.__lab.cls=Math.max(window.__lab.cls,value)}}).observe({type:'layout-shift',buffered:true});
         }
       });
       const response=await page.goto(base+path,{waitUntil:'load',timeout:30000});
       assert.equal(response.status(),200);
       await page.locator('.atlas-header-refined').waitFor({timeout:15000});
       await page.evaluate(()=>Promise.race([document.fonts.ready,new Promise(resolve=>setTimeout(resolve,3000))]));
       await page.waitForTimeout(1500);
       row.lab=await page.evaluate(()=>{
         const n=performance.getEntriesByType('navigation')[0];
         const r=performance.getEntriesByType('resource').filter(x=>new URL(x.name,location.href).origin===location.origin);
         return {ttfbMs:n?Math.round(n.responseStart):null,lcpMs:window.__lab.lcp===null?null:Math.round(window.__lab.lcp),cls:window.__lab.cls,observedTransferBytes:r.reduce((a,x)=>a+(x.transferSize||0),n?.transferSize||0),scriptBytes:r.filter(x=>x.initiatorType==='script').reduce((a,x)=>a+(x.transferSize||0),0),resources:r.length};
       });
       assert.equal(await page.locator('main h1').count(),1);
       assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2),'Horizontal overflow');
       await page.addScriptTag({content:axe.source});
       const scan=await page.evaluate(()=>window.axe.run({runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']}}));
       row.accessibility=scan.violations.map(v=>({id:v.id,impact:v.impact,nodes:v.nodes.map(n=>({target:n.target,summary:n.failureSummary}))}));
       row.incomplete=scan.incomplete.map(v=>({id:v.id,count:v.nodes.length}));
       if(row.errors.length)failures.push({path,viewport:viewport.width,errors:row.errors});
       if(['/','/academics','/admissions'].includes(path)){
         const key=path==='/'?'home':path.slice(1);
         await page.screenshot({path:dir+'/'+key+'-'+viewport.width+'.png',animations:'disabled',timeout:20000});
       }
     }catch(e){row.errors.push(String(e.message));failures.push({path,viewport:viewport.width,errors:row.errors})}
     finally{rows.push(row);await context.close()}
   }
 }
 await fs.writeFile(dir+'/acceptance.json',JSON.stringify({engine,environment:'isolated synthetic data, local server; not field Core Web Vitals',rows,failures},null,2));
 console.log('ACCEPTANCE_RESULT '+JSON.stringify({engine,checked:rows.length,functionalFailures:failures.length,accessibilityViolations:rows.reduce((n,r)=>n+(r.accessibility?.length||0),0)}));
 assert.equal(failures.length,0);
 }finally{await browser.close()}
})().catch(error=>{console.error(error);process.exitCode=1});
