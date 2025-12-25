-- Webhooks table
CREATE TABLE IF NOT EXISTS webhooks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    url TEXT NOT NULL,
    method TEXT DEFAULT 'POST' CHECK(method IN ('GET', 'POST', 'PUT', 'PATCH')),
    headers TEXT DEFAULT '{}',  -- JSON format
    payload_template TEXT DEFAULT '{}',  -- JSON template with placeholders
    secret_key TEXT,  -- For HMAC signature
    is_active INTEGER DEFAULT 1,
    retry_count INTEGER DEFAULT 3,
    timeout INTEGER DEFAULT 30,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Webhook event triggers (which events trigger which webhooks)
CREATE TABLE IF NOT EXISTS webhook_triggers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    webhook_id INTEGER NOT NULL,
    event_type TEXT NOT NULL,  -- TimeLog_v2, AdminLog_v2, KeepAlive, DeviceOnline, DeviceOffline
    filter_conditions TEXT DEFAULT '{}',  -- JSON conditions (e.g., {"action": "CheckIn"})
    is_active INTEGER DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (webhook_id) REFERENCES webhooks(id) ON DELETE CASCADE
);

-- Webhook execution logs
CREATE TABLE IF NOT EXISTS webhook_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    webhook_id INTEGER NOT NULL,
    trigger_id INTEGER,
    event_type TEXT NOT NULL,
    event_data TEXT,  -- JSON of the event that triggered it
    request_url TEXT,
    request_method TEXT,
    request_headers TEXT,
    request_body TEXT,
    response_status INTEGER,
    response_body TEXT,
    execution_time_ms INTEGER,
    success INTEGER DEFAULT 0,
    error_message TEXT,
    retry_attempt INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (webhook_id) REFERENCES webhooks(id) ON DELETE CASCADE
);

-- Device events storage (optional, for history)
CREATE TABLE IF NOT EXISTS device_events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    device_sn TEXT NOT NULL,
    event_type TEXT NOT NULL,
    event_data TEXT,  -- JSON
    user_id TEXT,
    log_id INTEGER,
    event_time DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Indexes for performance
CREATE INDEX IF NOT EXISTS idx_webhook_triggers_event ON webhook_triggers(event_type, is_active);
CREATE INDEX IF NOT EXISTS idx_webhook_logs_webhook ON webhook_logs(webhook_id, created_at);
CREATE INDEX IF NOT EXISTS idx_device_events_sn ON device_events(device_sn, created_at);
CREATE INDEX IF NOT EXISTS idx_device_events_type ON device_events(event_type, created_at);
