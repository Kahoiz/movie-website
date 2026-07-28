/**
 * Screenshots a page at desktop, tablet and phone widths, for eyeballing design work.
 *
 * Runs inside the `playwright` compose service (see docker-compose.yaml), which ships the browsers
 * preinstalled — that keeps Playwright out of package.json, since this is a design tool and not
 * something the app depends on.
 *
 *   docker compose --profile tools up -d playwright
 *   docker exec movie-website-playwright node docker/playwright/screenshot.cjs /person/287
 *
 * CommonJS on purpose: the Playwright client is installed outside the project at /opt/pw and found
 * via NODE_PATH, which ES modules do not honour.
 *
 * Images land in storage/screenshots/, which is gitignored.
 */
const { chromium, devices } = require('playwright');
const { mkdir } = require('node:fs/promises');
const dns = require('node:dns').promises;

const BASE_URL = process.env.BASE_URL ?? 'http://app:8000';
const OUT_DIR = 'storage/screenshots';

// Named so a filename says what it is. Every shot is full-page; the widths are the ones where this
// layout actually reflows.
const VIEWPORTS = [
    { name: 'desktop', viewport: { width: 1440, height: 900 } },
    { name: 'tablet', viewport: { width: 834, height: 1112 } },
    { name: 'mobile', ...devices['iPhone 13'] },
];

/**
 * BASE_URL with its hostname swapped for the address it resolves to.
 *
 * Chrome rewrites http:// to https:// for single-label hostnames like the compose service name
 * "app", and does it below the layer --disable-features can reach — every request then arrives at
 * the http-only dev server as "Unsupported SSL request" and is dropped. Chrome does not upgrade
 * address literals, so navigating to the resolved IP sidesteps it. Laravel builds its asset URLs
 * from the request host, so they come back pointing at the same address and still resolve.
 */
async function resolvedOrigin() {
    const url = new URL(BASE_URL);

    if (!/^[\d.]+$|:/.test(url.hostname)) {
        const { address } = await dns.lookup(url.hostname);
        url.hostname = address;
    }

    return url.origin;
}

async function main() {
    const path = process.argv[2];

    if (!path) {
        console.error('Usage: node docker/playwright/screenshot.cjs <path> [label]');
        process.exit(1);
    }

    // A label keeps successive passes side by side instead of overwriting each other.
    const label = process.argv[3] ?? (path.replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '') || 'root');

    await mkdir(OUT_DIR, { recursive: true });

    const origin = await resolvedOrigin();
    const browser = await chromium.launch();
    const written = [];

    for (const { name, ...contextOptions } of VIEWPORTS) {
        const context = await browser.newContext(contextOptions);
        const page = await context.newPage();

        // Surface anything the page logs, so a broken script shows up here rather than silently
        // producing a screenshot that looks fine.
        page.on('console', (msg) => msg.type() === 'error' && console.error(`[${name}] console: ${msg.text()}`));
        page.on('pageerror', (err) => console.error(`[${name}] pageerror: ${err.message}`));

        const response = await page.goto(`${origin}${path}`, { waitUntil: 'networkidle' });

        if (!response?.ok()) {
            console.error(`[${name}] HTTP ${response?.status()} for ${path}`);
        }

        // Lazy-loaded posters below the fold never enter the viewport in a full-page shot, so scroll
        // to the bottom and back to let them start, then wait for the network to settle again.
        await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
        await page.waitForLoadState('networkidle');
        await page.evaluate(() => window.scrollTo(0, 0));

        const file = `${OUT_DIR}/${label}-${name}.png`;
        await page.screenshot({ path: file, fullPage: true });
        written.push(file);

        await context.close();
    }

    await browser.close();

    console.log(written.join('\n'));
}

main();
