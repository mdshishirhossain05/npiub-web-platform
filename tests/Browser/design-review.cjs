const { chromium } = require('playwright-core');
const fs = require('node:fs/promises');
const assert = require('node:assert/strict');
const base = process.env.APP_URL;

async function main() {
    await fs.mkdir('design-review', { recursive: true });
    const browser = await chromium.launch({ executablePath: process.env.CHROME, args: ['--no-sandbox'] });
    const context = await browser.newContext({ reducedMotion: 'reduce' });
    const page = await context.newPage();
    await context.route('**/*', route => new URL(route.request().url()).origin === base ? route.continue() : route.abort());
    const sitemap = await context.request.get(base + '/sitemap.xml');
    assert.equal(sitemap.status(), 200);
    const xml = await sitemap.text();
    const paths = [...new Set(Array.from(xml.matchAll(/<loc>([^<]+)<\/loc>/g), match => new URL(match[1]).pathname))];
    assert.ok(paths.length > 10, 'Expected populated sitemap');
    for (const slug of ['cse', 'eee', 'food-engineering', 'business-administration', 'english']) {
        assert.ok(paths.includes('/departments/' + slug), 'Missing department: ' + slug);
    }
    assert.ok(paths.filter(path => path.startsWith('/programmes/')).length >= 6, 'Missing degree pages');
    const failures = [];
    for (const path of paths) {
        const response = await context.request.get(base + path);
        if (response.status() !== 200) failures.push({ path, status: response.status() });
        await response.dispose();
    }
    const indexPages = ['/', '/academics', '/admissions', '/admission-undergraduate', '/admission-graduate',
        '/financial-aid', '/tuition-fees', '/faculty', '/faculty/deans', '/administration', '/academic-calendar',
        '/notices', '/news', '/events', '/research', '/alumni', '/galleries', '/downloads', '/search', '/contact'];
    await page.goto(base + '/');
    const navigation = await page.locator('.mast-nav > li').evaluateAll(groups => groups.map(group => {
        const describe = link => ({ label: link.textContent.trim(), url: link.href });
        return {
            ...describe(group.querySelector('a')),
            items: [...group.querySelectorAll('.mast-drop a')].map(describe)
        };
    }));
    const mobileNavigation = await page.locator('.mnav-group').evaluateAll(groups => groups.map(group => ({
        label: group.querySelector('.mnav-link').textContent.trim(),
        url: group.querySelector('.mnav-link').href,
        items: [...group.querySelectorAll('.mnav-sub a')].map(link => ({ label: link.textContent.trim(), url: link.href }))
    })));
    assert.deepEqual(mobileNavigation, navigation, 'Desktop and mobile destinations must match');
    const utilities = await page.locator('.u-links a, footer a').evaluateAll(links =>
        links.map(link => ({ label: link.textContent.trim(), url: link.href })));
    const legacy = {
        '/undergraduate-program': '/admission-undergraduate',
        '/graduate-program': '/admission-graduate',
        '/departments/bba': '/programmes/bachelor-of-business-administration-bba',
        '/departments/mba': '/programmes/master-of-business-administration-mba',
        '/offices/controller_of_examinations': '/office-controller',
        '/offices/director_of_accounts': '/office-finance-accounts'
    };
    for (const [source, target] of Object.entries(legacy)) {
        const response = await context.request.get(base + source, { maxRedirects: 0 });
        assert.equal(response.status(), 301, source);
        assert.equal(new URL(response.headers().location, base).pathname, target, source);
        await response.dispose();
    }
    const links = [...navigation.flatMap(group => [group, ...group.items]), ...utilities];
    const menuPaths = links.map(link => new URL(link.url)).filter(url => url.origin === base).map(url => url.pathname);
    const screens = [...new Set([...indexPages, '/navigation/directory', ...paths, ...menuPaths])];
    const results = [];
    const menuProofs = [];
    for (const width of [390, 1440]) {
        await page.setViewportSize({ width, height: width === 390 ? 844 : 960 });
        if (width === 1440) {
            await page.goto(base + '/');
            const toggle = page.locator('.nav-disclose').first();
            if (await toggle.count()) {
                await toggle.focus();
                await page.keyboard.press('Enter');
                assert.equal(await toggle.getAttribute('aria-expanded'), 'true');
                await page.keyboard.press('Escape');
                assert.equal(await toggle.getAttribute('aria-expanded'), 'false');
            }
        }
        await page.goto(base + '/');
        if (width === 390) await page.locator('.burger').click();
        const switches = page.locator(width === 390 ? '.mnav-caret' : '.nav-disclose');
        for (let i = 0; i < await switches.count(); i++) {
            const toggle = switches.nth(i);
            await toggle.focus();
            await page.keyboard.press('Enter');
            await page.waitForFunction(el => el.getAttribute('aria-expanded') === 'true', await toggle.elementHandle());
            const file = width + '-menu-' + (i + 1) + '.png';
            await page.screenshot({ path: 'design-review/' + file, animations: 'disabled' });
            menuProofs.push({ width, file, label: await toggle.getAttribute('aria-label') });
            await page.keyboard.press('Enter');
        }
        for (const path of screens) {
            const response = await page.goto(base + path, { waitUntil: 'load' });
            const metrics = await page.evaluate(() => ({
                title: document.title,
                h1: document.querySelector('h1')?.innerText,
                scrollWidth: document.documentElement.scrollWidth,
                viewport: document.documentElement.clientWidth
            }));
            results.push({ path, width, ...metrics });
            if (!metrics.h1 || metrics.scrollWidth > metrics.viewport + 2 || response.status() !== 200) failures.push(results.at(-1));
            const file = width + '-' + (path.split('/').filter(Boolean).join('-') || 'home') + '.png';
            results.at(-1).file = file;
            await page.screenshot({ path: 'design-review/' + file, animations: 'disabled' });
        }
    }
    const sections = [390, 1440].map(width => {
        const cards = results.concat(menuProofs.map(item => ({ ...item, path: item.label }))).filter(item => item.width === width).map(item =>
            '<figure><a href="' + item.file + '"><img loading="lazy" src="' + item.file + '" alt="' + item.path + '"></a><figcaption>' + item.path + '</figcaption></figure>'
        ).join('');
        return '<section id="w' + width + '"><h2>' + width + 'px</h2><div>' + cards + '</div></section>';
    }).join('');
    await fs.writeFile('design-review/index.html', '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>NPIUB design review</title><style>*{box-sizing:border-box}body{margin:0 auto;padding:2rem;max-width:90rem;font:1rem/1.5 system-ui;color:#173328;background:#f6f5ef}h1,h2{font-family:Georgia,serif}a{color:inherit}section div{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,18rem),1fr));gap:1rem}figure{background:white;padding:.75rem;margin:0}img{width:100%;height:18rem;object-fit:contain;object-position:top;background:#eeede8}figcaption{overflow-wrap:anywhere}</style><h1>NPI University of Bangladesh</h1><p>Page designs with sample content. Select a screenshot to inspect it at its original size.</p><nav><a href="#w390">Mobile</a> · <a href="#w1440">Desktop</a></nav>' + sections + '</html>');
    await fs.writeFile('design-review/report.json', JSON.stringify({ sampleData: true, paths, navigation, utilities, screens, results, menuProofs, failures }, null, 2));
    console.log('Verified sitemap paths:', paths.length, 'Captured viewports:', results.length, 'Failures:', failures.length);
    await browser.close();
    assert.deepEqual(failures, []);
}
main().catch(error => { console.error(error); process.exit(1); });
