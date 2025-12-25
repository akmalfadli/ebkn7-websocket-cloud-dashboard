# WebSocket SDK for PHP

A PHP-based WebSocket server for managing attendance and access control devices (ZKTeco and compatible). Features real-time device communication, event handling, webhook integrations, and a modern Vue.js admin interface.

## Features

- **Real-time Device Communication** - WebSocket-based bidirectional communication with IoT devices
- **Device Management** - Register, monitor, and control multiple devices
- **User Management** - CRUD operations for device users (fingerprint, card, password enrollment)
- **Time Logs** - Retrieve and manage attendance records
- **Event System** - Real-time event notifications (TimeLog, AdminLog, KeepAlive)
- **Webhook Integration** - Configurable webhooks with retry logic, HMAC signatures, and logging
- **Modern Web UI** - Vue 3 + Tailwind CSS admin dashboard

## Requirements

- PHP 8.0+
- Composer
- Node.js 18+ (for frontend)
- SQLite3 PHP extension
- pcntl PHP extension (for async webhooks)

## Installation

### 1. Clone and Install Dependencies

```bash
# Install PHP dependencies
composer install

# Install frontend dependencies (optional)
cd frontend
npm install
```

### 2. Configuration

Edit `config.inc.php`:

```php
<?php
$Port = 8080;      // WebSocket server port
$Use_WSS = 0;      // Set to 1 for WSS (requires SSL certificates)
```

For WSS, place your certificates as `server.pem` and `server.key` in the project root.

### 3. Start the WebSocket Server

```bash
php ws_server.php start

# Or run in daemon mode
php ws_server.php start -d

# Stop server
php ws_server.php stop

# Restart server
php ws_server.php restart
```

### 4. Start the Web Interface

**Option A: Legacy PHP Interface**
```bash
php -S localhost:8000 -t wwwroot
```

**Option B: Modern Vue.js Interface**
```bash
cd frontend
npm run dev
```

## Architecture

```
├── ws_server.php          # Main WebSocket server (Workerman)
├── ws_connection.php      # Connection management
├── ws_dev_event.php       # Device event handling
├── WebhookManager.php     # Webhook system
├── config.inc.php         # Server configuration
├── database/
│   └── init.sql           # SQLite schema
├── frontend/              # Vue.js admin dashboard
│   ├── src/
│   │   ├── views/         # Page components
│   │   ├── composables/   # useWebSocket.js
│   │   └── stores/        # Pinia stores
└── wwwroot/               # Legacy PHP web interface
```

## WebSocket Protocol

The server uses XML-based messaging:

### Device Registration
```xml
<Message>
  <Request>Register</Request>
  <DeviceSerialNo>ABC123</DeviceSerialNo>
  <CloudId>cloud-id</CloudId>
</Message>
```

### Browser Commands
```xml
<Message>
  <Request>browserGetOnlineDevices</Request>
</Message>
```

### Relay Commands to Device
```xml
<RelayMessage>
  <Session>device-session-id</Session>
  <Message>
    <Request>GetDeviceInfo</Request>
    <ParamName>~SerialNumber</ParamName>
  </Message>
</RelayMessage>
```

## Event Types

| Event | Description |
|-------|-------------|
| `TimeLog_v2` | Attendance clock-in/out records |
| `AdminLog_v2` | User management actions (enroll, delete) |
| `KeepAlive` | Device heartbeat |
| `DeviceOnline` | Device connected |
| `DeviceOffline` | Device disconnected |

## Webhooks

Configure webhooks via the web UI or WebSocket API to receive HTTP callbacks on device events.

**Features:**
- Custom payload templates with `{{placeholders}}`
- HMAC-SHA256 signatures (`X-Webhook-Signature` header)
- Configurable retry with exponential backoff
- Execution logging

**Available Placeholders:**
`device_sn`, `event`, `time`, `user_id`, `action`, `attend_stat`, `log_id`, `admin_id`, `job_code`, `photo`, `latitude`, `longitude`

## API Reference

### Browser Requests

| Request | Description |
|---------|-------------|
| `browserGetOnlineDevices` | List all connected devices |
| `browserGetDeviceEvents` | Get recent device events |
| `browserClearAllDeviceEvents` | Clear event buffer |
| `browserGetWebhooks` | List configured webhooks |
| `browserCreateWebhook` | Create new webhook |
| `browserUpdateWebhook` | Update webhook |
| `browserDeleteWebhook` | Delete webhook |
| `browserTestWebhook` | Test webhook delivery |
| `browserGetWebhookLogs` | Get webhook execution logs |

### Device Relay Commands

| Command | Description |
|---------|-------------|
| `GetDeviceInfo` | Get device parameter |
| `GetDeviceInfoAll` | Get all device info |
| `SetTime` | Sync device time |
| `EnableDevice` | Enable/disable device |
| `GetUserData` | Get user by ID |
| `SetUserData` | Create/update/delete user |
| `GetFirstGlog` / `GetNextGlog` | Paginate time logs |
| `LockControl` | Control door lock |

## Database Schema

SQLite database (`database/webhooks.db`) stores:
- `webhooks` - Webhook configurations
- `webhook_triggers` - Event-to-webhook mappings
- `webhook_logs` - Execution history
- `device_events` - Event archive

## License

MIT License
