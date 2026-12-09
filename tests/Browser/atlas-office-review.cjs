const {chromium}=require('playwright-core');
const assert=require('node:assert/strict');
const fs=require('node:fs/promises');
(async()=>{
 const base=process.env.APP_URL;
 assert.equal(base,'http://127.0.0.1:8173');
 const browser=await chromium.launch({executablePath:process.env.CHROME,args:['--no-sandbox']});
 const paths=['/offices','/office-vice-chancellor','/office-pro-vc','/office-treasurer','/office-registrar','/office-controller','/office-finance-accounts','/office-admission','/iqac','/office-proctor','/library','/ict-cell'];
 const results=[],failures=[];
 await fs.mkdir('design-review/offices',{recursive:true});
 try{
  const ctx=await browser.newContext({reducedMotion:'reduce'});
  await ctx.route('**/*',r=>new URL(r.request().url()).origin===base?r.continue():r.abort());
  const page=await ctx.newPage();
  const errors=[];page.on('pageerror',e=>errors.push(e.message));
  for(const width of [320,390,768,1440]){
   await page.setViewportSize({width,height:900});
   for(const path of paths){
    try{
     const response=await page.goto(base+path);assert.ok(response?.ok(),path+' failed to load');
     await page.locator('[data-office-page]').waitFor();
     await page.evaluate(()=>document.fonts.ready);
     const data=await page.evaluate(()=>{
       const h1=document.querySelector('main h1'),header=document.querySelector('.atlas-header'),style=getComputedStyle(h1);
       const overflow=document.documentElement.scrollWidth-innerWidth;
       const offenders=overflow>2?[...document.querySelectorAll('main *')].map(el=>({tag:el.tagName,cls:String(el.className).slice(0,100),right:Math.round(el.getBoundingClientRect().right),width:Math.round(el.getBoundingClientRect().width)})).filter(x=>x.width&&x.right>innerWidth+2).slice(0,20):[];
       return {title:h1.textContent.trim(),titleCount:document.querySelectorAll('main h1').length,font:style.fontFamily,headerFont:getComputedStyle(header).fontFamily,size:parseFloat(style.fontSize),overflow,offenders,headCount:document.querySelectorAll('.office-lead').length,staffCount:document.querySelectorAll('.office-staff-person').length,breadcrumbCurrent:document.querySelectorAll('.office-topline [aria-current="page"]').length,officeCurrent:document.querySelectorAll('.office-navigation [aria-current="page"]').length};
     });
     results.push({path,width,...data});
     if(width===390||width===1440||data.overflow>2)await page.screenshot({path:'design-review/offices/'+path.slice(1)+'-'+width+'.png',fullPage:true,animations:'disabled',timeout:20000});
     assert.equal(data.titleCount,1);assert.equal(data.font,data.headerFont);assert.ok(data.font.includes('Manrope'));
     assert.ok(data.size>=(width<768?24:28)-.1&&data.size<=(width<768?32:44)+.1,'Title size '+data.size);
     assert.ok(data.overflow<=2,'Horizontal overflow '+JSON.stringify(data.offenders));
     assert.equal(data.breadcrumbCurrent,1);assert.equal(data.officeCurrent,path==='/offices'?0:1);
     assert.ok(data.headCount<=1);
     if(data.headCount){
       const placement=await page.evaluate(()=>{const lead=document.querySelector('.office-leadership-feature'),title=document.querySelector('.office-title'),dossier=document.querySelector('.office-dossier');const a=lead?.getBoundingClientRect(),b=title?.getBoundingClientRect(),c=dossier?.getBoundingClientRect();return {ordered:!!a&&!!b&&!!c&&a.top>=b.bottom-2&&a.bottom<=c.top+2,wide:!!a&&!!c&&a.width>=c.width-2,sidebar:!!document.querySelector('.office-person-rail')}});
       assert.ok(placement.ordered&&placement.wide&&!placement.sidebar,'Office head must precede content in a full-width feature');
     }
     if(width===390||width===1440){
       const trigger=page.getByRole('button',{name:'Find an office'});await trigger.waitFor();await trigger.click();
       const dialog=page.getByRole('dialog',{name:'University offices'});await dialog.waitFor();
       await dialog.getByRole('searchbox',{name:'Search offices'}).fill('Registrar');
       await dialog.getByRole('link',{name:'Office of the Registrar'}).waitFor();
       await page.keyboard.press('Escape');await dialog.waitFor({state:'hidden'});
       const tablist=page.getByRole('tablist',{name:'Office information'});
       if(await tablist.count()){
         const tabs=tablist.getByRole('tab');await tabs.nth(1).click();
         assert.equal(await tabs.nth(1).getAttribute('aria-selected'),'true');
         await tabs.nth(1).press('ArrowLeft');
         await page.waitForFunction(()=>document.querySelector('[role=tablist] [role=tab]:first-child')?.getAttribute('aria-selected')==='true');
       }
     }
    }catch(error){failures.push({path,width,error:String(error)});}
   }
  }
  assert.deepEqual(errors,[]);
  assert.deepEqual(failures,[]);
  console.log('Office review: 48 responsive scenarios passed.');
 }finally{
  await fs.writeFile('design-review/offices/results.json',JSON.stringify({results,failures},null,2));
  await browser.close();
 }
})().catch(e=>{console.error(e);process.exitCode=1});
