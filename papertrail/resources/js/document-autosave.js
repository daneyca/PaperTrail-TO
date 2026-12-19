const RECOVERY_PREFIX = 'papertrail:document-autosave:';
const TAB_PREFIX = 'papertrail:document-autosave-tab:';
const PENDING_CLEANUP_KEY = 'papertrail:document-autosave-pending-cleanup';

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function showRecoveryNotice(form, message, action = null) {
    let notice = form.parentElement?.querySelector(':scope > [data-document-autosave-notice]');
    if (!notice) {
        notice = document.createElement('div');
        notice.className = 'document-autosave-notice';
        notice.dataset.documentAutosaveNotice = '';
        notice.setAttribute('role', 'status');
        notice.setAttribute('aria-live', 'polite');
        form.parentElement?.insertBefore(notice, form);
    }

    notice.replaceChildren(document.createTextNode(message));
    if (action) {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = action.label;
        button.addEventListener('click', action.run, { once: true });
        notice.append(' ', button);
    }
    notice.hidden = false;
    notice.classList.add('is-visible');
    window.clearTimeout(notice._hideTimer);
    if (!action) {
        notice._hideTimer = window.setTimeout(() => {
            notice.hidden = true;
            notice.classList.remove('is-visible');
        }, 6500);
    }
}

function isExcludedField(field) {
    if (!field.name || field.disabled) return true;
    if (['submit', 'button', 'reset', 'image', 'file', 'password'].includes(field.type)) return true;
    return ['_token', '_method', 'save_action', 'current_password', 'signature_consent', 'signature_action']
        .includes(field.name);
}

function readForm(form) {
    const fields = [];
    const files = [];
    const occurrences = new Map();

    [...form.elements].forEach((field) => {
        if (!field.name || field.disabled) return;
        if (field.type === 'file') {
            [...(field.files || [])].forEach((file) => files.push(file.name));
            return;
        }
        if (isExcludedField(field)) return;

        const index = occurrences.get(field.name) || 0;
        occurrences.set(field.name, index + 1);
        fields.push({
            name: field.name,
            index,
            type: field.type || field.tagName.toLowerCase(),
            value: field.multiple && field.tagName === 'SELECT'
                ? [...field.selectedOptions].map((option) => option.value)
                : field.value,
            checked: ['checkbox', 'radio'].includes(field.type) ? field.checked : undefined,
        });
    });

    form.querySelectorAll('[contenteditable="true"][data-autosave-name]').forEach((field) => {
        fields.push({ name: field.dataset.autosaveName, index: 0, type: 'contenteditable', value: field.innerHTML });
    });

    return { fields, files: [...new Set(files)] };
}

