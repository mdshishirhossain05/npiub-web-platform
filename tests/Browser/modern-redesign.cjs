const { chromium } = require('playwright-core');
const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const base = process.env.APP_URL;
(async () => {
    assert.ok(base && /^http:\/\/127\.0\.0\.1:/.test(base), 'Run against disposable local review only');
    const browser = await chromium.launch({executablePath:process.env.CHROME,args:['--no-sandbox']});
    try {
        const context = await browser.newContext({viewport:{width:1440,height:960}, reducedMotion:'reduce'});
        await context.route('**/*', r => new URL(r.request().url()).origin === base ? r.continue() : r.abort());
        const page = await context.newPage();
        await fs.mkdir('design-review/modern',{recursive:true});
        await page.goto(base + '/');
        await page.locator('[data-npiub-explorer][data-mounted=true]').waitFor();
        await page.getByRole('button',{name:'Explore NPIUB'}).click();
        const dialog=page.getByRole('dialog',{name:'Explore the university.'});
        await dialog.waitFor();
        assert.ok(await dialog.locator('a').count()>5);
        await dialog.getByRole('searchbox').fill('admission');
        assert.ok(await dialog.locator('a').count()>1);
        await page.screenshot({path:'design-review/modern/navigation.png'});
        await page.keyboard.press('Escape');
        await dialog.waitFor({state:'hidden'});
        const hero=await page.locator('.npiub-flagship .fh').boundingBox();
        const mast=await page.locator('[data-mast]').boundingBox();
        assert.ok(hero && mast && hero.height+mast.height >= 940,'Hero must fill the initial viewport');
        await page.screenshot({path:'design-review/modern/home-desktop.png',fullPage:true});
        await page.goto(base+'/academics');
        await page.locator('[data-npiub-finder][data-mounted=true]').waitFor();
        await page.locator('#np-degree-term').fill('CSE');
        await page.locator('#np-degree-level').click();
        await page.getByRole('option',{name:'Undergraduate',exact:true}).click();
        await page.getByRole('button',{name:'Find programmes',exact:true}).click();
        await page.waitForURL(url=>url.searchParams.get('q')==='CSE'&&url.searchParams.get('level')==='undergraduate');
        await page.screenshot({path:'design-review/modern/programme-finder.png',fullPage:true});
        await page.goto(base+'/admissions');
        assert.ok(await page.locator('.np-page-index a[href="#inquiry"]').count()===1);
        for(const href of await page.locator('.np-page-index a').evaluateAll(links=>links.map(a=>a.getAttribute('href')))){
            assert.equal(await page.locator(href).count(),1,'Section target must exist: '+href);
        }
        await page.screenshot({path:'design-review/modern/admissions-desktop.png',fullPage:true});
        await page.setViewportSize({width:390,height:844});
        for (const path of ['/','/academics','/admissions']){
            await page.goto(base+path);
            const widths=await page.evaluate(()=>({scroll:document.documentElement.scrollWidth,viewport:document.documentElement.clientWidth}));
            assert.ok(widths.scroll<=widths.viewport+2,'Horizontal overflow: '+path);
            await page.screenshot({path:'design-review/modern/'+(path.slice(1)||'home')+'-mobile.png',fullPage:true});
        }
        const nojs=await browser.newContext({javaScriptEnabled:false});
        const fallback=await nojs.newPage();
        await fallback.goto(base+'/academics');
        assert.ok(await fallback.locator('[data-npiub-finder-fallback]').isVisible(),'No-JS search fallback must remain usable');
        await fallback.locator('#degree-term').fill('CSE');
        await fallback.locator('#degree-level').selectOption('undergraduate');
        await fallback.locator('[data-npiub-finder-fallback] button[type=submit]').click();
        await fallback.waitForURL(url=>url.searchParams.get('q')==='CSE');
        console.log('Modern UI interactions and no-JS fallback passed.');
    } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
