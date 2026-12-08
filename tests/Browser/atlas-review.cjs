const {chromium}=require('playwright-core');
const assert=require('node:assert/strict'),fs=require('node:fs/promises');
(async()=>{const base=process.env.APP_URL;assert.equal(base,'http://127.0.0.1:8173');
const browser=await chromium.launch({executablePath:process.env.CHROME,args:['--no-sandbox']});
try{const ctx=await browser.newContext({viewport:{width:1440,height:1000},reducedMotion:'reduce'});
await ctx.route('**/*',r=>new URL(r.request().url()).origin===base?r.continue():r.abort());
const page=await ctx.newPage(),errors=[];page.on('pageerror',e=>errors.push(e.message));
await fs.mkdir('design-review/atlas',{recursive:true});
await page.goto(base+'/campus-design');await page.locator('.atlas-hero').waitFor();
await page.evaluate(()=>document.fonts.ready);
await page.locator('.hero-image').evaluate(img=>img.decode());
assert.equal(await page.locator('main h1').count(),1);
assert.equal(await page.locator('.hero-panel,.hero-chapter,.hero-signature,.hero-story-rail').count(),0);
const wordmark=await page.locator('.atlas-brand-full').evaluate(el=>{const r=document.createRange();r.selectNodeContents(el.querySelector('strong'));const a=r.getBoundingClientRect();r.selectNodeContents(el.querySelector('.atlas-brand-expansion'));const b=r.getBoundingClientRect();return {left:Math.abs(a.left-b.left),width:Math.abs(a.width-b.width)}});assert.ok(wordmark.left<2&&wordmark.width<3,JSON.stringify(wordmark));
const photo=await page.locator('.hero-image').getAttribute('src');await page.getByRole('button',{name:'Next featured slide'}).click();await page.waitForFunction(old=>document.querySelectorAll('.hero-image').length===1&&document.querySelector('.hero-image').getAttribute('src')!==old,photo);await page.getByRole('button',{name:'Previous featured slide'}).click();await page.waitForFunction(old=>document.querySelectorAll('.hero-image').length===1&&document.querySelector('.hero-image').getAttribute('src')===old,photo);
const notice=page.locator('.atlas-notice-rotator');
assert.equal(await notice.locator('.notice-dots').count(),0);
assert.equal(await notice.locator('.notice-controls button').count(),2);
assert.ok(await notice.locator('.notice-story').count()>=2&&await notice.locator('.notice-story').count()<=5);
assert.equal(await notice.locator('.notice-story[aria-hidden=false]').count(),1);
assert.equal(await notice.getByRole('button',{name:/^(Play|Pause) notices$/}).count(),0);
const firstNotice=await notice.locator('.notice-story.is-current').getAttribute('href');
await notice.getByRole('button',{name:'Next notice',exact:true}).click();
assert.notEqual(await notice.locator('.notice-story.is-current').getAttribute('href'),firstNotice);
await notice.getByRole('button',{name:'Previous notice',exact:true}).click();
assert.equal(await notice.locator('.notice-story.is-current').getAttribute('href'),firstNotice);

assert.equal(await notice.locator('.notice-all-link').getAttribute('href'),'/notices');
await notice.screenshot({path:'design-review/atlas/notice-desktop.png'});
const autoCtx=await browser.newContext({viewport:{width:390,height:844},reducedMotion:'no-preference'});
await autoCtx.route('**/*',r=>new URL(r.request().url()).origin===base?r.continue():r.abort());
const autoPage=await autoCtx.newPage();await autoPage.goto(base+'/campus-design');
const active=autoPage.locator('.notice-story.is-current');
await active.waitFor({state:'attached'});
const before=await active.getAttribute('href');
await autoPage.waitForFunction(old=>document.querySelector('.notice-story.is-current')?.getAttribute('href')!==old,before,{timeout:7500});
await autoPage.getByRole('button',{name:'Next notice',exact:true}).click();
await autoPage.mouse.move(0,0);await autoPage.locator('.notice-controls button').last().evaluate(el=>el.blur());
const paused=await active.getAttribute('href');
await autoPage.waitForTimeout(5200);assert.equal(await active.getAttribute('href'),paused);
await autoCtx.close();
await page.evaluate(()=>window.scrollTo(0,0));
const css=await page.locator('link[rel=stylesheet]').evaluateAll(es=>es.map(e=>e.href));
assert.ok(css.some(x=>x.includes('/atlas-')));assert.ok(!css.some(x=>/\/app-|\/studio-|npiub-institutional/.test(x)));
for(const section of ['intro','academics','identity','facts','updates','leaders','research','alumni','gallery','end'])assert.equal(await page.locator('.atlas-'+section).count(),1,'Missing '+section);
const gateway=page.locator('.atlas-gateway');
assert.equal(await gateway.getByRole('heading',{name:'Explore NPIUB.',exact:true}).count(),1);
assert.deepEqual(await gateway.locator('.gateway-item').evaluateAll(es=>es.map(e=>e.getAttribute('href'))),['/admissions','/tuition-fees','/academic-calendar','/downloads']);
assert.equal(await page.locator('.atlas-intro .path-card,.atlas-intro .intro-text,.atlas-intro .path-mark').count(),0);
assert.equal(await page.locator('.atlas-identity').count(),1);
await gateway.screenshot({path:'design-review/atlas/gateway-desktop.png'});
assert.equal(await page.locator('.identity-copy .identity-lead').count(),1);
assert.equal(await page.locator('.atlas-footer-final .footer-back-top').count(),1);
assert.equal(await page.locator('.atlas-footer-final .footer-wayfinding-new a[href="/navigation/directory"]').count(),1);
assert.equal(await page.locator('.atlas-end .end-mark').count(),0);
for(const name of ['academics','identity','facts','updates','leaders','research','alumni','gallery','end','footer-final']){
  await page.locator('.atlas-'+name).screenshot({path:'design-review/atlas/phase02-'+name+'.png'});
}
assert.ok(await page.locator('.atlas-identity').evaluate(el=>!!(el.compareDocumentPosition(document.querySelector('.atlas-leaders')) & Node.DOCUMENT_POSITION_FOLLOWING)));
assert.ok(await page.locator('.atlas-leaders').evaluate(el=>!!(el.compareDocumentPosition(document.querySelector('.atlas-academics')) & Node.DOCUMENT_POSITION_FOLLOWING)));
const alumni=page.locator('.alumni-showcase');
const featured=alumni.locator('.alumni-feature-copy h3');
const nameBefore=await featured.innerText();
if(await alumni.getByRole('button',{name:'Next alumnus',exact:true}).count()){
 await alumni.getByRole('button',{name:'Next alumnus',exact:true}).click();
 assert.notEqual(await featured.innerText(),nameBefore);
 await alumni.getByRole('button',{name:'Previous alumnus',exact:true}).click();
 assert.equal(await featured.innerText(),nameBefore);
}
const film=page.locator('.campus-filmstrip');
if(await film.getByRole('button',{name:'Next campus photograph',exact:true}).count()){
 await film.getByRole('button',{name:'Next campus photograph',exact:true}).click();
 await page.waitForFunction(()=>document.querySelector('.filmstrip-frame.is-current')===document.querySelectorAll('.filmstrip-frame')[1]);
}
assert.ok(await page.locator('.atlas-stat-number').count()>0);
for(const stat of await page.locator('.atlas-stat-number').all())assert.equal(await stat.locator('span[aria-hidden=true]').innerText(),await stat.getAttribute('data-final-value'));
await page.locator('.atlas-footer-final .footer-back-top').click();
await page.waitForFunction(()=>window.scrollY<5);

await page.screenshot({path:'design-review/atlas/home-desktop.png',fullPage:true});
assert.ok((await page.locator('.atlas-brand-full strong').innerText()).includes('(NPIUB)'));
const utility=await page.locator('.atlas-utility-strip nav a').allTextContents();
assert.equal(utility.indexOf('Convocation')+1,utility.indexOf('Academic Calendar'));
assert.equal(await page.locator('.atlas-main-nav-refined .atlas-iems-button').count(),1);
await page.locator('.atlas-nav-track button').first().click();await page.locator('.atlas-mega-panel').waitFor();assert.ok(await page.locator('.atlas-mega-links a').count()>0);
await page.screenshot({path:'design-review/atlas/mega-menu.png'});await page.keyboard.press('Escape');await page.locator('.atlas-mega-panel').waitFor({state:'hidden'});
await page.evaluate(()=>window.scrollTo(0,900));await page.locator('.atlas-sticky-nav.is-stuck .atlas-compact-home').waitFor();assert.ok(Math.abs((await page.locator('.atlas-sticky-nav').boundingBox()).y)<2);
await page.screenshot({path:'design-review/atlas/sticky-navigation.png'});await page.evaluate(()=>window.scrollTo(0,0));
await page.getByRole('button',{name:'Open university menu'}).click();await page.getByRole('dialog').waitFor();
await page.getByRole('textbox',{name:'Find university pages'}).fill('admission');
assert.ok(await page.locator('.dialog-results a').count()>0);
await page.screenshot({path:'design-review/atlas/search.png'});await page.keyboard.press('Escape');
await page.getByRole('dialog').waitFor({state:'hidden'});
await page.getByRole('button',{name:/^notices$/i}).click();assert.equal((await page.locator('.update-tabs button[aria-pressed=true]').innerText()).trim().toLowerCase(),'notices');
await page.locator('#atlas-degree-query').fill('CSE');
await page.locator('#atlas-degree-level').click();
await page.getByRole('option',{name:'Undergraduate',exact:true}).click();
await page.getByRole('button',{name:'Find programmes',exact:true}).click();
await page.waitForURL(url=>url.pathname==='/academics'&&url.searchParams.get('q')==='CSE'&&url.searchParams.get('level')==='undergraduate');
for(const width of [320,390,768,1024,1440]){await page.setViewportSize({width,height:844});await page.goto(base+'/campus-design');await page.locator('.atlas-hero').waitFor();const overflow=await page.evaluate(()=>document.documentElement.scrollWidth-document.documentElement.clientWidth);assert.ok(overflow<=2,'Overflow '+width+': '+overflow);const noticeLayout=await page.locator('.atlas-notice-rotator').evaluate(el=>{const label=el.querySelector('.notice-label').getBoundingClientRect(),controls=el.querySelector('.notice-controls').getBoundingClientRect(),story=el.querySelector('.notice-story-stack').getBoundingClientRect(),button=el.querySelector('.notice-controls button').getBoundingClientRect();return {below:controls.top>=label.bottom-1,space:story.left-controls.right,touch:button.width,right:story.right}});assert.ok(noticeLayout.below&&noticeLayout.space>=0&&noticeLayout.touch>=44&&noticeLayout.right<=width,'Notice controls layout '+JSON.stringify(noticeLayout));await page.locator('.atlas-notice-rotator').screenshot({path:'design-review/atlas/notice-'+width+'.png'});const gatewayLayout=await page.locator('.atlas-gateway').evaluate(el=>{const links=el.querySelector('.gateway-links'),items=[...links.querySelectorAll('.gateway-item')],rects=items.map(a=>a.getBoundingClientRect());return {columns:getComputedStyle(links).gridTemplateColumns.split(' ').length,within:rects.every(r=>r.left>=0&&r.right<=innerWidth+1),height:el.getBoundingClientRect().height,rows:[...new Set(rects.map(r=>Math.round(r.top)))].length}});assert.ok(gatewayLayout.columns===2&&gatewayLayout.rows===2&&gatewayLayout.within,'Gateway layout '+JSON.stringify(gatewayLayout));await page.locator('.atlas-gateway').screenshot({path:'design-review/atlas/gateway-'+width+'.png'});await page.screenshot({path:'design-review/atlas/home-'+width+'.png',fullPage:true});if(width<=1100){assert.equal(await page.locator('.atlas-sticky-nav').isVisible(),false);assert.equal(await page.locator('.atlas-header-refined .atlas-actions>.apply-button').isVisible(),false);await page.getByRole('button',{name:'Open university menu'}).click();await page.locator('.atlas-mobile-dialog').waitFor();assert.equal(await page.locator('.atlas-mobile-cta a').count(),2);assert.ok(await page.locator('.atlas-mobile-group').count()>=7);await page.locator('.atlas-mobile-group>button').first().click();assert.ok(await page.locator('.atlas-mobile-sublinks a').count()>1);await page.locator('.atlas-mobile-group>button').filter({hasText:/^Academic$/}).click();assert.ok(await page.locator('.atlas-mobile-sublinks .atlas-menu-heading').count()>=3);assert.ok(await page.locator('.atlas-mobile-sublinks .atlas-department-link').count()>=5);const search=await page.locator('.atlas-search-form .dialog-search').boundingBox();assert.ok(search.height<65,'Search field height '+search.height);assert.equal(await page.locator('.atlas-mobile-dialog .atlas-advanced-search').isVisible(),false);assert.ok(await page.locator('.atlas-mobile-dialog .atlas-search-submit').isVisible());const gap=await page.locator('.atlas-mobile-dialog .atlas-mobile-cta').evaluate(el=>el.getBoundingClientRect().top-document.querySelector('.atlas-mobile-dialog .dialog-search').getBoundingClientRect().bottom);assert.ok(gap>=10&&gap<=20,'Mobile search gap '+gap);await page.screenshot({path:'design-review/atlas/mobile-menu-'+width+'.png'});await page.keyboard.press('Escape');await page.getByRole('dialog').waitFor({state:'hidden'});}}
for(const path of ['/academics','/admissions']){for(const width of [390,1440]){await page.setViewportSize({width,height:900});await page.goto(base+path);await page.locator('.atlas-interior .atlas-header').waitFor();assert.equal(await page.locator('main h1').count(),1);assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+2),'Interior overflow '+path);await page.screenshot({path:'design-review/atlas/'+path.slice(1)+'-'+width+'.png',fullPage:true});}}
await page.goto(base+'/academics');const degree=await page.locator('a.atlas-degree-row').first().getAttribute('href');await page.goto(new URL(degree,base).href);await page.locator('.degree-cover-new').waitFor();await page.screenshot({path:'design-review/atlas/programme.png',fullPage:true});
assert.deepEqual(errors,[]);console.log('Independent design assets, home sections, full-page search and viewport checks passed');
}finally{await browser.close()}})().catch(e=>{console.error(e);process.exitCode=1});