function initializeAutosave(form) {
    const scope = form.dataset.autosaveScope;
    if (!scope) return;

    const record = form.dataset.autosaveRecord || 'new';
    const user = document.querySelector('meta[name="papertrail-user-id"]')?.content || 'user';
    let key = `${scope}:${record}`;
    if (record === 'new') {
        const tabStorageKey = `${TAB_PREFIX}${user}:${scope}`;
        let tabId = sessionStorage.getItem(tabStorageKey);
        if (!tabId) {
            tabId = globalThis.crypto?.randomUUID?.() || `${Date.now()}-${Math.random().toString(36).slice(2)}`;
            sessionStorage.setItem(tabStorageKey, tabId);
        }
        key += `:${tabId}`;
    }

    const localKey = `${RECOVERY_PREFIX}${user}:${key}`;
    const loadUrl = form.dataset.autosaveLoadUrl;
    const storeUrl = form.dataset.autosaveStoreUrl;
    const deleteUrl = form.dataset.autosaveDeleteUrl;
    const baseVersion = form.dataset.autosaveVersion || null;
    const revisionField = form.dataset.autosaveRevisionField;
    let revision = Number(form.dataset.autosaveRevision || 0);
    let timer = null;
    let dirty = false;
    let restoring = false;
    let saving = false;
    let queuedPayload = null;
    let lastLocal = null;

    const envelope = (payload) => ({
        base_version: baseVersion,
        payload,
        revision,
        saved_at: new Date().toISOString(),
    });

    function saveLocally(snapshot) {
        try {
            sessionStorage.setItem(localKey, JSON.stringify(snapshot));
            lastLocal = snapshot;
            return true;
        } catch (error) {
            showRecoveryNotice(form, 'Automatic recovery is unavailable in this browser. Save the document as a draft when you can.');
            return false;
        }
    }

    async function sendToServer(snapshot, reconnected = false) {
        if (!storeUrl || !navigator.onLine) {
            showRecoveryNotice(form, 'Connection lost. Your changes are saved on this device and will sync when you reconnect.');
            return false;
        }
        if (saving) {
            queuedPayload = snapshot;
            return false;
        }

        saving = true;
        try {
            const response = await fetch(storeUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify({
                    key,
                    revision,
                    base_version: baseVersion,
                    payload: snapshot.payload,
                }),
            });
            const result = await response.json().catch(() => ({}));
            if (response.status === 409) {
                showRecoveryNotice(form, result.message || 'A newer recovery copy exists. Reload the page before continuing.');
                return false;
            }
            if (!response.ok) throw new Error(result.message || 'The recovery copy could not be saved.');

            revision = Number(result.revision || revision);
            if (revisionField) {
                const field = form.querySelector(`[name="${CSS.escape(revisionField)}"]`);
                if (field) field.value = String(revision);
            }
            snapshot.revision = revision;
            snapshot.saved_at = result.saved_at || new Date().toISOString();
            saveLocally(snapshot);
            dirty = false;
            showRecoveryNotice(form, reconnected ? 'Connection restored. Your draft was saved automatically.' : 'Draft saved automatically.');
            return true;
        } catch (error) {
            saveLocally(snapshot);
            showRecoveryNotice(form, 'Your changes are saved on this device. The server copy will sync when the connection returns.');
            return false;
        } finally {
            saving = false;
            if (queuedPayload) {
                const next = queuedPayload;
                queuedPayload = null;
                sendToServer(next, reconnected);
            }
        }
    }

    function scheduleSave() {
        if (restoring) return;
        dirty = true;
        const snapshot = envelope(readForm(form));
        saveLocally(snapshot);
        window.clearTimeout(timer);
        timer = window.setTimeout(() => sendToServer(snapshot), 900);
    }

    function findFields(name) {
        return [...form.elements].filter((field) => field.name === name && !isExcludedField(field));
    }

    function ensureDynamicFields(fields) {
        const addButtonSelector = form.dataset.autosaveAddButton;
        if (!addButtonSelector) return;

        const missingIndexes = new Set();
        fields.forEach((saved) => {
            const match = saved.name.match(/\[(\d+)\]/);
            if (match && findFields(saved.name).length <= saved.index) missingIndexes.add(Number(match[1]));
        });
        const addButton = form.querySelector(addButtonSelector) || document.querySelector(addButtonSelector);
        if (!addButton) return;

        const highestMissingIndex = Math.max(-1, ...missingIndexes);
        let attempts = 0;
        while (attempts < 200) {
            const stillMissing = fields.some((saved) => {
                const match = saved.name.match(/\[(\d+)\]/);
                return match && Number(match[1]) <= highestMissingIndex && findFields(saved.name).length <= saved.index;
            });
            if (!stillMissing) break;
            addButton.click();
            attempts += 1;
        }
    }

    function restore(snapshot) {
        const fields = snapshot?.payload?.fields;
        if (!Array.isArray(fields)) return false;

        restoring = true;
        ensureDynamicFields(fields);
        fields.forEach((saved) => {
            const field = findFields(saved.name)[Number(saved.index || 0)];
            if (!field) return;
            if (saved.type === 'contenteditable') {
                field.innerHTML = String(saved.value || '');
            } else if (['checkbox', 'radio'].includes(saved.type)) {
                field.checked = saved.checked === true;
            } else if (field.multiple && field.tagName === 'SELECT') {
                const selected = new Set(Array.isArray(saved.value) ? saved.value.map(String) : []);
                [...field.options].forEach((option) => { option.selected = selected.has(option.value); });
            } else {
                field.value = String(saved.value ?? '');
            }
            field.dispatchEvent(new Event('input', { bubbles: true }));
            field.dispatchEvent(new Event('change', { bubbles: true }));
        });
        restoring = false;

        const attachmentNote = snapshot.payload.files?.length
            ? ` Please select these attachments again: ${snapshot.payload.files.join(', ')}.`
            : '';
        showRecoveryNotice(form, `Your saved draft was restored. Review it before you continue.${attachmentNote}`);
        dirty = false;
        return true;
    }

    function offerRestore(snapshot) {
        showRecoveryNotice(form, 'A saved draft is available, but this document has changed since it was saved.', {
            label: 'Restore saved work',
            run: () => {
                if (restore(snapshot)) {
                    dirty = true;
                    scheduleSave();
                }
            },
        });
    }

    async function loadRecovery() {
        let local = null;
        try { local = JSON.parse(sessionStorage.getItem(localKey) || 'null'); } catch (error) {}

        let remote = null;
        if (loadUrl && navigator.onLine) {
            try {
                const url = new URL(loadUrl, window.location.origin);
                url.searchParams.set('key', key);
                const response = await fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                if (response.ok) remote = (await response.json()).draft;
            } catch (error) {}
        }

        const candidate = [local, remote]
            .filter((draft) => draft && draft.payload && Array.isArray(draft.payload.fields))
            .sort((left, right) => Date.parse(right.saved_at || 0) - Date.parse(left.saved_at || 0))[0];
        if (!candidate) return;

        revision = Math.max(revision, Number(candidate.revision || 0));
        const matchesCurrentVersion = (candidate.base_version || null) === baseVersion;
        if (matchesCurrentVersion) {
            restore(candidate);
            if (local && (!remote || Date.parse(local.saved_at || 0) > Date.parse(remote.saved_at || 0)) && navigator.onLine) {
                sendToServer(local, false);
            }
        } else {
            offerRestore(candidate);
        }
    }

    form.addEventListener('input', scheduleSave);
    form.addEventListener('change', scheduleSave);
    form.addEventListener('submit', () => {
        window.clearTimeout(timer);
        const pending = { key, localKey, fromPath: window.location.pathname, deleteUrl, csrf: csrfToken() };
        try { sessionStorage.setItem(PENDING_CLEANUP_KEY, JSON.stringify(pending)); } catch (error) {}
    });
    window.addEventListener('pagehide', () => {
        if (dirty) saveLocally(envelope(readForm(form)));
    });
    window.addEventListener('offline', () => {
        if (dirty) saveLocally(envelope(readForm(form)));
        showRecoveryNotice(form, 'Connection lost. Your changes are saved on this device and will sync when you reconnect.');
    });
    window.addEventListener('online', () => {
        if (lastLocal) sendToServer(lastLocal, true);
    });

    loadRecovery();
}

async function clearSubmittedRecovery() {
    let pending = null;
    try { pending = JSON.parse(sessionStorage.getItem(PENDING_CLEANUP_KEY) || 'null'); } catch (error) {}
    if (!pending || window.location.pathname === pending.fromPath || !pending.deleteUrl) return;

    try {
        const response = await fetch(pending.deleteUrl, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': pending.csrf || csrfToken() },
            body: JSON.stringify({ key: pending.key }),
            keepalive: true,
        });
        if (!response.ok) return;
        sessionStorage.removeItem(pending.localKey);
        sessionStorage.removeItem(PENDING_CLEANUP_KEY);
    } catch (error) {}
}

document.addEventListener('DOMContentLoaded', () => {
    clearSubmittedRecovery();
    document.querySelectorAll('form[data-document-autosave]').forEach(initializeAutosave);
});
