const {chromium}=require('playwright-core');
const assert=require('node:assert/strict');
const fs=require('node:fs/promises');
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROME,args:['--no-sandbox']});
 try{
  const base=process.env.APP_URL;
  assert.ok(base==='http://127.0.0.1:8173');
  const ctx=await browser.newContext({viewport:{width:1440,height:1000},reducedMotion:'reduce'});
  await ctx.route('**/*',r=>new URL(r.request().url()).origin===base?r.continue():r.abort());
  const page=await ctx.newPage(),errors=[];
  page.on('pageerror',e=>errors.push(e.message));
  await fs.mkdir('design-review/studio',{recursive:true});
  await page.goto(base+'/design-review');
  await page.locator('.st-hero').waitFor();
  await page.evaluate(()=>document.fonts.ready);
  await page.locator('.st-hero-photo').evaluate(img=>img.decode());
  await page.screenshot({path:'design-review/studio/home-desktop.png',fullPage:true});
  assert.equal(await page.locator('main h1').count(),1);
  for(const section of ['study','identity','facts','news','leadership','research','alumni','gallery','final']){
    assert.ok(await page.locator('.st-'+section).count()===1,'Missing demo section '+section);
  }
  await page.getByRole('button',{name:'Open university menu'}).click();
  await page.getByRole('dialog').waitFor();
  await page.screenshot({path:'design-review/studio/menu.png'});
  await page.getByRole('textbox',{name:'Filter university links'}).fill('admission');
  assert.ok(await page.locator('.st-dialog-links a').count()>0);
  await page.keyboard.press('Escape');
  await page.getByRole('dialog').waitFor({state:'hidden'});
  for(const width of [390,768,1440]){
    await page.setViewportSize({width,height:844});
    await page.goto(base+'/design-review');
    await page.locator('.st-hero').waitFor();
    const sizes=await page.evaluate(()=>({scroll:document.documentElement.scrollWidth,view:document.documentElement.clientWidth}));
    assert.ok(sizes.scroll<=sizes.view+2,'Horizontal overflow at '+width+'px');
    await page.screenshot({path:'design-review/studio/home-'+width+'.png',fullPage:true});
  }
  assert.deepEqual(errors,[],'Vue runtime errors');
  console.log('Studio homepage, menu search, all demo sections and 3 responsive viewports passed.');
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
