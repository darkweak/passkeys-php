function base64urlToBuffer(base64url) {
    const base64 = base64url.replace(/-/g, '+').replace(/_/g, '/');
    const padded = base64.padEnd(base64.length + (4 - base64.length % 4) % 4, '=');
    const binary = atob(padded);
    const bytes = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
    return bytes.buffer;
}

function bufferToBase64url(buffer) {
    const bytes = new Uint8Array(buffer);
    let binary = '';
    for (const byte of bytes) binary += String.fromCharCode(byte);
    return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

function showError(msg) {
    const el = document.getElementById('error');
    if (!el) { alert(msg); return; }
    el.textContent = msg;
    el.hidden = false;
    const s = document.getElementById('success');
    if (s) s.hidden = true;
}

function showSuccess(msg) {
    const el = document.getElementById('success');
    if (!el) return;
    el.textContent = msg;
    el.hidden = false;
    const e = document.getElementById('error');
    if (e) e.hidden = true;
}

async function registerForPending() {
    try {
        const optionsRes = await fetch('/v4/api/register-options.php', { method: 'POST' });
        const options = await optionsRes.json();
        if (options.error) { showError(options.error); return; }

        options.challenge = base64urlToBuffer(options.challenge);
        options.user.id = base64urlToBuffer(options.user.id);
        if (options.excludeCredentials) {
            options.excludeCredentials = options.excludeCredentials.map(c => ({ ...c, id: base64urlToBuffer(c.id) }));
        }

        const credential = await navigator.credentials.create({ publicKey: options });

        const verifyRes = await fetch('/v4/api/register-verify.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id: credential.id,
                rawId: bufferToBase64url(credential.rawId),
                type: credential.type,
                response: {
                    clientDataJSON: bufferToBase64url(credential.response.clientDataJSON),
                    attestationObject: bufferToBase64url(credential.response.attestationObject),
                },
            }),
        });
        const result = await verifyRes.json();
        if (result.error) { showError(result.error); return; }

        window.location.href = '/v4/dashboard.php';
    } catch (e) {
        showError('Échec de l\'enregistrement : ' + e.message);
    }
}

async function login() {
    const username = document.getElementById('login-username').value.trim();

    try {
        const optionsRes = await fetch('/v4/api/login-options.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ username }),
        });
        const options = await optionsRes.json();
        if (options.error) { showError(options.error); return; }

        options.challenge = base64urlToBuffer(options.challenge);
        if (options.allowCredentials) {
            options.allowCredentials = options.allowCredentials.map(c => ({ ...c, id: base64urlToBuffer(c.id) }));
        }

        const credential = await navigator.credentials.get({ publicKey: options });

        const verifyRes = await fetch('/v4/api/login-verify.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id: credential.id,
                rawId: bufferToBase64url(credential.rawId),
                type: credential.type,
                response: {
                    clientDataJSON: bufferToBase64url(credential.response.clientDataJSON),
                    authenticatorData: bufferToBase64url(credential.response.authenticatorData),
                    signature: bufferToBase64url(credential.response.signature),
                },
            }),
        });
        const result = await verifyRes.json();
        if (result.error) { showError(result.error); return; }

        window.location.href = '/v4/dashboard.php';
    } catch (e) {
        showError('Échec du login : ' + e.message);
    }
}
