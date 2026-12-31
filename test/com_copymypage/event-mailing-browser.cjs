'use strict';

// #207. Read only the two synthetic previews. Edge uses a disposable, offline TEST profile.
const { spawn, execFileSync } = require('node:child_process');
const { once } = require('node:events');
const { setTimeout: delay } = require('node:timers/promises');
const { pathToFileURL } = require('node:url');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = fs.realpathSync(process.argv[2]);
const tmp = fs.realpathSync(process.env.TEMP);
assert.equal(tmp.toLowerCase(), 'c:\\wamp\\copymypage-test-runtime\\cli\\tmp');
const dev = 'C:/wamp/www/joomla6/plugins/task/copymypage/src/Field';
const screenshots = process.argv.includes('--screenshots');
if (screenshots) {
    assert.equal(root.toLowerCase(), 'c:\\users\\user\\documents\\copymypage\\_local\\dev0.0.33\\terminerinnerung-207');
}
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
            const file = variant === 'test' ? path.join(tmp, 'cmp207-cards.html')
                : process.argv.includes('--editor') ? path.join(tmp, 'cmp207-' + variant + '.html') : path.join(root, 'FCV-' + variant + '.html');
            const url = pathToFileURL(file).href;
            await call('Page.navigate', { url });
            for (let i = 0; i < 90; i++) {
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
                    assert.equal(state.cards, variant === 'guest' ? 1 : 2);
                    assert.equal(state.text.includes('Ihr kommt als Gruppe?'), variant !== 'guest');
                    assert.ok(state.text.includes('jeder QR-Code nur einmal gültig ist'));
                    assert.ok(state.visible);
                    const requiredText = variant === 'test'
                        ? ['Helau Test!', 'Noch 7 Tage!', 'Aktueller Titel', '23. Januar 2027', '20:45 Uhr',
                            'Gleicher Titel', '31. Januar 2027', '14:00 Uhr', 'Helau!']
                        : ['Helau Anna!', 'Noch 7 Tage!', 'Eröffnungssitzung', '23. Januar 2027', '19:30 Uhr',
                            variant === 'guest' ? 'Wo finde ich meine Tickets?' : 'Karneval Alt & Jung', 'Helau!'];
                    for (const text of requiredText) assert.ok(state.text.includes(text));
                    if (variant === 'test') {
                        assert.ok(await evaluate('[...document.querySelectorAll(".event-photo img")].every(i => i.width * 2 === i.height * 3)'));
                    }
                    console.log('PASS', variant, width, hidden ? 'images hidden' : 'images visible', state.mail);
                }
            }
            await call('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
            assert.ok(await evaluate('[...document.querySelectorAll(".confetti")].every(i => getComputedStyle(i).display==="none")'));
            await call('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'no-preference' }] });
        }
        if (process.argv.includes('--editor')) {
            const media = 'C:/wamp/www/joomla6_test/media';
            const assets = ['system', 'vendor', 'plg_editors_codemirror'].flatMap(name =>
                JSON.parse(fs.readFileSync(path.join(media, name, 'joomla.asset.json'), 'utf8')).assets);
            const files = new Map();
            const imports = {};
            for (const asset of assets) {
                if (asset.type !== 'script' || !asset.uri?.endsWith('.js')) continue;
                const file = asset.uri.startsWith('media/') ? asset.uri.slice(6) : asset.uri.startsWith('vendor/') ? asset.uri.replace(/\/([^/]+)$/, '/js/$1') : asset.uri.replace('/', '/js/');
                const route = '/media/' + file;
                files.set(route, path.join(media, file));
                imports[asset.name] = route;
            }
            const styles = [
                'templates/administrator/atum/css/template.min.css', 'com_scheduler/css/admin-view-task.min.css',
                'templates/administrator/atum/css/vendor/joomla-custom-elements/joomla-tab.min.css',
                'templates/administrator/atum/css/vendor/choicesjs/choices.min.css',
                'plg_editors_codemirror/css/codemirror.min.css',
            ];
            for (const name of styles) files.set('/media/' + name, path.join(media, name));
            const markup = fs.readFileSync(path.join(tmp, 'cmp207-editors.html'), 'utf8');
            const suffix = process.argv.includes('--source') ? '' : '.min';
            const style = fs.readFileSync(path.join(dev, 'mailing' + suffix + '.css'), 'utf8');
            const script = fs.readFileSync(path.join(dev, 'mailing' + suffix + '.js'), 'utf8');
            const html = '<!doctype html><html lang="de"><head><meta charset="utf-8">' +
                '<meta name="viewport" content="width=device-width, initial-scale=1">' +
                styles.map(name => '<link rel="stylesheet" href="/media/' + name + '">').join('') +
                '<style>:root{--hue:214;--template-bg-light:#f0f4fb;--template-text-dark:#495057;--template-text-light:#ffffff;' +
                '--link-color:#2a69b8;--link-color-rgb:42,105,184;--template-special-color:#001B4C}' + style +
                '</style><script type="importmap">' + JSON.stringify({ imports }) + '</script>' +
                '<script src="' + imports.core + '"></script><script src="' + imports.choicesjs + '"></script>' +
                ['webcomponent.joomla-tab', 'showon', 'form.validate', 'webcomponent.field-fancy-select',
                    'webcomponent.editor-codemirror'].map(name => '<script type="module" src="' + imports[name] + '"></script>').join('') +
                '<script type="module">' + script + '</script></head>' +
                '<body class="admin com_scheduler view-task layout-edit"><main class="container-fluid py-3">' +
                markup + '</main></body></html>';
            await call('Network.setBlockedURLs', { urls: [] });
            const receive = ws.onmessage;
            const errors = [];
            const requests = [];
            ws.onmessage = event => {
                const message = JSON.parse(event.data);
                if (message.method === 'Runtime.exceptionThrown') {
                    errors.push(message.params.exceptionDetails.exception?.description || message.params.exceptionDetails.text);
                }
                if (message.method !== 'Fetch.requestPaused') return receive(event);
                const { requestId, request } = message.params;
                const url = new URL(request.url);
                const file = files.get(url.pathname);
                const fail = () => call('Fetch.failRequest', { requestId, errorReason: 'BlockedByClient' });
                if (url.origin !== 'http://joomla6-test.localhost') return fail();
                let body;
                let mime = 'text/html; charset=utf-8';
                if (file) {
                    body = fs.readFileSync(file);
                    mime = file.endsWith('.css') ? 'text/css' : 'text/javascript';
                } else if (url.pathname === '/fixture') {
                    body = Buffer.from(html);
                } else if (url.pathname === '/administrator/index.php' && url.searchParams.get('option') === 'com_ajax'
                    && url.searchParams.get('group') === 'task' && url.searchParams.get('plugin') === 'Copymypagemailingpreview'
                    && request.method === 'POST') {
                    const params = new URLSearchParams(request.postData);
                    const payload = JSON.parse(params.get('mailing'));
                    assert.deepEqual(Object.keys(payload).sort(),
                        ['account', 'admission', 'card', 'dashboard', 'guest', 'lead_days', 'main', 'multiple', 'several', 'subject']);
                    assert.equal([...params.keys()].length, 2);
                    requests.push(payload);
                    body = execFileSync('C:/wamp/bin/php/php8.4.28/php.exe', [
                        '-d', 'xdebug.mode=off', '-d', 'zend.exception_ignore_args=1', '-d', 'allow_url_fopen=0',
                        '-d', 'disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,mail',
                        path.join(__dirname, 'event-mailing.php'), '--preview-fixture',
                    ], { input: JSON.stringify(payload), windowsHide: true, timeout: 8000, maxBuffer: 1500000 });
                    mime = 'application/json';
                } else {
                    return fail();
                }
                return call('Fetch.fulfillRequest', { requestId, responseCode: 200,
                    responseHeaders: [{ name: 'Content-Type', value: mime }], body: body.toString('base64') });
            };
            await call('Runtime.enable');
            await call('Fetch.enable', { patterns: [{ urlPattern: '*' }] });
            await call('Emulation.setDeviceMetricsOverride', { width: 1440, height: 1100, deviceScaleFactor: 1, mobile: false });
            await call('Page.navigate', { url: 'http://joomla6-test.localhost/fixture' });
            const waitFor = async (condition, name) => {
                for (let i = 0; i < 100; i++) {
                    if (errors.length) throw new Error(errors[0]);
                    if (await evaluate(condition)) return;
                    await delay(50);
                }
                throw new Error(name + ' ' + await evaluate('document.querySelector(".cmp-mail-status")?.textContent'));
            };
            await waitFor('document.querySelectorAll(".cm-editor").length === 5 && !!document.querySelector(".cmp-mail-settings")' +
                ' && !document.querySelector(".cmp-mail-output").hidden', 'Joomla initialization');
            assert.equal(await evaluate('document.querySelectorAll("joomla-tab-element[name=E-Mail-Vorschau]").length'), 1);
            assert.equal(await evaluate('document.querySelectorAll("#general .cmp-mail-template").length'), 5);
            assert.equal(await evaluate('document.querySelectorAll("#advanced input[type=email]").length'), 2);
            assert.equal(await evaluate('document.querySelectorAll(".choices__item--selectable[data-item]").length'), 2);
            console.log('PASS Joomla task view, five editors, preview tab, event selector and report addresses');
            const screenshot = async name => {
                if (!screenshots) return;
                await evaluate('document.fonts.ready.then(() => true)');
                await delay(600);
                const result = await call('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true });
                fs.writeFileSync(path.join(root, name + '.png'), Buffer.from(result.data, 'base64'), { flag: 'wx' });
            };
            const activate = async id => {
                await evaluate('document.querySelector("joomla-tab").activateTab(document.getElementById("' + id + '"))');
                await waitFor('document.getElementById("' + id + '").hasAttribute("active")', 'Tab ' + id);
                await evaluate('window.scrollTo(0,0)');
            };
            await call('Page.bringToFront');
            const key = async (value, code) => {
                for (const type of ['keyDown', 'keyUp']) {
                    const text = value === 'Enter' ? '\r' : value === ' ' ? ' ' : '';
                    await call('Input.dispatchKeyEvent', { type, key: value, code: value === ' ' ? 'Space' : value,
                        text: type === 'keyDown' ? text : '', windowsVirtualKeyCode: code, nativeVirtualKeyCode: code });
                }
            };
            const width = async (size, height) => {
                await call('Emulation.setDeviceMetricsOverride', {
                    width: size, height, deviceScaleFactor: 1, mobile: size < 600,
                });
                await delay(250);
                assert.ok(await evaluate('document.documentElement.scrollWidth <= innerWidth'), 'Form width ' + size);
            };
            const previewReady = () => waitFor('!document.querySelector(".cmp-mail-output").hidden && ' +
                'window.currentPreview', 'Live preview');
            await evaluate('document.querySelector("form").dispatchEvent(new CustomEvent("joomla:updated",{bubbles:true}))');
            assert.equal(await evaluate('document.querySelectorAll("#cmp-mail-preview").length'), 1);
            await width(1440, 1200);
            await screenshot('Joomla-Aufgabe');
            await activate('advanced');
            await screenshot('Joomla-Erweitert');
            await evaluate('document.querySelector("#jform_params_failure_email").value="bad address";' +
                'document.formvalidator.validate(document.querySelector("#jform_params_failure_email"))');
            await waitFor('document.activeElement.id === "jform_params_failure_email"', 'Report address focus');
            await evaluate('document.querySelector("#jform_params_failure_email").value="";' +
                'document.formvalidator.validate(document.querySelector("#jform_params_failure_email"))');
            await activate('cmp-mail-preview');
            await waitFor('document.querySelector("iframe").srcdoc.includes("Noch 7 Tage!")', 'Initial guest preview');
            await screenshot('Vorschau-Gast');
            await evaluate('window.currentPreview=false;document.querySelector("iframe").addEventListener("load",()=>window.currentPreview=true);' +
                'document.querySelectorAll("[data-option]").forEach(box=>box.click())');
            await previewReady();
            await waitFor('document.querySelector("iframe").srcdoc.includes("Ihr kommt als Gruppe?")', 'Account preview');
            await screenshot('Vorschau-Konto');
            await evaluate('document.querySelector(".cmp-mail-preview details").open=true');
            await waitFor('document.querySelector(".cmp-mail-preview pre").getBoundingClientRect().height>0', 'Plain text preview');
            await evaluate('document.querySelector(".cmp-mail-preview details").open=false');
            await width(390, 1050);
            await screenshot('Vorschau-Mobil');
            await width(320, 960);
            assert.ok(await evaluate('document.querySelector(".cmp-mail-preview iframe").getBoundingClientRect().width>0'));
            await activate('general');
            assert.ok(await evaluate('document.querySelector(".cmp-mail-template").getBoundingClientRect().height>0'), 'Mobile templates visible');
            await width(390, 1050);
            await screenshot('Joomla-Mobil');
            await width(1440, 1100);
            await evaluate('document.querySelector(".cmp-mail-template summary").focus()');
            await key('Enter', 13);
            await waitFor('document.querySelector(".cmp-mail-template").open', 'Keyboard accordion');
            await evaluate('document.querySelector("[data-template=card] summary").focus()');
            await key(' ', 32);
            assert.deepEqual(await evaluate('[...document.querySelectorAll(".cmp-mail-template[open]")].map(e=>e.dataset.template)'), ['card']);
            await waitFor('document.querySelector("[data-template=card] .cm-content").getBoundingClientRect().height>0', 'Editor visible');
            await evaluate('document.querySelector("[data-template=card] .cm-content").focus()');
            await key('F10', 121);
            await waitFor('!!document.querySelector("joomla-editor-codemirror.fullscreen")', 'CodeMirror fullscreen');
            await key('Escape', 27);
            await waitFor('!document.querySelector("joomla-editor-codemirror.fullscreen")', 'Exit fullscreen');
            await evaluate('document.querySelector("[data-template=main]").open=true');
            await screenshot('Joomla-Haupttemplate');
            await evaluate('document.querySelector("[data-template=main] .cm-content").focus()');
            await call('Input.insertText', { text: 'Live ' });
            await waitFor('document.querySelector("pre").textContent.includes("Live ")', 'CodeMirror live typing');
            await evaluate('(() => {const e=document.querySelector("[data-template=main] joomla-editor-codemirror");' +
                'e.jEditor.setValue(e.jEditor.getValue().replace("Live ",""));})()');
            console.log('PASS keyboard, exclusive panels, fullscreen, desktop and mobile');
            const edit = (name, value) => evaluate('(() => {' +
                'const input=document.getElementById("jform_params_' + name + '");' +
                'const editor=input.closest("joomla-editor-codemirror")?.jEditor;' +
                'const text=' + JSON.stringify(value) + ';' +
                'if (editor) editor.setValue(editor.getValue()+text); else input.value=text;' +
                'input.dispatchEvent(new Event("input",{bubbles:true}));})()');
            await edit('guest', '<script>unsafe</script>');
            await waitFor('document.querySelector("[data-template=guest]").classList.contains("cmp-mail-invalid")', 'Invalid guest hint');
            assert.equal(await evaluate('(() => {const form=document.querySelector("form");' +
                'form.task.value="task.save";return form.dispatchEvent(new Event("submit",{cancelable:true}));})()'), false);
            await waitFor('document.querySelector("[data-template=guest]").open && document.activeElement.matches(".cm-content")', 'Error focus');
            await evaluate('(() => {const e=document.querySelector("[data-template=guest] joomla-editor-codemirror");' +
                'e.jEditor.setValue(e.jEditor.getValue().replace("<script>unsafe</script>",""));})()');
            for (const name of ['main','card','dashboard','guest','admission']) {
                await edit(name, '\n<p>Änderung ' + name + '</p>');
            }
            await edit('subject', 'Vorschau {{salutation}}{{subjectUntil}}');
            await evaluate('window.currentPreview=false');
            await edit('lead_days', '3');
            await activate('cmp-mail-preview');
            await previewReady();
            for (let mask = 0; mask < 8; ++mask) {
                await evaluate('window.currentPreview=false;document.querySelectorAll("[data-option]").forEach((box,i)=>{' +
                    'if (box.checked !== !!(' + mask + ' & (1<<i))) box.click();})');
                await previewReady();
                const state = await evaluate('(() => {' +
                    'const html=document.querySelector("iframe").srcdoc;' +
                    'const text=document.querySelector("pre").textContent;' +
                    'return {html:html.replace(/data:image\\/[^"]+/g,""),text,subject:document.querySelector(".cmp-mail-subject").textContent};})()');
                assert.equal(state.subject, 'Vorschau Helau Anna! Noch drei Tage');
                assert.ok(state.html.includes('Noch 3 Tage!') && state.text.includes('In drei Tagen'));
                assert.ok(state.html.includes('Content-Security-Policy') && !state.html.includes('<script'));
                assert.equal(state.html.split('class="event-card"').length - 1, (mask & 4) ? 2 : 1);
                for (const format of [state.html, state.text]) {
                    assert.ok(format.includes('Änderung main') && format.includes('Änderung card') && format.includes('Änderung admission'));
                    assert.equal(format.includes('Änderung dashboard'), !!(mask & 1));
                    assert.equal(format.includes('Änderung guest'), !(mask & 1));
                    assert.equal(format.includes('Ihr kommt als Gruppe?'), !!(mask & 2));
                    assert.equal(format.includes('info@fernbreitenbacher-carneval.de'), !(mask & 1));
                }
                console.log('PASS live preview', mask, 'unsaved changes, subject, lead, HTML and text');
            }
            await activate('general');
            const edited = await evaluate('(() => {' +
                'const form=document.querySelector("form");' +
                'form.dispatchEvent(new Event("submit",{cancelable:true}));' +
                'const data=new FormData(form);const result={};' +
                'for (const name of ["main","card","dashboard","guest","admission","subject","lead_days"])' +
                'result[name]=data.get("jform[params]["+name+"]").replace(/\\r?\\n/g,"\\r\\n");' +
                'result.event_ids=data.getAll("jform[params][event_ids][]");return result;})()');
            assert.deepEqual(edited.event_ids, ['1', '2']);
            assert.equal(Object.keys(edited).length, 8);
            assert.equal(errors.length, 0);
            if (!process.argv.includes('--source')) {
                fs.writeFileSync(path.join(tmp, 'cmp207-edited.json'), JSON.stringify(edited), { flag: 'wx' });
            }
            console.log('PASS invalid field focus, CodeMirror submit and UTF-8, ' + requests.length + ' preview requests');
        }
    } finally {
        ws.close();
    }
}

run().catch(error => {
    console.error(error.stack);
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
