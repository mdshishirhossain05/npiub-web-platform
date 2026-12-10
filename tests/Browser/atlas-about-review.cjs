const {chromium}=require('playwright-core');
const assert=require('node:assert/strict');
const fs=require('node:fs/promises');

(async()=>{
 const base=process.env.APP_URL;
 assert.equal(base,'http://127.0.0.1:8173');
 const browser=await chromium.launch({executablePath:process.env.CHROME,args:['--no-sandbox']});
 const paths=['/about','/vision-mission','/chairmans-message','/vice-chancellors-message','/board-of-trustees','/advisory-body','/syndicate','/academic-council','/committees','/convocation'];
 const report=[];
 await fs.mkdir('design-review/about',{recursive:true});
 try{
  const ctx=await browser.newContext({reducedMotion:'reduce'});
  await ctx.route('**/*',r=>new URL(r.request().url()).origin===base?r.continue():r.abort());
  const page=await ctx.newPage();
  const errors=[];page.on('pageerror',e=>errors.push(e.message));
  for(const width of [320,390,768,1440]){
   await page.setViewportSize({width,height:900});
   let standard;
   for(const path of paths){
    const response=await page.goto(base+path);
    assert.ok(response?.ok(),path+' failed to load');
    await page.locator('.institution-review').waitFor();
    await page.evaluate(()=>document.fonts.ready);
    const data=await page.evaluate(()=>{
      const h1=document.querySelector('main h1'),header=document.querySelector('.atlas-header'),style=getComputedStyle(h1);
      const nav=document.querySelector('.institution-path nav');
      const related=[...document.querySelectorAll('.institution-related a')].map(a=>a.href);
      return {title:h1.textContent.trim(),titleCount:document.querySelectorAll('main h1').length,font:style.fontFamily,headerFont:getComputedStyle(header).fontFamily,size:parseFloat(style.fontSize),weight:style.fontWeight,overflow:document.documentElement.scrollWidth-innerWidth,breadcrumbs:nav?.querySelectorAll('[aria-current="page"]').length,relatedCount:related.length,uniqueRelated:new Set(related).size,hasSelfLink:related.includes(location.href)};
    });
    report.push({path,width,...data});
    assert.equal(data.titleCount,1,path);
    assert.equal(data.font,data.headerFont,path+' font');
    assert.ok(data.font.includes('Manrope'),path+' font');
    assert.ok(data.size>=(width<768?24:28)-.1&&data.size<=(width<768?32:44)+.1,path+' title '+data.size);
    const signature=[data.font,data.size,data.weight];
    if(standard)assert.deepEqual(signature,standard,path+' title consistency');else standard=signature;
    if(data.overflow>2){
      const offenders=await page.evaluate(()=>[...document.querySelectorAll('main *')].filter(el=>{const r=el.getBoundingClientRect();return r.width>0&&r.right>innerWidth+2}).slice(0,12).map(el=>({tag:el.tagName,classes:String(el.className),right:Math.round(el.getBoundingClientRect().right)})));
      console.error('Overflow details',width,path,JSON.stringify(offenders));
    }
    assert.ok(data.overflow<=2,path+' overflow '+data.overflow);
    assert.equal(data.breadcrumbs,1,path+' breadcrumb');
    assert.equal(data.relatedCount,data.uniqueRelated,path+' repeated links');
    assert.equal(data.hasSelfLink,false,path+' self link');
    if(await page.locator('[data-member-search]').count()){
      const input=page.getByRole('searchbox',{name:'Search members'});
      await input.waitFor();
      await input.fill('no-such-test-member-123');
      await page.getByText('No matching members. Try another name or role.').waitFor();
      assert.equal(await page.locator('[data-member-search]:visible').count(),0);
      await input.fill('');
      await page.waitForFunction(()=>[...document.querySelectorAll('[data-member-search]')].every(el=>!el.hidden));
    }
    if(width===390||width===1440){
      await page.screenshot({path:'design-review/about/'+path.slice(1)+'-'+width+'.png',fullPage:true,animations:'disabled',timeout:20000});
    }
   }
  }
  assert.deepEqual(errors,[]);
  console.log('About: 40 responsive consistency scenarios passed.');
 }finally{
  await fs.writeFile('design-review/about/results.json',JSON.stringify(report,null,2));
  await browser.close();
 }
})().catch(e=>{console.error(e);process.exitCode=1});
