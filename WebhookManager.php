<?php

class WebhookManager
{
    private static $instance = null;
    private $db = null;
    private $dbPath;

    private function __construct()
    {
        $this->dbPath = __DIR__ . '/database/webhooks.db';
        $this->initDatabase();
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function initDatabase()
    {
        $dbDir = dirname($this->dbPath);
        if (!is_dir($dbDir)) {
            mkdir($dbDir, 0755, true);
        }

        $this->db = new SQLite3($this->dbPath);
        $this->db->enableExceptions(true);

        // Initialize schema
        $schema = file_get_contents(__DIR__ . '/database/init.sql');
        $this->db->exec($schema);
    }

    // ==================== WEBHOOK CRUD ====================

    public function createWebhook($data)
    {
        $stmt = $this->db->prepare('
            INSERT INTO webhooks (name, url, method, headers, payload_template, secret_key, is_active, retry_count, timeout)
            VALUES (:name, :url, :method, :headers, :payload_template, :secret_key, :is_active, :retry_count, :timeout)
        ');

        $stmt->bindValue(':name', $data['name'], SQLITE3_TEXT);
        $stmt->bindValue(':url', $data['url'], SQLITE3_TEXT);
        $stmt->bindValue(':method', $data['method'] ?? 'POST', SQLITE3_TEXT);
        $stmt->bindValue(':headers', json_encode($data['headers'] ?? []), SQLITE3_TEXT);
        $stmt->bindValue(':payload_template', json_encode($data['payload_template'] ?? []), SQLITE3_TEXT);
        $stmt->bindValue(':secret_key', $data['secret_key'] ?? null, SQLITE3_TEXT);
        $stmt->bindValue(':is_active', $data['is_active'] ?? 1, SQLITE3_INTEGER);
        $stmt->bindValue(':retry_count', $data['retry_count'] ?? 3, SQLITE3_INTEGER);
        $stmt->bindValue(':timeout', $data['timeout'] ?? 30, SQLITE3_INTEGER);

        $stmt->execute();
        return $this->db->lastInsertRowID();
    }

    public function updateWebhook($id, $data)
    {
        $fields = [];
        $params = [':id' => $id];

        foreach (['name', 'url', 'method', 'secret_key', 'is_active', 'retry_count', 'timeout'] as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }

        if (isset($data['headers'])) {
            $fields[] = "headers = :headers";
            $params[':headers'] = json_encode($data['headers']);
        }

        if (isset($data['payload_template'])) {
            $fields[] = "payload_template = :payload_template";
            $params[':payload_template'] = json_encode($data['payload_template']);
        }

        $fields[] = "updated_at = CURRENT_TIMESTAMP";

        $sql = "UPDATE webhooks SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        return $stmt->execute();
    }

    public function deleteWebhook($id)
    {
        $stmt = $this->db->prepare('DELETE FROM webhooks WHERE id = :id');
        $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
        return $stmt->execute();
    }

    public function getWebhook($id)
    {
        $stmt = $this->db->prepare('SELECT * FROM webhooks WHERE id = :id');
        $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
        $result = $stmt->execute();
        $row = $result->fetchArray(SQLITE3_ASSOC);

        if ($row) {
            $row['headers'] = json_decode($row['headers'], true);
            $row['payload_template'] = json_decode($row['payload_template'], true);
        }

        return $row;
    }

    public function getAllWebhooks()
    {
        $result = $this->db->query('SELECT * FROM webhooks ORDER BY created_at DESC');
        $webhooks = [];

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $row['headers'] = json_decode($row['headers'], true);
            $row['payload_template'] = json_decode($row['payload_template'], true);
            $webhooks[] = $row;
        }

        return $webhooks;
    }

    // ==================== TRIGGER CRUD ====================

    public function createTrigger($webhookId, $eventType, $filterConditions = [])
    {
        $stmt = $this->db->prepare('
            INSERT INTO webhook_triggers (webhook_id, event_type, filter_conditions, is_active)
            VALUES (:webhook_id, :event_type, :filter_conditions, 1)
        ');

        $stmt->bindValue(':webhook_id', $webhookId, SQLITE3_INTEGER);
        $stmt->bindValue(':event_type', $eventType, SQLITE3_TEXT);
        $stmt->bindValue(':filter_conditions', json_encode($filterConditions), SQLITE3_TEXT);

        $stmt->execute();
        return $this->db->lastInsertRowID();
    }

    public function deleteTrigger($id)
    {
        $stmt = $this->db->prepare('DELETE FROM webhook_triggers WHERE id = :id');
        $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
        return $stmt->execute();
    }

    public function getTriggersByWebhook($webhookId)
    {
        $stmt = $this->db->prepare('SELECT * FROM webhook_triggers WHERE webhook_id = :webhook_id');
        $stmt->bindValue(':webhook_id', $webhookId, SQLITE3_INTEGER);
        $result = $stmt->execute();

        $triggers = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $row['filter_conditions'] = json_decode($row['filter_conditions'], true);
            $triggers[] = $row;
        }

        return $triggers;
    }

    public function getActiveTriggersByEvent($eventType)
    {
        $stmt = $this->db->prepare('
            SELECT t.*, w.* 
            FROM webhook_triggers t
            JOIN webhooks w ON t.webhook_id = w.id
            WHERE t.event_type = :event_type 
            AND t.is_active = 1 
            AND w.is_active = 1
        ');
        $stmt->bindValue(':event_type', $eventType, SQLITE3_TEXT);
        $result = $stmt->execute();

        $triggers = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $row['headers'] = json_decode($row['headers'], true);
            $row['payload_template'] = json_decode($row['payload_template'], true);
            $row['filter_conditions'] = json_decode($row['filter_conditions'], true);
            $triggers[] = $row;
        }

        return $triggers;
    }

    // ==================== EVENT EXECUTION ====================

    public function triggerEvent($eventType, $eventData)
    {
        $triggers = $this->getActiveTriggersByEvent($eventType);

        foreach ($triggers as $trigger) {
            // Check filter conditions
            if (!$this->matchesFilter($eventData, $trigger['filter_conditions'])) {
                continue;
            }

            // Execute webhook asynchronously (non-blocking)
            $this->executeWebhookAsync($trigger, $eventType, $eventData);
        }

        // Store event in database
        $this->storeEvent($eventType, $eventData);
    }

    private function matchesFilter($eventData, $conditions)
    {
        if (empty($conditions)) {
            return true;
        }

        foreach ($conditions as $field => $expectedValue) {
            $actualValue = $eventData[$field] ?? null;

            if (is_array($expectedValue)) {
                if (!in_array($actualValue, $expectedValue)) {
                    return false;
                }
            } else {
                if ($actualValue != $expectedValue) {
                    return false;
                }
            }
        }

        return true;
    }

    private function executeWebhookAsync($webhook, $eventType, $eventData)
    {
        // Fork process for non-blocking execution (Workerman compatible)
        $pid = pcntl_fork();

        if ($pid == -1) {
            // Fork failed, execute synchronously
            $this->executeWebhook($webhook, $eventType, $eventData);
        } elseif ($pid == 0) {
            // Child process
            $this->executeWebhook($webhook, $eventType, $eventData);
            exit(0);
        }
        // Parent continues immediately
    }

    public function executeWebhook($webhook, $eventType, $eventData, $retryAttempt = 0)
    {
        $startTime = microtime(true);

        // Build payload from template
        $payload = $this->buildPayload($webhook['payload_template'], $eventType, $eventData);

        // Build headers
        $headers = $webhook['headers'] ?? [];
        $headers['Content-Type'] = $headers['Content-Type'] ?? 'application/json';

        // Add signature if secret key is set
        if (!empty($webhook['secret_key'])) {
            $signature = hash_hmac('sha256', json_encode($payload), $webhook['secret_key']);
            $headers['X-Webhook-Signature'] = $signature;
        }

        $headers['X-Event-Type'] = $eventType;
        $headers['X-Timestamp'] = time();

        // Execute HTTP request
        $result = $this->sendHttpRequest(
            $webhook['url'],
            $webhook['method'],
            $headers,
            $payload,
            $webhook['timeout']
        );

        $executionTime = (int)((microtime(true) - $startTime) * 1000);

        // Log the execution
        $this->logWebhookExecution(
            $webhook['webhook_id'] ?? $webhook['id'],
            $webhook['id'] ?? null,
            $eventType,
            $eventData,
            $webhook['url'],
            $webhook['method'],
            $headers,
            $payload,
            $result['status'],
            $result['body'],
            $executionTime,
            $result['success'],
            $result['error'],
            $retryAttempt
        );

        // Retry on failure
        if (!$result['success'] && $retryAttempt < ($webhook['retry_count'] ?? 3)) {
            sleep(pow(2, $retryAttempt)); // Exponential backoff
            $this->executeWebhook($webhook, $eventType, $eventData, $retryAttempt + 1);
        }

        return $result;
    }

    private function buildPayload($template, $eventType, $eventData)
    {
        if (empty($template)) {
            return [
                'event' => $eventType,
                'timestamp' => date('c'),
                'data' => $eventData
            ];
        }

        // Replace placeholders in template
        $payload = $template;
        $replacements = array_merge($eventData, [
            'event_type' => $eventType,
            'timestamp' => date('c'),
            'unix_timestamp' => time()
        ]);

        array_walk_recursive($payload, function (&$value) use ($replacements) {
            if (is_string($value) && preg_match('/^\{\{(\w+)\}\}$/', $value, $matches)) {
                $key = $matches[1];
                $value = $replacements[$key] ?? $value;
            } elseif (is_string($value)) {
                foreach ($replacements as $key => $replacement) {
                    if (is_scalar($replacement)) {
                        $value = str_replace('{{' . $key . '}}', $replacement, $value);
                    }
                }
            }
        });

        return $payload;
    }

    private function sendHttpRequest($url, $method, $headers, $payload, $timeout)
    {
        $headerLines = [];
        foreach ($headers as $key => $value) {
            $headerLines[] = "$key: $value";
        }

        $options = [
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headerLines),
                'content' => json_encode($payload),
                'timeout' => $timeout,
                'ignore_errors' => true
            ]
        ];

