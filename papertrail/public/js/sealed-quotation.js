// Only the public key and the release key for one quotation leave this browser.
const openingCurve = {name: 'ECDH', namedCurve: 'P-256'};
const encodeOpening = bytes => btoa(String.fromCharCode(...new Uint8Array(bytes)));
const decodeOpening = text => Uint8Array.from(atob(text), c => c.charCodeAt(0));

async function createOpeningKeys() {
    const pair = await crypto.subtle.generateKey(openingCurve, true, ['deriveBits']);
    return {
        publicKey: encodeOpening(await crypto.subtle.exportKey('spki', pair.publicKey)),
        privateKey: await crypto.subtle.exportKey('jwk', pair.privateKey)
    };
}

async function quotationRelease(privateKey, params) {
    const key = await crypto.subtle.importKey('jwk', privateKey, openingCurve, false, ['deriveBits']);
    const peer = await crypto.subtle.importKey('spki', decodeOpening(params.peer.replace(/-----[^-]+-----|\s/g, '')), openingCurve, false, []);
    const shared = await crypto.subtle.deriveBits({name:'ECDH', public:peer}, key, 256);
    const material = await crypto.subtle.importKey('raw', shared, 'HKDF', false, ['deriveBits']);
    const release = await crypto.subtle.deriveBits({
        name:'HKDF', hash:'SHA-256', salt:decodeOpening(params.salt), info:new TextEncoder().encode(params.context)
    }, material, 256);
    return encodeOpening(release);
}

export {createOpeningKeys, quotationRelease};
if (typeof document !== 'undefined') {
    document.querySelectorAll('.opening-panel form').forEach(form => {
        const message = form.closest('section').querySelector('[role=alert]');
        const button = form.querySelector('button[type=submit]');
        if (!window.crypto?.subtle) {
            message.textContent = 'Use HTTPS or localhost with a browser that supports Web Crypto.';
            return;
        }
        let publicKey, savedDigest;
        const digest = value => crypto.subtle.digest('SHA-256', new TextEncoder().encode(value)).then(encodeOpening);
        const download = form.querySelector('[data-download]');
        if (download) {
            download.disabled = false;
            download.addEventListener('click', async () => {
                try {
                    download.disabled = true;
                    const keys = await createOpeningKeys();
                    const contents = JSON.stringify(keys.privateKey);
                    savedDigest = await digest(contents);
                    publicKey = keys.publicKey;
                    const link = document.createElement('a');
                    link.href = URL.createObjectURL(new Blob([contents], {type:'application/json'}));
                    link.download = 'PaperTrail-RFQ-' + form.dataset.register + '-' + Date.now() + '.json';
                    link.click();
                    setTimeout(() => URL.revokeObjectURL(link.href), 60000);
                    message.textContent = 'Select ' + link.download + ' to confirm it was saved. The file stays on your device.';
                    button.disabled = false;
                } catch {
                    message.textContent = 'Unable to create an opening key. Refresh to retry.';
                }
            });
        } else {
            button.disabled = false;
        }
        form.addEventListener('submit', async event => {
            event.preventDefault();
            button.disabled = true;
            message.textContent = '';
            const data = new FormData(form);
            const post = async (url, body) => {
                const response = await fetch(url, {method:'POST', body, headers:{Accept:'application/json'}, cache:'no-store'});
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Opening request refused.');
                return result;
            };
            try {
                if (form.dataset.register) {
                    const file = form.querySelector('input[type=file]').files[0];
                    if (!publicKey || !file || file.size > 4096 || await digest(await file.text()) !== savedDigest) {
                        throw new Error('Select the key just downloaded for this RFQ. Refresh to start again.');
                    }
                    data.set('public_key', publicKey);
                } else {
                    const file = form.querySelector('input[type=file]').files[0];
                    if (!file || file.size > 4096) throw new Error('Select your original Chair key file.');
                    const params = await post(form.dataset.challenge, new URLSearchParams({_token:data.get('_token')}));
                    data.set('release', await quotationRelease(JSON.parse(await file.text()), params));
                }
                await post(form.action, data);
                location.reload();
            } catch (error) {
                message.textContent = error.message || 'Unable to complete request. Check your key and refresh the page.';
            } finally {
                form.reset();
                button.disabled = false;
            }
        });
    });
}
