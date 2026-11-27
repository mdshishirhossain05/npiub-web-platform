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
    const failures = [];
    for (const path of paths) {
        const response = await context.request.get(base + path);
        if (response.status() !== 200) failures.push({ path, status: response.status() });
        await response.dispose();
    }
    const screens = ['/', '/academics', '/admissions', '/tuition-fees', '/faculty', '/academic-calendar', '/notices', '/contact',
        ...['/programmes/', '/departments/', '/news/', '/research/', '/events/', '/galleries/', '/faculties/'].map(prefix => paths.find(path => path.startsWith(prefix))).filter(Boolean)];
    const results = [];
    for (const width of [390, 1440]) {
        await page.setViewportSize({ width, height: width === 390 ? 844 : 960 });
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
            await page.screenshot({ path: 'design-review/' + width + '-' + (path.split('/').filter(Boolean).join('-') || 'home') + '.png', animations: 'disabled' });
        }
    }
    await fs.writeFile('design-review/report.json', JSON.stringify({ sampleData: true, paths, results, failures }, null, 2));
    console.log('Verified sitemap paths:', paths.length, 'Captured viewports:', results.length, 'Failures:', failures.length);
    await browser.close();
    assert.deepEqual(failures, []);
}
main().catch(error => { console.error(error); process.exit(1); });
