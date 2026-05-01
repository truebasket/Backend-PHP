<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pronto Websocket Test</title>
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

        input, textarea, button {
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

        button:disabled {
            opacity: 0.6;
            cursor: wait;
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
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>Pronto Websocket Backend Test</h1>
            <p class="meta">
                Use this page to verify that your Laravel backend can broadcast and that the browser can receive websocket events.
                This test uses a public channel named <code>ws-test.{channel}</code> and a test event named <code>backend.test.message</code>.
            </p>
        </div>

        <div class="card">
            <h2>Connection Settings</h2>
            <div class="grid">
                <div>
                    <label for="appKey">App Key</label>
                    <input id="appKey" value="{{ $wsConfig['app_key'] }}">
                </div>
                <div>
                    <label for="host">Host</label>
                    <input id="host" value="{{ $wsConfig['host'] }}">
                </div>
                <div>
                    <label for="port">Port</label>
                    <input id="port" value="{{ $wsConfig['port'] }}">
                </div>
                <div>
                    <label for="scheme">Scheme</label>
                    <input id="scheme" value="{{ $wsConfig['scheme'] }}">
                </div>
                <div>
                    <label for="channel">Channel Suffix</label>
                    <input id="channel" value="{{ $defaultChannel }}">
                </div>
            </div>

            <div style="margin-top: 12px;">
                <button id="connectButton" type="button">Connect And Subscribe</button>
            </div>
            <div id="connectionStatus" class="status">Not connected yet.</div>
        </div>

        <div class="card">
            <h2>Trigger Backend Broadcast</h2>
            <div class="grid">
                <div style="grid-column: 1 / -1;">
                    <label for="message">Message</label>
                    <textarea id="message">Hello from Laravel websocket backend test</textarea>
                </div>
            </div>
            <div style="margin-top: 12px;">
                <button id="sendButton" class="secondary" type="button">Send Test Event From Backend</button>
            </div>
        </div>

        <div class="card">
            <h2>Event Log</h2>
            <div id="log" class="log"></div>
        </div>
    </div>

    <script src="https://js.pusher.com/8.4.0/pusher.min.js"></script>
    <script>
        let pusherInstance = null;
        let channelInstance = null;

        const logEl = document.getElementById('log');
        const connectionStatusEl = document.getElementById('connectionStatus');
        const connectButton = document.getElementById('connectButton');
        const sendButton = document.getElementById('sendButton');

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

        function getConfig() {
            const scheme = document.getElementById('scheme').value.trim() || 'http';
            const isSecure = scheme === 'https' || scheme === 'wss';

            return {
                appKey: document.getElementById('appKey').value.trim(),
                host: document.getElementById('host').value.trim(),
                port: Number(document.getElementById('port').value.trim()),
                scheme,
                forceTLS: isSecure,
                encrypted: isSecure,
                channelSuffix: document.getElementById('channel').value.trim(),
            };
        }

        function subscribe() {
            const config = getConfig();

            if (!config.appKey || !config.host || !config.port || !config.channelSuffix) {
                setStatus('Please fill app key, host, port, and channel suffix first.');
                return;
            }

            if (channelInstance) {
                pusherInstance.unsubscribe(`ws-test.${config.channelSuffix}`);
            }

            if (pusherInstance) {
                pusherInstance.disconnect();
            }

            log('Connecting with config', config);
            setStatus('Connecting...');

            Pusher.logToConsole = true;

            pusherInstance = new Pusher(config.appKey, {
                wsHost: config.host,
                wsPort: config.port,
                wssPort: config.port,
                forceTLS: config.forceTLS,
                enabledTransports: ['ws', 'wss'],
                cluster: 'mt1',
                disableStats: true,
            });

            pusherInstance.connection.bind('connected', () => {
                setStatus(`Connected. Subscribing to ws-test.${config.channelSuffix}`);
                log('Socket connected successfully');
            });

            pusherInstance.connection.bind('error', (error) => {
                setStatus('Connection error. Check browser console and server logs.');
                log('Socket connection error', error);
            });

            pusherInstance.connection.bind('state_change', (states) => {
                log('Connection state changed', states);
            });

            channelInstance = pusherInstance.subscribe(`ws-test.${config.channelSuffix}`);

            channelInstance.bind('pusher:subscription_succeeded', () => {
                setStatus(`Subscribed to ws-test.${config.channelSuffix}`);
                log(`Subscribed to public channel ws-test.${config.channelSuffix}`);
            });

            channelInstance.bind('backend.test.message', (event) => {
                log('Received backend.test.message event', event);
            });
        }

        async function sendTestEvent() {
            const config = getConfig();
            const message = document.getElementById('message').value.trim();

            if (!config.channelSuffix) {
                setStatus('Channel suffix is required before sending a test event.');
                return;
            }

            sendButton.disabled = true;

            try {
                const response = await fetch('{{ route('websocket-test.broadcast') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({
                        channel: config.channelSuffix,
                        message: message || 'Empty message',
                    }),
                });

                const data = await response.json();
                log('Broadcast trigger response', data);

                if (!response.ok) {
                    setStatus('Broadcast request failed. See log below.');
                    return;
                }

                setStatus(`Broadcast sent to ws-test.${config.channelSuffix}`);
            } catch (error) {
                log('Broadcast request error', {
                    message: error.message,
                });
                setStatus('Broadcast request failed before reaching backend.');
            } finally {
                sendButton.disabled = false;
            }
        }

        connectButton.addEventListener('click', subscribe);
        sendButton.addEventListener('click', sendTestEvent);

        log('Test page loaded. Click "Connect And Subscribe" first.');
    </script>
</body>
</html>
