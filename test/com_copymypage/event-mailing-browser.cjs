'use strict';

// #207. Read only the two synthetic previews. Edge uses a disposable, offline TEST profile.
const { spawn } = require('node:child_process');
const { once } = require('node:events');
const { setTimeout: delay } = require('node:timers/promises');
const { pathToFileURL } = require('node:url');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = fs.realpathSync(process.argv[2]);
const tmp = fs.realpathSync(process.env.TEMP);
assert.equal(tmp.toLowerCase(), 'c:\\wamp\\copymypage-test-runtime\\cli\\tmp');
const profile = fs.mkdtempSync(path.join(tmp, 'cmp207-edge-'));
const edge = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const browser = spawn(edge, [
    '--headless=new', '--no-first-run', '--no-default-browser-check', '--disable-background-networking',
    '--disable-sync', '--disable-extensions', '--disable-component-update', '--disable-domain-reliability',
    '--disable-features=MediaRouter,OptimizationHints,EdgeCollections,EdgeShoppingAssistant',
    '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE localhost', '--proxy-server=http://127.0.0.1:1',
    '--remote-debugging-address=127.0.0.1', '--remote-debugging-port=0', '--user-data-dir=' + profile,
    'about:blank',
], { windowsHide: true, stdio: 'ignore' });

