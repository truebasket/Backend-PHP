# Laravel Reverb WebSocket Server Setup & Deployment Guide

Complete guide to set up and run the Laravel Reverb WebSocket server for real-time chat functionality.

---

## What is Laravel Reverb?

**Laravel Reverb** is Laravel's official, first-party WebSocket server. It provides real-time features with:
- ✅ Easy installation and configuration
- ✅ Supports Laravel 11+
- ✅ Built-in authentication
- ✅ Horizontal scaling with Redis
- ✅ Zero external dependencies (compared to Pusher)

---

## Quick Start (Development)

### 1. Prerequisites

Ensure you have:
- PHP 8.2+
- Laravel 12.0+
- Composer
- Node.js & npm (optional, for Vite frontend)

### 2. Installation Status

✅ **Laravel Reverb is already installed and configured**

Verify installation:
```bash
composer show laravel/reverb
```

Output should show: `laravel/reverb v1.10.0`

### 3. Environment Configuration

The `.env` file has been automatically configured with:

```env
BROADCAST_CONNECTION=reverb

REVERB_APP_ID=925043
REVERB_APP_KEY=wtavjyaix5afoalnp2bq
REVERB_APP_SECRET=qynyvcxavryvkufzj0ib
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http

VITE_REVERB_APP_KEY=${REVERB_APP_KEY}
VITE_REVERB_HOST=${REVERB_HOST}
VITE_REVERB_PORT=${REVERB_PORT}
VITE_REVERB_SCHEME=${REVERB_SCHEME}
```

### 4. Start the WebSocket Server

**Option A: Single Command**
```bash
php artisan reverb:start
```

**Option B: With Port Specification**
```bash
php artisan reverb:start --port=8080
```

**Option C: With Host Binding**
```bash
php artisan reverb:start --host=0.0.0.0 --port=8080
```

**Option D: Debug Mode**
```bash
php artisan reverb:start --debug
```

The server will output:
```
  INFO  Starting Reverb server.

  ✓ Reverb server running on ws://localhost:8080
```

---

## Running Multiple Processes

### Using Windows PowerShell (Multiple Terminals)

**Terminal 1 - Laravel API Server:**
```powershell
php artisan serve
```

**Terminal 2 - Reverb WebSocket Server:**
```powershell
php artisan reverb:start --host=0.0.0.0 --port=8080
```

**Terminal 3 - Queue Worker (Optional):**
```powershell
php artisan queue:work
```

### Using Docker (Recommended)

Create `docker-compose.yml`:

```yaml
version: '3.8'

services:
  php:
    image: php:8.2-fpm
    volumes:
      - .:/app
    working_dir: /app

  webserver:
    image: nginx:latest
    ports:
      - "8000:80"
    volumes:
      - .:/app
      - ./nginx.conf:/etc/nginx/nginx.conf
    depends_on:
      - php

  reverb:
    image: php:8.2-cli
    volumes:
      - .:/app
    working_dir: /app
    command: php artisan reverb:start --host=0.0.0.0 --port=8080
    ports:
      - "8080:8080"
    depends_on:
      - php
    environment:
      - REVERB_HOST=0.0.0.0
      - REVERB_PORT=8080

  mysql:
    image: mysql:8.0
    environment:
      MYSQL_DATABASE: pronto
      MYSQL_ROOT_PASSWORD: root
    ports:
      - "3306:3306"
    volumes:
      - mysql_data:/var/lib/mysql

  redis:
    image: redis:latest
    ports:
      - "6379:6379"

volumes:
  mysql_data:
```

Run all services:
```bash
docker-compose up -d
```

---

## Configuration for Different Environments

### Development Environment

`.env`:
```env
BROADCAST_CONNECTION=reverb
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http
REVERB_SCALING_ENABLED=false
```

Start server:
```bash
php artisan reverb:start --debug
```

### Staging Environment

`.env`:
```env
BROADCAST_CONNECTION=reverb
REVERB_HOST=staging.example.com
REVERB_PORT=443
REVERB_SCHEME=https
REVERB_SCALING_ENABLED=true
REDIS_HOST=staging-redis.example.com
```

Generate SSL certificate:
```bash
php artisan reverb:install --addOption=--tls
```

### Production Environment

`.env`:
```env
BROADCAST_CONNECTION=reverb
REVERB_HOST=ws.pronto.com
REVERB_PORT=443
REVERB_SCHEME=https
REVERB_SCALING_ENABLED=true
REDIS_HOST=production-redis.example.com
REDIS_PASSWORD=secure_password
REVERB_MAX_REQUEST_SIZE=16000
```

---

## Horizontal Scaling with Redis

For multiple Reverb server instances, configure Redis scaling:

### 1. Install Redis

**Windows:**
```bash
# Using Chocolatey
choco install redis-64
# or
# Download from: https://github.com/microsoftarchive/redis/releases
```

**macOS:**
```bash
brew install redis
```