        $context = stream_context_create($options);

        $response = @file_get_contents($url, false, $context);
        $statusCode = 0;
        $error = null;

        if (isset($http_response_header[0])) {
            preg_match('/HTTP\/\d\.\d\s+(\d+)/', $http_response_header[0], $matches);
            $statusCode = (int)($matches[1] ?? 0);
        }

        if ($response === false) {
            $error = error_get_last()['message'] ?? 'Unknown error';
        }

        return [
            'success' => $statusCode >= 200 && $statusCode < 300,
            'status' => $statusCode,
            'body' => $response ?: '',
            'error' => $error
        ];
    }

    private function logWebhookExecution($webhookId, $triggerId, $eventType, $eventData, $url, $method, $headers, $body, $status, $response, $executionTime, $success, $error, $retryAttempt)
    {
        $stmt = $this->db->prepare('
            INSERT INTO webhook_logs 
            (webhook_id, trigger_id, event_type, event_data, request_url, request_method, request_headers, request_body, response_status, response_body, execution_time_ms, success, error_message, retry_attempt)
            VALUES (:webhook_id, :trigger_id, :event_type, :event_data, :request_url, :request_method, :request_headers, :request_body, :response_status, :response_body, :execution_time_ms, :success, :error_message, :retry_attempt)
        ');

        $stmt->bindValue(':webhook_id', $webhookId, SQLITE3_INTEGER);
        $stmt->bindValue(':trigger_id', $triggerId, SQLITE3_INTEGER);
        $stmt->bindValue(':event_type', $eventType, SQLITE3_TEXT);
        $stmt->bindValue(':event_data', json_encode($eventData), SQLITE3_TEXT);
        $stmt->bindValue(':request_url', $url, SQLITE3_TEXT);
        $stmt->bindValue(':request_method', $method, SQLITE3_TEXT);
        $stmt->bindValue(':request_headers', json_encode($headers), SQLITE3_TEXT);
        $stmt->bindValue(':request_body', json_encode($body), SQLITE3_TEXT);
        $stmt->bindValue(':response_status', $status, SQLITE3_INTEGER);
        $stmt->bindValue(':response_body', substr($response, 0, 10000), SQLITE3_TEXT);
        $stmt->bindValue(':execution_time_ms', $executionTime, SQLITE3_INTEGER);
        $stmt->bindValue(':success', $success ? 1 : 0, SQLITE3_INTEGER);
        $stmt->bindValue(':error_message', $error, SQLITE3_TEXT);
        $stmt->bindValue(':retry_attempt', $retryAttempt, SQLITE3_INTEGER);

        $stmt->execute();
    }

    private function storeEvent($eventType, $eventData)
    {
        $stmt = $this->db->prepare('
            INSERT INTO device_events (device_sn, event_type, event_data, user_id, log_id, event_time)
            VALUES (:device_sn, :event_type, :event_data, :user_id, :log_id, :event_time)
        ');

        $stmt->bindValue(':device_sn', $eventData['device_sn'] ?? '', SQLITE3_TEXT);
        $stmt->bindValue(':event_type', $eventType, SQLITE3_TEXT);
        $stmt->bindValue(':event_data', json_encode($eventData), SQLITE3_TEXT);
        $stmt->bindValue(':user_id', $eventData['user_id'] ?? null, SQLITE3_TEXT);
        $stmt->bindValue(':log_id', $eventData['log_id'] ?? null, SQLITE3_INTEGER);
        $stmt->bindValue(':event_time', $eventData['time'] ?? date('Y-m-d H:i:s'), SQLITE3_TEXT);

        $stmt->execute();
    }

    // ==================== LOGS ====================

    public function getWebhookLogs($webhookId = null, $limit = 100, $offset = 0)
    {
        $sql = 'SELECT * FROM webhook_logs';
        $params = [];

        if ($webhookId) {
            $sql .= ' WHERE webhook_id = :webhook_id';
            $params[':webhook_id'] = $webhookId;
        }

        $sql .= ' ORDER BY created_at DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);

        if ($webhookId) {
            $stmt->bindValue(':webhook_id', $webhookId, SQLITE3_INTEGER);
        }
        $stmt->bindValue(':limit', $limit, SQLITE3_INTEGER);
        $stmt->bindValue(':offset', $offset, SQLITE3_INTEGER);

        $result = $stmt->execute();
        $logs = [];

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $row['event_data'] = json_decode($row['event_data'], true);
            $row['request_headers'] = json_decode($row['request_headers'], true);
            $row['request_body'] = json_decode($row['request_body'], true);
            $logs[] = $row;
        }

        return $logs;
    }

    public function clearOldLogs($daysOld = 30)
    {
        $stmt = $this->db->prepare('DELETE FROM webhook_logs WHERE created_at < datetime("now", :days)');
        $stmt->bindValue(':days', "-$daysOld days", SQLITE3_TEXT);
        return $stmt->execute();
    }
}
