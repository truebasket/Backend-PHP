<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pronto Chat + WebSocket Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 24px;
            background: #f5f7fb;
            color: #1f2937;
        }

        .container {
            max-width: 980px;
            margin: 0 auto;
        }

        .card {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            margin-bottom: 18px;
        }

        h1, h2 {
            margin-top: 0;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 12px;
        }

        label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 6px;
        }

        input, textarea, button, select {
            width: 100%;
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            font-size: 14px;
            box-sizing: border-box;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
            font-family: Consolas, monospace;
        }

        button {
            background: #2563eb;
            color: #fff;
            border: none;
            cursor: pointer;
            font-weight: 600;
        }

        button.secondary {
            background: #0f766e;
        }

        button.tertiary {
            background: #7c3aed;
        }

        button.warn {
            background: #b45309;
        }

        button:disabled {
            opacity: 0.6;
            cursor: wait;
        }

        .row-btns {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 12px;
        }

        .row-btns button {
            flex: 1;
            min-width: 160px;
        }

        .status {
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
            margin-top: 12px;
            background: #eef2ff;
            color: #3730a3;
        }

        .log {
            background: #0f172a;
            color: #e2e8f0;
            padding: 14px;
            border-radius: 8px;
            min-height: 280px;
            overflow: auto;
            white-space: pre-wrap;
        }

        .meta {
            font-size: 13px;
            color: #475569;
            line-height: 1.6;
        }

        code {
            background: #e2e8f0;
            padding: 2px 6px;
            border-radius: 6px;
        }

        .pill {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            background: #e0f2fe;
            color: #0369a1;
            font-size: 12px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>Pronto — User ↔ Partner chat test</h1>
            <p class="meta">
                This page calls your real chat APIs (saves <code>chats</code> + <code>messages</code>) and listens on Reverb using the
                <strong>private</strong> channel <code>private-chat.{chatId}</code> for event <code>message.sent</code>.
                Use a <span class="pill">user</span> token to create the chat; use <span class="pill">user</span> or <span class="pill">partner</span> token to subscribe (must match “Listen as”).
                Note: the API uses <code>broadcast(...)-&gt;toOthers()</code>, so the <strong>sender’s</strong> socket will usually <em>not</em> receive the same <code>message.sent</code> — use two tabs (user listen + partner send) or listen as the other party.
            </p>
            <p class="meta">
                <strong>Requirements:</strong> <code>job_id</code> must be a booking that belongs to the user, is <code>accepted</code>, and is assigned to <code>partner_id</code>.
                Run Reverb: <code>php artisan reverb:start --host=0.0.0.0 --port={{ $wsConfig['port'] }} --debug</code>
            </p>
            <p class="meta" style="background:#fff7ed;border:1px solid #fdba74;padding:12px;border-radius:8px;">
                <strong>Common mistakes:</strong>
                (1) <strong>API base</strong> must include the port, e.g. <code>http://127.0.0.1:8000</code>, and should match how you opened this page (avoid mixing <code>localhost</code> vs <code>127.0.0.1</code> or the browser may block the request).
                (2) Paste tokens <strong>without</strong> the word <code>Bearer</code> — this page adds it.
                (3) Copy tokens with <strong>no spaces</strong> inside (phpMyAdmin line breaks break the string).
                (4) In Postman use <strong>one</strong> <code>Authorization</code> header only — never two.
            </p>
        </div>

        <div class="card">
            <h2>1. URLs &amp; Reverb</h2>
            <div class="grid">
                <div style="grid-column: 1 / -1;">
                    <label for="apiBase">API base (no trailing slash)</label>
                    <input id="apiBase" value="{{ $appUrl }}" placeholder="http://127.0.0.1:8000">
                </div>
                <div>
                    <label for="appKey">Reverb app key</label>
                    <input id="appKey" value="{{ $wsConfig['app_key'] }}">
                </div>
                <div>
                    <label for="host">Reverb host</label>
                    <input id="host" value="{{ $wsConfig['host'] }}">
                </div>
                <div>
                    <label for="port">Reverb port</label>
                    <input id="port" value="{{ $wsConfig['port'] }}" type="number">
                </div>
                <div>
                    <label for="scheme">Reverb scheme</label>
                    <input id="scheme" value="{{ $wsConfig['scheme'] }}">
                </div>
            </div>
        </div>

        <div class="card">
            <h2>2. Tokens &amp; partner chat inputs</h2>
            <div class="grid">
                <div style="grid-column: 1 / -1;">
                    <label for="userToken">User Bearer token (customer)</label>
                    <input id="userToken" placeholder="From verify-otp / login — used for create-or-get and Send as User">
                </div>
                <div style="grid-column: 1 / -1;">
                    <label for="partnerToken">Partner Bearer token</label>
                    <input id="partnerToken" placeholder="Partner api_token — used for Send as Partner and Listen as Partner">
                </div>
                <div>
                    <label for="partnerId">partner_id</label>
                    <input id="partnerId" type="number" placeholder="e.g. 3">
                </div>
                <div>
                    <label for="jobId">job_id (bookings.id)</label>
                    <input id="jobId" type="number" placeholder="Accepted booking id">
                </div>
                <div style="grid-column: 1 / -1;">
                    <label for="chatId">chat_id (filled after create/get)</label>
                    <input id="chatId" type="number" placeholder="Create chat first">
                </div>
            </div>
            <div class="row-btns">
                <button type="button" class="secondary" id="createChatBtn">POST create-or-get (user_partner)</button>
            </div>
        </div>

        <div class="card">
            <h2>3. WebSocket — connect &amp; subscribe</h2>
            <div class="grid">
                <div>
                    <label for="listenAs">Listen as (auth for private channel)</label>
                    <select id="listenAs">
                        <option value="user">User (use user token for /broadcasting/auth)</option>
                        <option value="partner">Partner (use partner token)</option>
                    </select>
                </div>
            </div>
            <div style="margin-top: 12px;">
                <button id="connectButton" type="button">Connect &amp; subscribe private-chat.{chatId}</button>
            </div>
            <div id="connectionStatus" class="status">Not connected.</div>
        </div>

        <div class="card">
            <h2>4. Send messages (HTTP — persists to DB + broadcasts)</h2>
            <div class="grid">
                <div style="grid-column: 1 / -1;">
                    <label for="message">Message</label>
                    <textarea id="message">Hello from chat test page</textarea>
                </div>
            </div>
            <div class="row-btns">
                <button type="button" class="secondary" id="sendUserBtn">Send as User</button>
                <button type="button" class="tertiary" id="sendPartnerBtn">Send as Partner</button>
            </div>
        </div>

        <div class="card">
            <h2>5. Legacy public ws-test (optional)</h2>
            <p class="meta">Same as before: public channel <code>ws-test.{suffix}</code>, event <code>backend.test.message</code>. Uses POST <code>/websocket-test/broadcast</code> (CSRF).</p>
            <div class="grid">
                <div>
                    <label for="legacySuffix">Channel suffix</label>
                    <input id="legacySuffix" value="{{ $defaultChannel }}">
                </div>
            </div>
            <div class="row-btns">
                <button type="button" class="warn" id="legacyConnectBtn">Connect legacy public channel</button>
                <button type="button" class="warn" id="legacyBroadcastBtn">Trigger legacy broadcast</button>
            </div>
        </div>

        <div class="card">
            <h2>Event log</h2>
            <div id="log" class="log"></div>
        </div>
    </div>

    <script src="https://js.pusher.com/8.4.0/pusher.min.js"></script>
    <script>
        let pusherInstance = null;
        let chatChannelInstance = null;
        let legacyChannelInstance = null;

        const logEl = document.getElementById('log');
        const connectionStatusEl = document.getElementById('connectionStatus');

        function log(message, data = null) {
            const timestamp = new Date().toLocaleTimeString();
            const entry = [`[${timestamp}] ${message}`];

            if (data !== null) {
                entry.push(typeof data === 'string' ? data : JSON.stringify(data, null, 2));
            }

            logEl.textContent = `${entry.join('\n')}\n\n${logEl.textContent}`;
        }

        function setStatus(message) {
            connectionStatusEl.textContent = message;
        }

        function apiBase() {
            return document.getElementById('apiBase').value.trim().replace(/\/$/, '');
        }

        /** Paste raw token only (no "Bearer "). Removes accidental spaces / line breaks from DB copy-paste. */
        function normalizeApiToken(raw) {
            if (raw == null) return '';
            let t = String(raw).trim();
            t = t.replace(/^bearer\s+/i, '');
            t = t.replace(/\s+/g, '');
            return t;
        }

        function reverbConfig() {
            const scheme = document.getElementById('scheme').value.trim() || 'http';
            const isSecure = scheme === 'https' || scheme === 'wss';

            return {
                appKey: document.getElementById('appKey').value.trim(),
                host: document.getElementById('host').value.trim(),
                port: Number(document.getElementById('port').value.trim()),
                scheme,
                forceTLS: isSecure,
            };
        }

        function tokenForListenAs() {
            const mode = document.getElementById('listenAs').value;
            if (mode === 'partner') {
                return normalizeApiToken(document.getElementById('partnerToken').value);
            }
            return normalizeApiToken(document.getElementById('userToken').value);
        }

        function disconnectPusher() {
            if (chatChannelInstance && pusherInstance) {
                const chatId = document.getElementById('chatId').value.trim();
                if (chatId) {
                    pusherInstance.unsubscribe('private-chat.' + chatId);
                }
            }
            if (legacyChannelInstance && pusherInstance) {
                const suffix = document.getElementById('legacySuffix').value.trim();
                if (suffix) {
                    pusherInstance.unsubscribe('ws-test.' + suffix);
                }
            }
            if (pusherInstance) {
                pusherInstance.disconnect();
            }
            pusherInstance = null;
            chatChannelInstance = null;
            legacyChannelInstance = null;
        }

        function connectChatChannel() {
            const cfg = reverbConfig();
            const chatId = document.getElementById('chatId').value.trim();
            const authToken = tokenForListenAs();

            if (!cfg.appKey || !cfg.host || !cfg.port) {
                setStatus('Fill Reverb app key, host, and port.');
                return;
            }
            if (!chatId) {
                setStatus('Set chat_id first (create-or-get).');
                return;
            }
            if (!authToken) {
                setStatus('Paste the Bearer token for the selected “Listen as” role.');
                return;
            }

            disconnectPusher();

            Pusher.logToConsole = true;
            setStatus('Connecting to Reverb…');

            const base = apiBase();

            pusherInstance = new Pusher(cfg.appKey, {
                wsHost: cfg.host,
                wsPort: cfg.port,
                wssPort: cfg.port,
                forceTLS: cfg.forceTLS,
                enabledTransports: ['ws', 'wss'],
                cluster: 'mt1',
                disableStats: true,
                authEndpoint: base + '/broadcasting/auth',
                auth: {
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json',
                    },
                },
            });

            pusherInstance.connection.bind('connected', () => {
                log('Socket connected (chat test)');
            });

            pusherInstance.connection.bind('error', (err) => {
                log('Socket error', err);
                setStatus('Connection error — see log / browser console.');
            });

            const channelName = 'private-chat.' + chatId;
            chatChannelInstance = pusherInstance.subscribe(channelName);

            chatChannelInstance.bind('pusher:subscription_succeeded', () => {
                setStatus('Subscribed to ' + channelName + ' — listening for message.sent');
                log('Subscribed', { channel: channelName });
            });

            chatChannelInstance.bind('pusher:subscription_error', (status) => {
                log('Subscription error', status);
                setStatus('Subscription failed (403/401). Check token, chat access, and /broadcasting/auth.');
            });

            chatChannelInstance.bind('message.sent', (payload) => {
                log('message.sent (realtime)', payload);
            });
        }

        async function postJson(path, bearerToken, body) {
            const token = normalizeApiToken(bearerToken);
            try {
                const res = await fetch(apiBase() + path, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'Authorization': 'Bearer ' + token,
                    },
                    body: JSON.stringify(body),
                });
                const data = await res.json().catch(() => ({}));
                return { ok: res.ok, status: res.status, data };
            } catch (e) {
                log('Network / CORS error — check API base has :8000 and matches this page host', {
                    message: e.message,
                    tried: apiBase() + path,
                });
                return { ok: false, status: 0, data: { message: e.message } };
            }
        }

        document.getElementById('createChatBtn').addEventListener('click', async () => {
            const userToken = normalizeApiToken(document.getElementById('userToken').value);
            const partnerId = document.getElementById('partnerId').value.trim();
            const jobId = document.getElementById('jobId').value.trim();
            const btn = document.getElementById('createChatBtn');

            if (!apiBase() || !/^https?:\/\//i.test(apiBase())) {
                log('Set API base to full URL, e.g. http://127.0.0.1:8000');
                setStatus('Fix API base URL (include http:// and port).');
                return;
            }

            if (!userToken) {
                log('Need user token (customer only for this endpoint — not partner token)');
                setStatus('Paste user api_token only.');
                return;
            }
            if (!partnerId || !jobId) {
                log('Need partner_id and job_id');
                return;
            }

            btn.disabled = true;
            setStatus('Calling create-or-get…');
            const { ok, status, data } = await postJson('/api/chats/create-or-get', userToken, {
                type: 'user_partner',
                partner_id: Number(partnerId),
                job_id: Number(jobId),
            });
            btn.disabled = false;

            log('create-or-get response', { ok, status, data });

            if (ok && data.success && data.data && data.data.id) {
                document.getElementById('chatId').value = data.data.id;
                setStatus('Chat id ' + data.data.id + ' — connect websocket when ready.');
            } else if (status === 401) {
                setStatus('401 invalid token — token must match users.api_token for the booking owner (no spaces, no duplicate Bearer).');
            }
        });

        document.getElementById('sendUserBtn').addEventListener('click', async () => {
            const userToken = normalizeApiToken(document.getElementById('userToken').value);
            const chatId = document.getElementById('chatId').value.trim();
            const message = document.getElementById('message').value.trim();

            if (!userToken || !chatId) {
                log('Need user token and chat_id');
                return;
            }

            const { ok, status, data } = await postJson('/api/chats/' + chatId + '/messages', userToken, {
                message: message || '.',
                message_type: 'text',
            });

            log('Send as user response', { ok, status, data });
        });

        document.getElementById('sendPartnerBtn').addEventListener('click', async () => {
            const partnerToken = normalizeApiToken(document.getElementById('partnerToken').value);
            const chatId = document.getElementById('chatId').value.trim();
            const message = document.getElementById('message').value.trim();

            if (!partnerToken || !chatId) {
                log('Need partner token and chat_id');
                return;
            }

            const { ok, status, data } = await postJson('/api/partner/chats/' + chatId + '/messages', partnerToken, {
                message: message || '.',
                message_type: 'text',
            });

            log('Send as partner response', { ok, status, data });
        });

        document.getElementById('connectButton').addEventListener('click', connectChatChannel);

        /* -------- Legacy ws-test -------- */

        function connectLegacyPublic() {
            const cfg = reverbConfig();
            const suffix = document.getElementById('legacySuffix').value.trim();

            if (!cfg.appKey || !cfg.host || !cfg.port || !suffix) {
                log('Legacy: fill key, host, port, suffix');
                return;
            }

            disconnectPusher();

            Pusher.logToConsole = true;
            pusherInstance = new Pusher(cfg.appKey, {
                wsHost: cfg.host,
                wsPort: cfg.port,
                wssPort: cfg.port,
                forceTLS: cfg.forceTLS,
                enabledTransports: ['ws', 'wss'],
                cluster: 'mt1',
                disableStats: true,
            });

            legacyChannelInstance = pusherInstance.subscribe('ws-test.' + suffix);
            legacyChannelInstance.bind('backend.test.message', (e) => {
                log('legacy backend.test.message', e);
            });
            legacyChannelInstance.bind('pusher:subscription_succeeded', () => {
                log('Legacy subscribed', 'ws-test.' + suffix);
            });

            setStatus('Legacy public channel ws-test.' + suffix);
        }

        document.getElementById('legacyConnectBtn').addEventListener('click', connectLegacyPublic);

        document.getElementById('legacyBroadcastBtn').addEventListener('click', async () => {
            const suffix = document.getElementById('legacySuffix').value.trim();
            const message = document.getElementById('message').value.trim();

            try {
                const response = await fetch('{{ route('websocket-test.broadcast') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({
                        channel: suffix,
                        message: message || 'test',
                    }),
                });
                const data = await response.json();
                log('Legacy broadcast response', data);
            } catch (e) {
                log('Legacy broadcast error', { message: e.message });
            }
        });

        log('Load complete. 1) User token + partner_id + job_id → Create chat. 2) Connect & subscribe. 3) Send as user/partner — other role should see message.sent in log.');
    </script>
</body>
</html>