**Linux:**
```bash
sudo apt-get install redis-server
```

### 2. Enable Scaling in `.env`

```env
REVERB_SCALING_ENABLED=true
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=null
REDIS_DATABASE=0
```

### 3. Start Multiple Reverb Instances

**Terminal 1:**
```bash
php artisan reverb:start --port=8080
```

**Terminal 2:**
```bash
php artisan reverb:start --port=8081
```

**Terminal 3:**
```bash
php artisan reverb:start --port=8082
```

### 4. Load Balancer (Nginx)

Create `nginx-websocket.conf`:

```nginx
upstream reverb {
    least_conn;
    server 127.0.0.1:8080;
    server 127.0.0.1:8081;
    server 127.0.0.1:8082;
}

server {
    listen 8443 ssl http2;
    server_name ws.pronto.com;

    ssl_certificate /path/to/cert.pem;
    ssl_certificate_key /path/to/key.pem;

    location / {
        proxy_pass http://reverb;
        proxy_http_version 1.1;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "upgrade";
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_read_timeout 86400;
    }
}
```

---

## SSL/TLS Configuration

For HTTPS WebSocket connections (production):

### 1. Generate Certificate

```bash
# Using certbot with Let's Encrypt
sudo certbot certonly --standalone -d ws.pronto.com
```

### 2. Configure Reverb for TLS

`.env`:
```env
REVERB_SCHEME=https
REVERB_PORT=443
```

`config/reverb.php`:
```php
'servers' => [
    'reverb' => [
        'host' => env('REVERB_SERVER_HOST', '0.0.0.0'),
        'port' => env('REVERB_SERVER_PORT', 8080),
        'options' => [
            'tls' => [
                'local_cert' => '/path/to/cert.pem',
                'local_pk' => '/path/to/key.pem',
                'passphrase' => env('REVERB_TLS_PASSPHRASE'),
            ],
        ],
    ],
],
```

### 3. Update Client Configuration

Flutter `.env`:
```
WS_SCHEME=wss
WS_HOST=ws.pronto.com
WS_PORT=443
```

---

## Monitoring & Debugging

### Enable Debug Mode

```bash
php artisan reverb:start --debug
```

Output will show:
```
[2026-04-22 12:00:00] DEBUG: Connection established
[2026-04-22 12:00:01] DEBUG: Message received on channel: chat.1
[2026-04-22 12:00:02] DEBUG: Broadcasting event: SendMessageEvent
```

### Monitor Connections

Create `routes/web.php` endpoint (optional):

```php
Route::get('/reverb/status', function () {
    return response()->json([
        'status' => 'running',
        'connections' => cache('reverb:connections', 0),
        'messages_sent' => cache('reverb:messages_sent', 0),
    ]);
});
```

### Check Process Status

**Windows:**
```powershell
Get-Process | Where-Object {$_.ProcessName -like "*php*"}
netstat -ano | findstr :8080
```

**Linux/macOS:**
```bash
ps aux | grep "reverb:start"
lsof -i :8080
```

---

## Troubleshooting

### Issue: Port 8080 Already in Use

**Solution:**
```bash
# Find process using port 8080
lsof -i :8080

# Kill the process
kill -9 <PID>

# Or use different port
php artisan reverb:start --port=9090
```

### Issue: Connection Refused

**Check:**
1. Is Reverb server running?
   ```bash
   php artisan reverb:start
   ```

2. Is firewall blocking port 8080?
   ```bash
   # Windows Firewall
   netsh advfirewall firewall add rule name="Reverb WebSocket" dir=in action=allow protocol=tcp localport=8080
   ```

3. Verify client connection URL:
   ```dart
   // Flutter: Should be ws://localhost:8080
   // Not: http://localhost:8080
   ```

### Issue: Real-Time Messages Not Arriving

**Check:**
1. Channel name matches:
   ```php
   // Backend: 'chat.123'
   echo.private('chat.123')
   ```

2. Event is being broadcasted:
   ```php
   broadcast(new SendMessageEvent($message))->toOthers();
   ```

3. User is authenticated:
   ```php
   // In routes/channels.php
   Broadcast::private('chat.{chatId}', function ($user, $chatId) {
       return true; // or your authorization logic
   });
   ```

### Issue: High Memory Usage

**Solution:**
1. Enable scaling with Redis (for distributed load)
2. Set `REVERB_MAX_REQUEST_SIZE`:
   ```env
   REVERB_MAX_REQUEST_SIZE=10000
   ```

3. Monitor active connections:
   ```bash
   php artisan reverb:status
   ```

---

## Performance Optimization

### 1. Connection Pooling

In `config/reverb.php`:

```php
'servers' => [
    'reverb' => [
        'options' => [
            'pool_size' => 100,
            'max_connections' => 10000,
        ],
    ],
],
```

### 2. Message Batching

Instead of broadcasting every message:

```php
// Bad ❌
foreach ($messages as $message) {
    broadcast(new SendMessageEvent($message));
}

// Good ✅
broadcast(new SendMultipleMessagesEvent($messages));
```

### 3. Redis Caching

Enable Redis for scaling:

```env
REVERB_SCALING_ENABLED=true
CACHE_DRIVER=redis
SESSION_DRIVER=redis
```

---

## Deployment Checklist

Development:
- [ ] Laravel Reverb installed
- [ ] `.env` configured
- [ ] `php artisan reverb:start` runs without errors
- [ ] Local WebSocket client connects
- [ ] Messages broadcast in real-time

Staging:
- [ ] Redis installed and running
- [ ] Scaling enabled
- [ ] SSL certificate configured
- [ ] Load balancer setup
- [ ] Monitoring enabled
- [ ] Rate limiting configured

Production:
- [ ] Multiple Reverb instances running (3+)
- [ ] Load balancer active
- [ ] SSL/TLS certificates installed
- [ ] Redis cluster configured
- [ ] Auto-restart on failure (systemd/supervisor)
- [ ] Monitoring & alerting enabled
- [ ] Logs centralized (ELK/Datadog)
- [ ] Backup strategy for configuration

---

## Systemd Service (Linux)

Create `/etc/systemd/system/reverb.service`:

```ini
[Unit]
Description=Laravel Reverb WebSocket Server
After=network.target

[Service]
Type=simple
ExecStart=/usr/bin/php /var/www/pronto/artisan reverb:start --host=0.0.0.0 --port=8080
Restart=always
RestartSec=10
User=www-data
WorkingDirectory=/var/www/pronto
StandardOutput=journal
StandardError=journal

[Install]
WantedBy=multi-user.target
```

Enable and start:

```bash
sudo systemctl daemon-reload
sudo systemctl enable reverb
sudo systemctl start reverb
sudo systemctl status reverb
```

---

## Supervisor Configuration (Linux)

Create `/etc/supervisor/conf.d/reverb.conf`:

```ini
[program:reverb]
process_name=%(program_name)s
command=/usr/bin/php /var/www/pronto/artisan reverb:start --host=0.0.0.0 --port=8080
autostart=true
autorestart=true
numprocs=1
redirect_stderr=true
stdout_logfile=/var/log/reverb.log
startretries=3
startsecs=1
user=www-data
```

Apply:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start reverb
```

---

## Testing WebSocket Connection

### Using WebSocket CLI

```bash
# Install wscat
npm install -g wscat

# Connect to Reverb
wscat -c ws://localhost:8080
```

### Using Laravel Tinker

```bash
php artisan tinker

# Send a test event
Event::dispatch(new \App\Events\SendMessageEvent($message));
```

### Using cURL with WebSocket upgrade

```bash
curl -i -N -H "Connection: Upgrade" -H "Upgrade: websocket" http://localhost:8080/
```

---

## Client Integration

### Flutter

Update `REVERB_HOST` to your server:

```dart
// lib/config/app_config.dart
static const String wsBaseUrl = 'ws://192.168.x.x:8080';
```

### JavaScript (React/Vue)

```javascript
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const echo = new Echo({
    broadcaster: 'pusher',
    client: Pusher,
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT,
    wssPort: import.meta.env.VITE_REVERB_PORT,
    scheme: import.meta.env.VITE_REVERB_SCHEME,
    enabledTransports: ['ws', 'wss'],
});

echo.private(`chat.${chatId}`).listen('.SendMessageEvent', (e) => {
    console.log('Message received:', e.message);
});
```

---

## Further Reading

- [Laravel Reverb Documentation](https://laravel.com/docs/reverb)
- [Broadcasting Documentation](https://laravel.com/docs/broadcasting)
- [WebSocket Protocol](https://tools.ietf.org/html/rfc6455)

---

## Support & Issues

For issues:
1. Check Laravel Reverb logs: `storage/logs/laravel.log`
2. Enable debug mode: `php artisan reverb:start --debug`
3. Check port availability: `netstat -ano | findstr :8080`
4. Verify network connectivity: `ping <reverb-host>`
5. Test with wscat or similar tool

---

## Production Ready Startup Script

Create `start-server.sh`:

```bash
#!/bin/bash

# Start Laravel Reverb WebSocket Server
echo "Starting Laravel Reverb WebSocket Server..."
php artisan reverb:start --host=0.0.0.0 --port=8080 &
REVERB_PID=$!

echo "Reverb WebSocket Server started with PID: $REVERB_PID"

# Trap Ctrl+C to gracefully shutdown
trap "kill $REVERB_PID; exit" INT TERM

# Wait for process
wait $REVERB_PID
```

On Windows, create `start-server.ps1`:

```powershell
Write-Host "Starting Laravel Reverb WebSocket Server..."
php artisan reverb:start --host=0.0.0.0 --port=8080
```

---

**Your Pronto Chat System is now fully real-time enabled with Laravel Reverb!** 🚀
