const {chromium}=require('playwright-core');
const fs=require('node:fs/promises');
const assert=require('node:assert/strict');
const base=process.env.APP_URL,dir='design-review/atlas/full-site';
const decode=s=>s.replaceAll('&amp;','&').replaceAll('&lt;','<').replaceAll('&gt;','>').replaceAll('&quot;','"').replaceAll('&apos;',"'");
const family=path=>path==='/'?'home':path.startsWith('/academics/')?'faculty-overview':path.startsWith('/departments/')?'department':path.startsWith('/programmes/')?'programme':/^\/(faculties|officers|offices|advisers)\//.test(path)?'person-profile':/^\/(news|notices|events|research|alumni|galleries)\//.test(path)?path.split('/')[1]+'-detail':path.slice(1).replaceAll('/','-');
(async()=>{
 assert.equal(base,'http://127.0.0.1:8173');
 await fs.mkdir(dir,{recursive:true});
 const browser=await chromium.launch({executablePath:process.env.CHROME,args:['--no-sandbox']});
 const failures=[],results=[],captured=new Set();
 try{
 const ctx=await browser.newContext({viewport:{width:1440,height:900},reducedMotion:'reduce'});
 await ctx.route('**/*',r=>new URL(r.request().url()).origin===base?r.continue():r.abort());
 const sitemap=await ctx.request.get(base+'/sitemap.xml');assert.equal(sitemap.status(),200);
 const paths=[...new Set([...(await sitemap.text()).matchAll(/<loc>(.*?)<\/loc>/g)].map(m=>new URL(decode(m[1]),base).pathname).concat('/search'))];
 assert.ok(paths.length>=150,'Unexpected sitemap inventory '+paths.length);
 const fixed=new Set(['/','/academics','/admissions','/academic-calendar','/tuition-fees','/financial-aid','/admission-undergraduate','/admission-graduate','/faculty','/faculty/deans','/administration','/notices','/news','/events','/research','/alumni','/galleries','/downloads','/contact','/navigation/pages','/navigation/directory','/search','/about','/board-of-trustees','/advisory-body','/office-registrar','/online-admission']);
 const page=await ctx.newPage();let errors=[];page.on('pageerror',e=>errors.push(e.message));
 for(const path of paths){
  const row={path,status:null,failures:[]};errors=[];
  try{
    await page.setViewportSize({width:1440,height:900});
    const response=await page.goto(base+path,{waitUntil:'domcontentloaded',timeout:20000});row.status=response?.status();
    assert.equal(row.status,200,'HTTP '+row.status);
    await page.locator('.atlas .atlas-header').waitFor({timeout:8000});
    await page.locator('#main h1').waitFor({timeout:8000});
    assert.equal(await page.locator('#main h1').count(),1,'Expected one main heading');
    assert.ok(await page.locator('.atlas-footer').count(),'Missing Atlas footer');
    assert.ok(await page.locator('link[rel=stylesheet][href*="/atlas-"]').count(),'Missing Atlas stylesheet');
    assert.equal(await page.locator('link[rel=stylesheet][href*="/app-"],link[rel=stylesheet][href*="npiub-institutional"],link[rel=stylesheet][href*="/studio-"]').count(),0,'Legacy stylesheet loaded');
    const name=family(path);const key=fixed.has(path)?name:/^(faculty-overview|department|programme|person-profile|news-detail|notices-detail|events-detail|research-detail|alumni-detail|galleries-detail)$/.test(name)?name:'cms-page';
    const take=!captured.has(key);
    if(path!=='/'&&await page.locator('.atlas-cover-person .atlas-cover-photo').count())assert.ok(await page.locator('.atlas-cover-person .atlas-cover-photo img').count(),'Profile portrait missing');
    if(['/tuition-fees','/financial-aid'].includes(path)){const links=await page.locator('.atlas-fee-jump a').count();const sheets=await page.locator('.atlas-fee-sheet[id]').count();assert.equal(links,sheets,'Fee navigation parity');}
    if(path==='/academic-calendar')assert.equal(await page.locator('.atlas-calendar-events article').count(),await page.locator('.atlas-calendar-date').count(),'Calendar event parity');
    if(path.startsWith('/departments/')){
      assert.equal(await page.locator('[data-department-layout="shared"]').count(),1,'Shared department template missing');
      const facilities=page.locator('#department-facilities');
      if(await facilities.count()){
        const tabs=facilities.getByRole('tab');
        await tabs.first().waitFor({timeout:10000});
        assert.equal(await tabs.first().getAttribute('aria-selected'),'true','Facilities initial selection');
        if(await tabs.count()>1){
          await tabs.nth(1).click();
          assert.equal(await tabs.nth(1).getAttribute('aria-selected'),'true','Facility tab selection');
          assert.equal(await facilities.getByRole('tabpanel').count(),1,'One visible facility detail');
        }
      }
      const research=page.locator('#department-research .atlas-research');
      if(await research.count())assert.ok(await research.locator('.research-row').count(),'Department research must use the homepage publication rows');
      const cards=page.locator('.cse-faculty-cards .cse-person-card');
      for(const id of ['department-head','department-dean'])if(await page.locator('#'+id).count())assert.equal(await page.locator('#'+id+' .cse-leader-profile-card').count(),1,'Leadership profile card missing: '+id);
      if(await cards.count()){
        assert.equal(await cards.first().locator('.cse-card-main').evaluate(el=>getComputedStyle(el).flexDirection),'column','CSE faculty cards must share the vertical leadership card format');
        assert.equal(await page.locator('.cse-faculty-cards .cse-signature-band').count(),0,'Faculty cards must not have heavy role bands');
        assert.equal(await page.locator('.cse-faculty-cards .cse-person-department').count(),await cards.count(),'Faculty cards must display the department');
        const grid=page.locator('.cse-faculty-cards');
        for(const [width,columns] of [[1920,5],[1440,4],[1024,3],[768,2],[390,1]]){
          await page.setViewportSize({width,height:900});
          assert.equal(await grid.evaluate(el=>getComputedStyle(el).gridTemplateColumns.split(' ').length),columns,'CSE faculty columns at '+width);
        }
        await page.setViewportSize({width:1440,height:900});
        if(await page.locator('#department-head').count()){
          assert.equal(await cards.first().getAttribute('data-dept-head'),'true','Department Head must be the first faculty card');
          assert.equal(await cards.locator('[data-dept-head]').count(),0,'Head marker belongs to the card, not its descendants');
          assert.equal(await page.locator('.cse-faculty-cards [data-dept-head]').count(),1,'Duplicate Head card');
          assert.equal(await page.locator('#department-head .cse-leader-profile-link').getAttribute('href'),await cards.first().locator('.cse-card-profile-link').getAttribute('href'),'Head identity mismatch');
        }
        const portraits=cards.locator('.cse-person-photo');
        if(await portraits.count())assert.ok((await portraits.first().boundingBox()).width<=110,'CSE faculty portrait is oversized');
        if(await cards.count()>1){
          const field=page.getByRole('searchbox',{name:'Search faculty members'});
          await field.waitFor({timeout:10000});
          await field.fill('___no_matching_faculty___');
          await page.getByText('No matching faculty members.',{exact:true}).waitFor();
          assert.equal(await cards.filter({visible:true}).count(),0,'CSE search must hide nonmatching cards');
          await field.fill('');
          await cards.first().waitFor({state:'visible'});
          const filter=page.getByRole('button',{name:'Filter by designation'});
          if(await filter.count()){
            await filter.click();
            const choices=page.getByRole('menuitemradio');
            assert.ok(await choices.count()>1,'CSE designation filter options missing');
            await choices.nth(1).click();
            assert.ok(await cards.filter({visible:true}).count()>0,'CSE designation filter hides all records');
            await page.getByRole('button',{name:'Reset',exact:true}).click();
          }
        }
      }
    }
    for(const width of [1440,390]){
      await page.setViewportSize({width,height:900});
      await page.evaluate(()=>document.fonts.ready);
      const report=await page.evaluate(()=>({scroll:document.documentElement.scrollWidth,view:document.documentElement.clientWidth,missing:[...document.querySelectorAll('#main a[href^="#"]')].map(a=>a.getAttribute('href')).filter(x=>x&&x.length>1&&!document.getElementById(decodeURIComponent(x.slice(1))))}));
      if(report.scroll>report.view+2)row.failures.push('Overflow '+width+': '+(report.scroll-report.view));
      if(width===1440&&report.missing.length)row.failures.push('Missing internal anchors: '+[...new Set(report.missing)].join(', '));
      if(take)await page.screenshot({path:dir+'/'+key.replace(/[^a-z0-9-]/gi,'-')+'-'+width+'.png',fullPage:true,timeout:15000});
      if(width===390&&report.scroll>report.view+2)console.log('OVERFLOW_DETAIL',path,await page.evaluate(()=>[...document.querySelectorAll('main *')].filter(e=>e.getBoundingClientRect().right>innerWidth+2&&e.getBoundingClientRect().width>0).slice(0,12).map(e=>({tag:e.tagName,cls:String(e.className),right:e.getBoundingClientRect().right}))));
    }
    captured.add(key);
    if(errors.length)row.failures.push('JS: '+errors.join('; '));
  }catch(e){row.failures.push(String(e.message||e).slice(0,700))}
  if(row.failures.length)failures.push(row);
  results.push(row);console.log(JSON.stringify(row));
 }
 await fs.writeFile(dir+'/route-audit.json',JSON.stringify({count:paths.length,passed:results.length-failures.length,failed:failures.length,representativeFamilies:captured.size,results},null,2));
 console.log('FULL_SITE_RESULT '+JSON.stringify({count:paths.length,passed:results.length-failures.length,failed:failures.length,representativeFamilies:captured.size}));
 for(const [path,fieldPrefix,button] of [['/admissions','atlas-','Submit inquiry'],['/contact','atlas-contact-','Send message']]){
   try{await page.goto(base+path);await page.locator('#'+fieldPrefix+'name').fill('Design Review Test');await page.locator('#'+fieldPrefix+'email').fill('review@example.test');await page.locator('#'+fieldPrefix+'message').fill('Automated isolated preview test.');await page.getByRole('button',{name:new RegExp(button,'i')}).click();await page.locator('.atlas-form-status').waitFor({timeout:10000});console.log('FORM_PASS '+path)}catch(e){failures.push({path,failures:['Form: '+String(e.message).slice(0,400)]})}
 }
 try{await page.goto(base+'/search');await page.locator('#atlas-site-search').fill('CSE');await page.locator('main [role=status]').waitFor({timeout:10000});console.log('LIVE_SEARCH_PASS')}catch(e){failures.push({path:'/search',failures:['Live search: '+String(e.message).slice(0,400)]})}
 await fs.writeFile(dir+'/verification-failures.json',JSON.stringify(failures,null,2));
 assert.equal(failures.length,0,'Full site audit failures: '+failures.length);
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
