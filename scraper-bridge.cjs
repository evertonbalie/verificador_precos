const puppeteer = require('puppeteer');

const mode = process.argv[2] || 'product';
const urls = process.argv.slice(3).filter(Boolean);

if (urls.length === 0) {
    console.error(JSON.stringify({ error: 'No URLs provided' }));
    process.exit(1);
}

(async () => {
    const browser = await puppeteer.launch({
        headless: true,
        args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage', '--single-process'],
        protocolTimeout: 60000,
    });

    try {
        if (mode === 'search') {
            const listUrl = urls[0];
            const result = await processSearch(browser, listUrl);
            console.log(JSON.stringify(result));
        } else if (mode === 'listing') {
            const result = await processListing(browser, urls[0]);
            console.log(JSON.stringify(result));
        } else if (mode === 'batch') {
            const results = await processProductsParallel(browser, urls, 3);
            console.log(JSON.stringify(results));
        } else {
            const results = await processProductsParallel(browser, [urls[0]], 1);
            console.log(JSON.stringify(results[0] || {}));
        }
    } finally {
        await browser.close();
    }
})().catch(err => {
    console.error(JSON.stringify({ error: err.message }));
    process.exit(1);
});

async function processSearch(browser, listUrl) {
    const products = [];

    const listing = await processListing(browser, listUrl);
    if (!listing.products || listing.products.length === 0) {
        return { count: 0, products: [] };
    }

    const urls = listing.products.map(p => p.url);
    const batchResults = await processProductsParallel(browser, urls, 3);

    for (const data of batchResults) {
        if (data.error) continue;
        products.push({
            sku: data.sku,
            name: data.name,
            regular_price: data.regular_price || data.sale_price || 0,
            sale_price: data.sale_price || data.regular_price || 0,
            url: data.url,
        });
    }

    return { count: products.length, products };
}

async function processListing(browser, url) {
    const page = await browser.newPage();
    await page.setUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
    await page.setExtraHTTPHeaders({ 'Accept-Language': 'pt-BR,pt;q=0.9' });

    await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 20000 });
    await new Promise(r => setTimeout(r, 2000));

    const links = await page.evaluate(() => {
        const anchors = document.querySelectorAll('a[href*="/p/"]');
        const seen = new Set();
        const results = [];
        for (const a of anchors) {
            const href = a.getAttribute('href');
            if (href) {
                const clean = href.split('?')[0];
                const match = clean.match(/\/p\/[^/]+\/([A-Z]+-\d+)/);
                if (match && !seen.has(match[1])) {
                    seen.add(match[1]);
                    results.push({
                        sku: match[1],
                        url: 'https://www.natura.com.br' + clean,
                    });
                }
            }
        }
        return results;
    });

    await page.close();
    return { status: 200, count: links.length, products: links };
}

async function processProductsParallel(browser, urls, concurrency = 3) {
    const results = [];

    for (let i = 0; i < urls.length; i += concurrency) {
        const batch = urls.slice(i, i + concurrency);
        const promises = batch.map(url => processSingleProduct(browser, url));
        const batchResults = await Promise.allSettled(promises);
        for (const r of batchResults) {
            results.push(r.status === 'fulfilled' ? r.value : { url: 'unknown', error: r.reason?.message || 'Unknown error' });
        }
    }

    return results;
}

async function processSingleProduct(browser, url) {
    const page = await browser.newPage();
    try {
        await page.setUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
        await page.setExtraHTTPHeaders({ 'Accept-Language': 'pt-BR,pt;q=0.9' });

        const resp = await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 30000 });
        const status = resp ? resp.status() : 0;
        await new Promise(r => setTimeout(r, 1500));

        const rscData = await page.evaluate(() => {
            const scripts = document.querySelectorAll('script');
            let combined = '';
            for (const s of scripts) {
                if (s.textContent && s.textContent.includes('__next_f.push')) {
                    combined += s.textContent + '\n';
                }
            }
            return combined.replace(/\\"/g, '"');
        });

        const schemaText = await page.evaluate(() => {
            const el = document.getElementById('product-schema.org');
            return el ? el.textContent : '';
        });

        const meta = await page.evaluate(() => {
            const ogTitle = document.querySelector('[property="og:title"]');
            const priceEl = document.querySelector('[property*="product:price:amount"]');
            return {
                ogTitle: ogTitle ? ogTitle.getAttribute('content') : null,
                metaPrice: priceEl ? priceEl.getAttribute('content') : null,
            };
        });

        let regularPrice = 0, salePrice = 0, name = '';

        if (schemaText) {
            try {
                const schema = JSON.parse(schemaText);
                if (schema.name) name = schema.name;
                if (schema.offers) {
                    const offer = Array.isArray(schema.offers) ? schema.offers[0] : schema.offers;
                    if (!salePrice) salePrice = parseFloat(offer.price || 0);
                }
            } catch (e) {
                const nMatch = schemaText.match(/"name"\s*:\s*"([^"]+)/);
                if (nMatch) name = nMatch[1];
                const pMatch = schemaText.match(/"price"\s*:\s*"([\d.]+)/);
                if (pMatch && !salePrice) salePrice = parseFloat(pMatch[1]);
            }
        }

        if (rscData) {
            const listMatch = rscData.match(/"list"\s*:\s*\{[^}]*"value"\s*:\s*([\d.]+)/);
            if (listMatch) regularPrice = parseFloat(listMatch[1]);

            const salesMatch = rscData.match(/"sales"\s*:\s*\{[^}]*"value"\s*:\s*([\d.]+)/);
            if (salesMatch) salePrice = parseFloat(salesMatch[1]);
        }

        if (!name && meta.ogTitle) name = meta.ogTitle;

        name = name.replace(/\\n/g, ' ').replace(/\s+/g, ' ').trim();

        const skuMatch = url.match(/\/([A-Z]+-\d+)/);

        return {
            status,
            url,
            sku: skuMatch ? skuMatch[1] : '',
            name: name || 'Sem nome',
            regular_price: regularPrice || salePrice || 0,
            sale_price: salePrice || regularPrice || 0,
        };
    } finally {
        await page.close();
    }
}
