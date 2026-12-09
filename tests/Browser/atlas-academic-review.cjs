const {chromium}=require('playwright-core');
const assert=require('node:assert/strict'),fs=require('node:fs/promises');
(async()=>{
 const base=process.env.APP_URL;assert.equal(base,'http://127.0.0.1:8173');
 const browser=await chromium.launch({executablePath:process.env.CHROME,args:['--no-sandbox']});
 const results=[],failures=[];
 await fs.mkdir('design-review/academics',{recursive:true});
 try{
  const ctx=await browser.newContext({reducedMotion:'reduce'});
  await ctx.route('**/*',r=>new URL(r.request().url()).origin===base?r.continue():r.abort());
  const page=await ctx.newPage();
  await page.goto(base+'/academics');
  const links=await page.locator('main a[href]').evaluateAll(nodes=>[...new Set(nodes.map(n=>new URL(n.href).pathname).filter(p=>/^\/(academics|departments|programmes)\//.test(p)))]);
  const paths=[...new Set(['/academics','/academic-information','/faculty/deans','/academic-calendar',...links])];
  for(const width of [320,390,768,1440]){
   await page.setViewportSize({width,height:900});
   for(const path of paths){
    try{
     const response=await page.goto(base+path);assert.ok(response?.ok(),'HTTP '+response?.status());
     await page.locator('.academic-suite').waitFor();
     await page.evaluate(()=>document.fonts.ready);
     const data=await page.evaluate(()=>{const h=document.querySelector('main h1'),style=getComputedStyle(h);return {h1:document.querySelectorAll('main h1').length,size:parseFloat(style.fontSize),font:style.fontFamily,overflow:document.documentElement.scrollWidth-innerWidth,offenders:[...document.querySelectorAll('main *')].filter(e=>e.getBoundingClientRect().width&&e.getBoundingClientRect().right>innerWidth+2).slice(0,10).map(e=>String(e.className))}});
     results.push({path,width,...data});
     if(width===390||width===1440||data.overflow>2)await page.screenshot({path:'design-review/academics/'+path.slice(1).replaceAll('/','-')+'-'+width+'.png',fullPage:true,animations:'disabled',timeout:20000});
     assert.equal(data.h1,1);assert.ok(data.font.includes('Manrope'));
     if(path==='/faculty/deans'||path==='/academic-information'||path==='/academic-calendar'||path.startsWith('/academics/')){
       assert.equal(await page.locator('[data-academic-design="refined"]').count(),1,'Marked academic page not upgraded');
     }
     if(path==='/faculty/deans'){
       assert.equal(await page.locator('.atlas-archive-filter').count(),0,'Oversized dean search panel remains');
       assert.equal(await page.getByRole('searchbox',{name:'Search deans by name'}).count(),1,'Compact dean search missing');
       const cards=page.locator('.dean-editorial-card');
       if(await cards.count()){
         assert.equal(await cards.locator('.dean-editorial-profile').count(),await cards.count(),'Missing dean profile links');
         assert.equal(await cards.locator('.dean-editorial-header h2').count(),await cards.count(),'Missing faculty identity');
       }
     }
     if(path.startsWith('/academics/'))assert.equal(await page.locator('#departments.academic-faculty-catalogue').count(),1,'Faculty catalogue missing');
     if(path==='/academic-calendar'&&await page.locator('[data-calendar-term]').count()){
       const search=page.getByRole('searchbox',{name:'Search academic events'});
       await search.waitFor();
       await search.fill('___no_academic_event___');
       await page.getByText('No matching academic events.',{exact:true}).waitFor();
       await search.fill('');
     }
     if(path.startsWith('/departments/')){
       assert.equal(await page.locator('[data-reference="cse"][data-department-layout="shared"]').count(),1,'All departments use the approved reference layout');
       assert.equal(await page.locator('[data-department-layout="shared"]').getAttribute('data-department'),path.split('/').pop(),'Department identity mismatch');
       {
         const intro=page.locator('.cse-intro');assert.equal(await intro.count(),1);
         assert.equal(await page.locator('#department-overview').count(),1);
         assert.equal(await page.locator('.cse-introduction').count(),0);
         if(await page.locator('#cse-section-menu').count()){
           const trigger=page.getByRole('button',{name:'More sections'});await trigger.waitFor();await trigger.click();
           const menu=page.getByRole('menu');await menu.waitFor();
           const targets=await menu.getByRole('menuitem').evaluateAll(items=>items.map(a=>a.getAttribute('href')).filter(h=>!h||!document.getElementById(h.slice(1))));
           assert.deepEqual(targets,[],'CSE dropdown anchors');
           await page.keyboard.press('Escape');await menu.waitFor({state:'hidden'});
         }
         if(width===390||width===1440)await intro.screenshot({path:'design-review/academics/'+path.slice(1).replaceAll('/','-')+'-introduction-'+width+'.png',animations:'disabled'});

         const broken=await page.locator('.dept-section-navigation a[href^="#"]').evaluateAll(links=>links.map(a=>a.hash).filter(hash=>!document.getElementById(hash.slice(1))));
         assert.deepEqual(broken,[],'CSE section navigation targets');
         assert.equal(await page.locator('.cse-chapters .dept-section:not(#dept-gallery-mount .dept-section)').count(),0,'Generic section reused in department');
       }
       const alumni=page.locator('#dept-alumni-mount');if(await alumni.count())await alumni.locator('.alumni-showcase').waitFor();
       const gallery=page.locator('#dept-gallery-mount');if(await gallery.count()){
         await gallery.locator('.atlas-lens').waitFor();
         assert.equal(await gallery.locator('.lens-choice').count(),await page.locator('#dept-gallery-data').evaluate(el=>JSON.parse(el.textContent).items.length));
       }
       const panels=page.locator('[data-dept-accordion]');for(let i=0;i<await panels.count();i++){
         const panel=panels.nth(i);if(await panel.locator('[data-panel-title]').count())await panel.locator('.dept-accordion-root').waitFor();
       }
       assert.equal(await page.locator('.dept-editorial .atlas-degree-tile,.dept-editorial .atlas-person-grid').count(),0,'Legacy generic tiles remain');

       const hero=page.locator('.department-cinematic-hero');
       if(await hero.count()){
         const geometry=await hero.evaluate(el=>{const r=el.getBoundingClientRect(),img=el.querySelector('img'),title=document.querySelector('.academic-title');return {left:r.left,right:r.right,width:r.width,viewport:innerWidth,height:r.height,minHeight:parseFloat(getComputedStyle(el).minHeight),fit:getComputedStyle(img).objectFit,titleAfter:title.getBoundingClientRect().top>=r.bottom-2,overlay:getComputedStyle(el,'::after').display,loaded:img.complete&&img.naturalWidth>0}});
         assert.ok(Math.abs(geometry.left)<=2&&Math.abs(geometry.right-geometry.viewport)<=2,'Department hero not full bleed: '+JSON.stringify(geometry));
         assert.ok(geometry.height>=geometry.minHeight-2&&geometry.fit==='cover'&&geometry.titleAfter&&geometry.overlay==='none','Department hero design contract: '+JSON.stringify(geometry));
         await hero.locator('img').evaluate(img=>img.decode());
         if(width===390||width===1440)await page.screenshot({path:'design-review/academics/'+path.slice(1).replaceAll('/','-')+'-hero-'+width+'.png',animations:'disabled'});
       }
     }
     assert.ok(data.size<=44.1&&data.size>=23.9,'Title size '+data.size);
     assert.ok(data.overflow<=2,'Overflow '+JSON.stringify(data.offenders));
    }catch(e){failures.push({path,width,error:String(e)})}
   }
  }
  await page.goto(base+'/academics');
  const query=page.getByRole('searchbox',{name:'Programme or subject'});
  await query.fill('no-matching-programme-xyz');
  await page.getByRole('button',{name:'Find programmes'}).click();
  await page.getByRole('heading',{name:'0 matching programmes'}).waitFor();
  assert.deepEqual(failures,[]);
 }finally{await fs.writeFile('design-review/academics/results.json',JSON.stringify({results,failures},null,2));await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