async function run() {
    const portFile = path.join(profile, 'DevToolsActivePort');
    for (let i = 0; i < 100 && !fs.existsSync(portFile); i++) {
        await delay(100);
    }
    const port = fs.readFileSync(portFile, 'utf8').split('\n')[0];
    assert.match(port, /^\d+$/);
    const origin = 'http://127.0.0.1:' + port;
    const pages = await (await fetch(origin + '/json/list')).json();
    const page = pages.find(p => p.type === 'page');
    const ws = new WebSocket(page.webSocketDebuggerUrl);
    await once(ws, 'open');
    let counter = 0;
    const pending = new Map();
    ws.onmessage = event => {
        const message = JSON.parse(event.data);
        if (pending.has(message.id)) {
            const { resolve, reject } = pending.get(message.id);
            pending.delete(message.id);
            if (message.error) reject(new Error(message.error.message));
            else resolve(message.result);
        }
    };
    const call = (method, params = {}) => new Promise((resolve, reject) => {
        pending.set(++counter, { resolve, reject });
        ws.send(JSON.stringify({ id: counter, method, params }));
    });
    const evaluate = async expression => {
        const result = await call('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
        assert.ok(!result.exceptionDetails, 'Browser evaluation failed');
        return result.result.value;
    };
    try {
        await call('Page.enable');
        await call('Network.enable');
        await call('Network.setBlockedURLs', { urls: ['http://*', 'https://*'] });
        await call('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'no-preference' }] });
        const variants = ['guest', 'account'];
        if (process.argv.includes('--editor')) variants.push('test');
        for (const variant of variants) {
            const file = variant === 'test' ? path.join(tmp, 'cmp207-cards.html') : path.join(root, 'FCV-2027-' + variant + '.html');
            const url = pathToFileURL(file).href;
            await call('Page.navigate', { url });
            for (let i = 0; i < 100; i++) {
                if (await evaluate('location.href === ' + JSON.stringify(url) + ' && document.readyState === "complete"')) break;
                await delay(50);
            }
            const images = await evaluate('Array.from(document.images).every(i => i.complete && i.naturalWidth > 0)');
            await evaluate('Array.from(document.images).forEach(i => i.dataset.original = i.src)');
            assert.ok(images, 'Missing image');
            for (const width of [1024, 390, 320]) {
                await call('Emulation.setDeviceMetricsOverride', {
                    width, height: 900, deviceScaleFactor: 1, mobile: width < 600,
                });
                for (const hidden of [false, true]) {
                    const state = await evaluate('(() => {' +
                        'document.querySelectorAll("img").forEach(i => {if (' + JSON.stringify(hidden) +
                        ') i.removeAttribute("src"); else i.src = i.dataset.original;});' +
                        'const cards = [...document.querySelectorAll(".event-card")];' +
                        'const main = document.querySelector("body > table table");' +
                        'return {width: document.documentElement.scrollWidth, mail: main.getBoundingClientRect().width,' +
                        'cards:cards.length, tip:!!document.querySelector(".dashboard"), text:document.body.innerText,' +
                        'visible: [...document.querySelectorAll("h1,h2,h3,.event-time,.event-copy p")].every(e=>e.getBoundingClientRect().height>0)};})()');
                    assert.ok(state.width <= width && state.mail <= 620, 'Overflow ' + variant + ' ' + width);
                    assert.equal(state.tip, variant === 'account');
                    assert.equal(state.cards, 2);
                    assert.ok(state.visible);
                    const requiredText = variant === 'test'
                        ? ['Hallo Test,', '2027', 'Aktueller Titel', '23. Januar 2027', '20:45 Uhr',
                            'Gleicher Titel', '31. Januar 2027', '14:00 Uhr', 'Helau!']
                        : ['Hallo Anna,', '2027', 'Eröffnungssitzung', '23. Januar 2027', '19:30 Uhr',
                            'Karneval Alt & Jung', '31. Januar 2027', '14:00 Uhr', 'Helau!'];
                    for (const text of requiredText) assert.ok(state.text.includes(text));
                    if (variant === 'test') {
                        assert.ok(await evaluate('[...document.querySelectorAll(".event-photo img")].every(i => i.width * 2 === i.height * 3)'));
                    }
                    console.log('PASS', variant, width, hidden ? 'images hidden' : 'images visible', state.mail);
                }
            }
            await call('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
            assert.ok(await evaluate('[...document.querySelectorAll(".firework")].every(i => getComputedStyle(i).display==="none")'));
            await call('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'no-preference' }] });
        }
        if (process.argv.includes('--editor')) {
            const media = 'C:/wamp/www/joomla6_test/media';
            const assets = ['system', 'plg_editors_codemirror'].flatMap(name =>
                JSON.parse(fs.readFileSync(path.join(media, name, 'joomla.asset.json'), 'utf8')).assets);
            const files = new Map();
            const imports = {};
            for (const asset of assets) {
                if (asset.type !== 'script' || !asset.uri?.endsWith('.js')) continue;
                const file = asset.uri.startsWith('media/') ? asset.uri.slice(6) : asset.uri.replace('/', '/js/');
                const route = '/' + file;
                files.set(route, path.join(media, file));
                imports[asset.name] = route;
            }
            const markup = fs.readFileSync(path.join(tmp, 'cmp207-editors.html'), 'utf8');
            const html = '<!doctype html><meta charset="utf-8"><script type="importmap">' +
                JSON.stringify({ imports }) + '</script><script src="' + imports.core + '"></script>' +
                '<form>' + markup + '</form><script type="module" src="' + imports['webcomponent.editor-codemirror'] + '"></script>';
            await call('Network.setBlockedURLs', { urls: [] });
            const receive = ws.onmessage;
            ws.onmessage = event => {
                const message = JSON.parse(event.data);
                if (message.method !== 'Fetch.requestPaused') return receive(event);
                const { requestId, request } = message.params;
                const url = new URL(request.url);
                const file = files.get(url.pathname);
                if (url.origin !== 'http://joomla6-test.localhost' || (!file && url.pathname !== '/fixture')) {
                    return call('Fetch.failRequest', { requestId, errorReason: 'BlockedByClient' });
                }
                const body = file ? fs.readFileSync(file) : Buffer.from(html);
                return call('Fetch.fulfillRequest', { requestId, responseCode: 200,
                    responseHeaders: [{ name: 'Content-Type', value: file ? 'text/javascript' : 'text/html; charset=utf-8' }],
                    body: body.toString('base64') });
            };
            await call('Fetch.enable', { patterns: [{ urlPattern: '*' }] });
            await call('Page.navigate', { url: 'http://joomla6-test.localhost/fixture' });
            for (let i = 0; i < 100; ++i) {
                if (await evaluate('document.querySelectorAll(".cm-editor").length === 3')) break;
                await delay(50);
            }
            assert.equal(await evaluate('document.querySelectorAll(".cm-editor").length'), 3, 'CodeMirror initialisation');
            const edited = await evaluate('(() => {' +
                'const form=document.querySelector("form"); const fields=[...form.querySelectorAll("joomla-editor-codemirror")];' +
                'for(const field of fields){const editor=field.jEditor; editor.setValue(editor.getValue().replace("Helau!", "Helau! 🎉")+"\\n<!-- Test -->");}' +
                'form.dispatchEvent(new Event("submit",{cancelable:true}));' +
                'return Object.fromEntries([...new FormData(form)].map(([key,value])=>[key.split("[")[2].slice(0,-1),value.replace(/\\r?\\n/g,"\\r\\n")]));})()');
            assert.equal(Object.keys(edited).length, 3);
            fs.writeFileSync(path.join(tmp, 'cmp207-edited.json'), JSON.stringify(edited), { flag: 'wx' });
            console.log('PASS three CodeMirror editors, submit and UTF-8');
        }
    } finally {
        ws.close();
    }
}

run().catch(error => {
    console.error(error.message);
    process.exitCode = 1;
}).finally(async () => {
    if (browser.exitCode === null) {
        const exited = once(browser, 'exit');
        browser.kill();
        await exited;
    }
    assert.equal(path.dirname(fs.realpathSync(profile)), tmp);
    assert.ok(path.basename(profile).startsWith('cmp207-edge-'));
    fs.rmSync(profile, { recursive: true, force: true, maxRetries: 5, retryDelay: 200 });
});
