<?php

use Workerman\Worker;

require_once __DIR__ . '/vendor/autoload.php';
include "ws_connection.php";
include "ws_dev_event.php";
include "config.inc.php";
include "WebhookManager.php";

// set your timezone
date_default_timezone_set("Asia/Shanghai");

// Initialize Webhook Manager
$webhookManager = null;
function getWebhookManager() {
    global $webhookManager;
    if ($webhookManager === null) {
        $webhookManager = WebhookManager::getInstance();
    }
    return $webhookManager;
}

$context = [
    'ssl' => [
        'local_cert'  => 'server.pem',
        'local_pk'    => 'server.key',
        'verify_peer' => false,
    ]
];

// Create a Websocket server
if ($Use_WSS)
{
	$ws_worker = new Worker('websocket://0.0.0.0:' . $Port, $context);
	$ws_worker->transport = 'ssl';
}
else
{
	$ws_worker = new Worker('websocket://0.0.0.0:' . $Port);
}


function onBrowserGetOnlineDevices($ws_conn, $xml)
{
	$retxml = new DOMDocument("1.0");
	$retxml->formatOutput=true;

	$m = $retxml->createElement('Message');
	$retxml->appendChild($m);

	$m->appendChild($retxml->createElement("Response", $xml->Request));

	WsConnection::dump_connections();

	foreach(WsConnection::$connections as $c)
	{
		if ($c->_dev_sn != "")
		{
			$dev = $retxml->createElement("Device");
			$dev->appendChild($retxml->createElement("SN", $c->_dev_sn));
			$dev->appendChild($retxml->createElement("Session", $c->_session_id));
			$dev->appendChild($retxml->createElement("CloudId", $c->_cloud_id));
			$m->appendChild($dev);
		}
	}

	$m->appendChild($retxml->createElement("Result", "OK"));
	$retdata = $retxml->saveXML();

	WsConnection::sendData($ws_conn, $retdata);
}

function onBrowserGetDeviceEvents($ws_conn, $xml)
{
	$retxml = new DOMDocument("1.0");
	$retxml->formatOutput=true;

	$m = $retxml->createElement('Message');
	$retxml->appendChild($m);

	$m->appendChild($retxml->createElement("Response", $xml->Request));

	foreach(DevEvent::$events as $e)
	{
		$ev = $retxml->createElement("Event");
		$ev->appendChild($retxml->createElement("SN", $e->_dev_sn));
		$ev->appendChild($retxml->createElement("Data", $e->get_string()));
		$m->appendChild($ev);
	}

	$m->appendChild($retxml->createElement("Result", "OK"));
	$retdata = $retxml->saveXML();

	WsConnection::sendData($ws_conn, $retdata);
}

function onBrowserClearDeviceEvents($ws_conn, $xml)
{
	DevEvent::clear_all();

	$retxml = new DOMDocument("1.0");
	$retxml->formatOutput=true;

	$m = $retxml->createElement('Message');
	$retxml->appendChild($m);

	$m->appendChild($retxml->createElement("Response", $xml->Request));
	$m->appendChild($retxml->createElement("Result", "OK"));

	$retdata = $retxml->saveXML();
	WsConnection::sendData($ws_conn, $retdata);
}

function onBrowserGetUpdatedUserIds($ws_conn, $xml)
{
	WsConnection::check_timeouted_connections();
	$dev_conn = WsConnection::getConnectionBySession($xml->Device);
	if ($dev_conn != null)
	{
		$retxml = new DOMDocument("1.0");
		$retxml->formatOutput=true;

		$m = $retxml->createElement('Message');
		$retxml->appendChild($m);

		$m->appendChild($retxml->createElement("Response", $xml->Request));

		foreach($dev_conn->_updated_user_ids as $u)
		{
			$user = $retxml->createElement("User", $u);
			$m->appendChild($user);
		}

		$m->appendChild($retxml->createElement("Result", "OK"));
		
		$retdata = $retxml->saveXML();
		WsConnection::sendData($ws_conn, $retdata);
	}
	else
	{
		$ws_conn->send_error_message("Device Disconnected");
	}
}

function onBrowserClearUpdatedUserIds($ws_conn, $xml)
{
	WsConnection::check_timeouted_connections();
	$dev_conn = WsConnection::getConnectionBySession($xml->Device);
	if ($dev_conn != null)
	{
		$dev_conn->clear_updated_user_ids();

		$retxml = new DOMDocument("1.0");
		$retxml->formatOutput=true;

		$m = $retxml->createElement('Message');
		$retxml->appendChild($m);

		$m->appendChild($retxml->createElement("Response", $xml->Request));
		$m->appendChild($retxml->createElement("Result", "OK"));
		
		$retdata = $retxml->saveXML();
		WsConnection::sendData($ws_conn, $retdata);
	}
	else
	{
		$ws_conn->send_error_message("Device Disconnected");
	}
}

// ==================== WEBHOOK BROWSER HANDLERS ====================

function onBrowserGetWebhooks($ws_conn, $xml)
{
	$retxml = new DOMDocument("1.0");
	$retxml->formatOutput = true;

	$m = $retxml->createElement('Message');
	$retxml->appendChild($m);
	$m->appendChild($retxml->createElement("Response", $xml->Request));

	try {
		$webhooks = getWebhookManager()->getAllWebhooks();
		
		foreach ($webhooks as $webhook) {
			$wh = $retxml->createElement("Webhook");
			$wh->appendChild($retxml->createElement("Id", $webhook['id']));
			$wh->appendChild($retxml->createElement("Name", $webhook['name']));
			$wh->appendChild($retxml->createElement("Url", $webhook['url']));
			$wh->appendChild($retxml->createElement("Method", $webhook['method']));
			$wh->appendChild($retxml->createElement("Headers", json_encode($webhook['headers'])));
			$wh->appendChild($retxml->createElement("PayloadTemplate", json_encode($webhook['payload_template'])));
			$wh->appendChild($retxml->createElement("SecretKey", $webhook['secret_key'] ?? ''));
			$wh->appendChild($retxml->createElement("IsActive", $webhook['is_active']));
			$wh->appendChild($retxml->createElement("RetryCount", $webhook['retry_count']));
			$wh->appendChild($retxml->createElement("Timeout", $webhook['timeout']));
			$wh->appendChild($retxml->createElement("CreatedAt", $webhook['created_at']));
			
			// Get triggers for this webhook
			$triggers = getWebhookManager()->getTriggersByWebhook($webhook['id']);
			foreach ($triggers as $trigger) {
				$tr = $retxml->createElement("Trigger");
				$tr->appendChild($retxml->createElement("TriggerId", $trigger['id']));
				$tr->appendChild($retxml->createElement("EventType", $trigger['event_type']));
				$tr->appendChild($retxml->createElement("FilterConditions", json_encode($trigger['filter_conditions'])));
				$tr->appendChild($retxml->createElement("TriggerActive", $trigger['is_active']));
				$wh->appendChild($tr);
			}
			
			$m->appendChild($wh);
		}
		
		$m->appendChild($retxml->createElement("Result", "OK"));
	} catch (Exception $e) {
		$m->appendChild($retxml->createElement("Result", "Fail"));
		$m->appendChild($retxml->createElement("Error", $e->getMessage()));
	}

	WsConnection::sendData($ws_conn, $retxml->saveXML());
}

function onBrowserCreateWebhook($ws_conn, $xml)
{
	$retxml = new DOMDocument("1.0");
	$retxml->formatOutput = true;

	$m = $retxml->createElement('Message');
	$retxml->appendChild($m);
	$m->appendChild($retxml->createElement("Response", $xml->Request));

	try {
		$data = [
			'name' => (string)$xml->Name,
			'url' => (string)$xml->Url,
			'method' => (string)($xml->Method ?: 'POST'),
			'headers' => json_decode((string)$xml->Headers, true) ?: [],
			'payload_template' => json_decode((string)$xml->PayloadTemplate, true) ?: [],
			'secret_key' => (string)$xml->SecretKey ?: null,
			'is_active' => (int)($xml->IsActive ?? 1),
			'retry_count' => (int)($xml->RetryCount ?? 3),
			'timeout' => (int)($xml->Timeout ?? 30)
		];

		$webhookId = getWebhookManager()->createWebhook($data);

		// Create triggers if provided
		$eventTypes = (string)$xml->EventTypes;
		if (!empty($eventTypes)) {
			$events = explode(',', $eventTypes);
			foreach ($events as $eventType) {
				$eventType = trim($eventType);
				if (!empty($eventType)) {
					$filterConditions = json_decode((string)$xml->FilterConditions, true) ?: [];
					getWebhookManager()->createTrigger($webhookId, $eventType, $filterConditions);
				}
			}
		}

		$m->appendChild($retxml->createElement("WebhookId", $webhookId));
		$m->appendChild($retxml->createElement("Result", "OK"));
	} catch (Exception $e) {
		$m->appendChild($retxml->createElement("Result", "Fail"));
		$m->appendChild($retxml->createElement("Error", $e->getMessage()));
	}

	WsConnection::sendData($ws_conn, $retxml->saveXML());
}

function onBrowserUpdateWebhook($ws_conn, $xml)
{
	$retxml = new DOMDocument("1.0");
	$retxml->formatOutput = true;

	$m = $retxml->createElement('Message');
	$retxml->appendChild($m);
	$m->appendChild($retxml->createElement("Response", $xml->Request));

	try {
		$webhookId = (int)$xml->WebhookId;
		$data = [];

		if (!empty((string)$xml->Name)) $data['name'] = (string)$xml->Name;
		if (!empty((string)$xml->Url)) $data['url'] = (string)$xml->Url;
		if (!empty((string)$xml->Method)) $data['method'] = (string)$xml->Method;
		if (!empty((string)$xml->Headers)) $data['headers'] = json_decode((string)$xml->Headers, true);
		if (!empty((string)$xml->PayloadTemplate)) $data['payload_template'] = json_decode((string)$xml->PayloadTemplate, true);
		if (isset($xml->SecretKey)) $data['secret_key'] = (string)$xml->SecretKey;
		if (isset($xml->IsActive)) $data['is_active'] = (int)$xml->IsActive;
		if (isset($xml->RetryCount)) $data['retry_count'] = (int)$xml->RetryCount;
		if (isset($xml->Timeout)) $data['timeout'] = (int)$xml->Timeout;

		getWebhookManager()->updateWebhook($webhookId, $data);
		$m->appendChild($retxml->createElement("Result", "OK"));
	} catch (Exception $e) {
		$m->appendChild($retxml->createElement("Result", "Fail"));
		$m->appendChild($retxml->createElement("Error", $e->getMessage()));
	}

	WsConnection::sendData($ws_conn, $retxml->saveXML());
}

function onBrowserDeleteWebhook($ws_conn, $xml)
{
	$retxml = new DOMDocument("1.0");
	$retxml->formatOutput = true;

	$m = $retxml->createElement('Message');
	$retxml->appendChild($m);
	$m->appendChild($retxml->createElement("Response", $xml->Request));

	try {
		$webhookId = (int)$xml->WebhookId;
		getWebhookManager()->deleteWebhook($webhookId);
		$m->appendChild($retxml->createElement("Result", "OK"));
	} catch (Exception $e) {
		$m->appendChild($retxml->createElement("Result", "Fail"));
		$m->appendChild($retxml->createElement("Error", $e->getMessage()));
	}

	WsConnection::sendData($ws_conn, $retxml->saveXML());
}

function onBrowserGetWebhookLogs($ws_conn, $xml)
{
	$retxml = new DOMDocument("1.0");
	$retxml->formatOutput = true;

	$m = $retxml->createElement('Message');
	$retxml->appendChild($m);
	$m->appendChild($retxml->createElement("Response", $xml->Request));

	try {
		$webhookId = !empty((string)$xml->WebhookId) ? (int)$xml->WebhookId : null;
		$limit = (int)($xml->Limit ?? 100);
		$offset = (int)($xml->Offset ?? 0);

		$logs = getWebhookManager()->getWebhookLogs($webhookId, $limit, $offset);

		foreach ($logs as $log) {
			$lg = $retxml->createElement("Log");
			$lg->appendChild($retxml->createElement("LogId", $log['id']));
			$lg->appendChild($retxml->createElement("WebhookId", $log['webhook_id']));
			$lg->appendChild($retxml->createElement("EventType", $log['event_type']));
			$lg->appendChild($retxml->createElement("RequestUrl", $log['request_url']));
			$lg->appendChild($retxml->createElement("RequestMethod", $log['request_method']));
			$lg->appendChild($retxml->createElement("ResponseStatus", $log['response_status']));
			$lg->appendChild($retxml->createElement("ExecutionTimeMs", $log['execution_time_ms']));
			$lg->appendChild($retxml->createElement("Success", $log['success']));
			$lg->appendChild($retxml->createElement("ErrorMessage", $log['error_message'] ?? ''));
			$lg->appendChild($retxml->createElement("RetryAttempt", $log['retry_attempt']));
			$lg->appendChild($retxml->createElement("CreatedAt", $log['created_at']));
			$m->appendChild($lg);
		}

		$m->appendChild($retxml->createElement("Result", "OK"));
	} catch (Exception $e) {
		$m->appendChild($retxml->createElement("Result", "Fail"));
		$m->appendChild($retxml->createElement("Error", $e->getMessage()));
	}

	WsConnection::sendData($ws_conn, $retxml->saveXML());
}

function onBrowserTestWebhook($ws_conn, $xml)
{
	$retxml = new DOMDocument("1.0");
	$retxml->formatOutput = true;

	$m = $retxml->createElement('Message');
	$retxml->appendChild($m);
	$m->appendChild($retxml->createElement("Response", $xml->Request));

	try {
		$webhookId = (int)$xml->WebhookId;
		$webhook = getWebhookManager()->getWebhook($webhookId);

		if (!$webhook) {
			throw new Exception("Webhook not found");
		}

		// Create test event data
		$testEventData = [
			'device_sn' => 'TEST_DEVICE',
			'event' => 'TestEvent',
			'time' => date('Y-m-d H:i:s'),
			'user_id' => 'TEST_USER',
			'action' => 'Test',
			'test' => true
		];

		$result = getWebhookManager()->executeWebhook($webhook, 'TestEvent', $testEventData);

		$m->appendChild($retxml->createElement("Success", $result['success'] ? '1' : '0'));
		$m->appendChild($retxml->createElement("StatusCode", $result['status']));
		$m->appendChild($retxml->createElement("ResponseBody", substr($result['body'], 0, 1000)));
		if ($result['error']) {
			$m->appendChild($retxml->createElement("ErrorMessage", $result['error']));
		}
		$m->appendChild($retxml->createElement("Result", "OK"));
	} catch (Exception $e) {
		$m->appendChild($retxml->createElement("Result", "Fail"));
		$m->appendChild($retxml->createElement("Error", $e->getMessage()));
	}

	WsConnection::sendData($ws_conn, $retxml->saveXML());
}

function onRegister($ws_conn, $xml)
{
	$ws_conn->_dev_sn = $xml->DeviceSerialNo;
	$ws_conn->_cloud_id = $xml->CloudId;

	$retxml = new DOMDocument("1.0");
	$retxml->formatOutput=true;

	$m = $retxml->createElement('Message');
	$retxml->appendChild($m);

	$m->appendChild($retxml->createElement("Response", $xml->Request));
	$m->appendChild($retxml->createElement("DeviceSerialNo", $ws_conn->_dev_sn));
	$m->appendChild($retxml->createElement("Token", $ws_conn->_session_id));
	$m->appendChild($retxml->createElement("Result", "OK"));

	$retdata = $retxml->saveXML();
	WsConnection::sendData($ws_conn, $retdata);

	// Trigger DeviceOnline webhook
	try {
		getWebhookManager()->triggerEvent('DeviceOnline', [
			'device_sn' => (string)$ws_conn->_dev_sn,
			'cloud_id' => (string)$ws_conn->_cloud_id,
			'session_id' => $ws_conn->_session_id,
			'time' => date('Y-m-d H:i:s')
		]);
	} catch (Exception $e) {
		echo "Webhook error: " . $e->getMessage() . "\n";
	}
}

function onLogin($ws_conn, $xml)
{
	$ws_conn->_session_id = $xml->Token;
	$ws_conn->_dev_sn = $xml->DeviceSerialNo;
	$ws_conn->_cloud_id = $xml->CloudId;

	$retxml = new DOMDocument("1.0");
	$retxml->formatOutput=true;

	$m = $retxml->createElement('Message');
	$retxml->appendChild($m);

	$m->appendChild($retxml->createElement("Response", $xml->Request));
	$m->appendChild($retxml->createElement("DeviceSerialNo", $ws_conn->_dev_sn));

	$token_exist = true;	// NOTE: Add the Login logic you need.
	$login_result = true;	//		 Ex, retrieve the database, ...
	if ($login_result)
	{
		$m->appendChild($retxml->createElement("Result", "OK"));
	}
	else
	{
		if (!$token_exist)
			$m->appendChild($retxml->createElement("Result", "FailUnknownToken"));
		else
			$m->appendChild($retxml->createElement("Result", "Fail"));
	}

	$retdata = $retxml->saveXML();
	WsConnection::sendData($ws_conn, $retdata);

	WsConnection::clearConnectionBySession($ws_conn->_session_id, $ws_conn->_id);
}

function extractTime($str) {
	$str = str_replace("-T", " ", $str);
	$str = str_replace("Z", "", $str);
	return $str;
}
function onDeviceEvent($ws_conn, $xml)
{
	$dev_sn = null;
	$event = null;
	$time = null;
	$logid = null;
	$userid = null;
	$adminid = null;
	$action = null;
	$attendstat = null;
	$apstat = null;
	$jobcode = 0;
	$photo = null;
	$latitude = null;
	$longitude = null;
	$attend_only = false;
	$expired = false;

	$dev_sn = $xml->DeviceSerialNo;
	$event = $xml->Event;

	$retxml = new DOMDocument("1.0");
	$retxml->formatOutput=true;

	$m = $retxml->createElement('Message');
	$retxml->appendChild($m);

	$m->appendChild($retxml->createElement("Response", $event));

	if ($event == "AdminLog_v2")
	{
		$time = extractTime($xml->Time);
		$userid = $xml->UserID;
		$adminid = $xml->AdminID;
		$action = $xml->Action;
		$logid = $xml->LogID;
		$attendstat = $xml->Stat;

		if ($action == "BackupFP" ||
			$action == "SetPWD" ||
			$action == "EnrollCard" ||
			$action == "DeleteUser" ||
			$action == "DeleteFP" ||
			$action == "DeletePWD" ||
			$action == "DeleteCard" ||
			$action == "UserTZSet" ||
			$action == "EnrollUser" ||
			$action == "EnrollFace" ||
			$action == "DeleteFace")
			$ws_conn->add_updated_user_id($userid);

		$m->appendChild($retxml->createElement("TransID", $xml->TransID));
	}
	else if ($event == "TimeLog_v2")
	{
		$time = extractTime($xml->Time);
		$userid = $xml->UserID;
		$logid = $xml->LogID;
		$action = $xml->Action;
		$attendstat = $xml->AttendStat;
		$apstat = $xml->APStat;
		$jobcode = $xml->JobCode;
		$photo = $xml->Photo;
		$latitude = $xml->Latitude;
		$longitude = $xml->Longitude;
		$attend_only = ($xml->AttendOnly == "Yes");
		$expired = ($xml->Expired == "Yes");

		$m->appendChild($retxml->createElement("TransID", $xml->TransID));
	}
	else if ($event == "KeepAlive")
	{
		$time = extractTime($xml->DevTime);
		$m->appendChild($retxml->createElement("DevTime", $xml->DevTime));
		$m->appendChild($retxml->createElement("ServerTime", date("Y-m-d") . "-T" . date("H:i:s") . "Z"));
	}
	
	$ev = new DevEvent($dev_sn, $event, $time, $logid, $userid, $adminid, $action, $attendstat, $apstat, $jobcode, $photo, $attend_only, $expired, $latitude, $longitude);

	// Trigger webhooks for this event
	try {
		$eventData = [
			'device_sn' => (string)$dev_sn,
			'event' => (string)$event,
			'time' => $time,
			'log_id' => (string)$logid,
			'user_id' => (string)$userid,
			'admin_id' => (string)$adminid,
			'action' => (string)$action,
			'attend_stat' => (string)$attendstat,
			'ap_stat' => (string)$apstat,
			'job_code' => (string)$jobcode,
			'photo' => (string)$photo,
			'latitude' => (string)$latitude,
			'longitude' => (string)$longitude,
			'attend_only' => $attend_only,
			'expired' => $expired,
			'session_id' => $ws_conn->_session_id,
			'cloud_id' => $ws_conn->_cloud_id
		];
		getWebhookManager()->triggerEvent((string)$event, $eventData);
	} catch (Exception $e) {
		echo "Webhook error: " . $e->getMessage() . "\n";
	}

	$m->appendChild($retxml->createElement("Result", "OK"));

	$retdata = $retxml->saveXML();
	WsConnection::sendData($ws_conn, $retdata);
}

// Emitted when new connection come
$ws_worker->onConnect = function ($connection) {
    echo "New connection\n";
	$conn = new WsConnection($connection->id, $connection);
};

// Emitted when data received
$ws_worker->onMessage = function ($connection, $data) {

	$cur_conn = WsConnection::$connections[$connection->id];
	$cur_conn->_last_alive_time = time();

	echo "<==RX from ". $cur_conn->_session_id . ":\n" . $data . "\n\n";

	try {
		$xml=simplexml_load_string($data);
		if ($xml == false)
		{
			echo "failed to parse XML.\n";
			return;
		}
		
		if ($xml->UserID_Base36 != "")
			$xml->UserID = $xml->UserID_Base36;
		if ($xml->AdminID_Base36 != "")
			$xml->AdminID = $xml->AdminID_Base36;

		if ($xml->Session != "")
		{
			WsConnection::check_timeouted_connections();
			$dev_conn = WsConnection::getConnectionBySession($xml->Session);
			if ($dev_conn != null)
			{
				if ($dev_conn->_timer == null) // If request already running, ignore second one
				{
					$retxml = new DOMDocument("1.0");	
					$retxml->formatOutput=true;
					$data = $retxml->saveXML() . $xml->Message->saveXML();
					
					$dev_conn->_conn->send($data);
					$dev_conn->_host_session_id = $cur_conn->_session_id; // messages from device should be relayed to this session
					$dev_conn->start_request_timeout_monitor();
				}
			}
			else
			{
				$cur_conn->send_error_message("Device Disconnected");
			}
		}
		else if ($xml->Request != "")
		{
			switch($xml->Request) {
			case "browserGetOnlineDevices": // get all sessions from Browser
				WsConnection::check_timeouted_connections();
				onBrowserGetOnlineDevices($cur_conn, $xml);
				break;
			case "browserGetDeviceEvents": // get all events from Browser
				onBrowserGetDeviceEvents($cur_conn, $xml);
				break;
			case "browserClearAllDeviceEvents": // clear all events from Browser
				onBrowserClearDeviceEvents($cur_conn, $xml);
				break;
			case "browserGetAllUpdatedUsers": // get all update users from Browser
				onBrowserGetUpdatedUserIds($cur_conn, $xml);
				break;
			case "browserClearAllUpdatedUsers": // clear all update users from Browser
				onBrowserClearUpdatedUserIds($cur_conn, $xml);
				break;
			case "browserGetWebhooks": // get all webhooks
				onBrowserGetWebhooks($cur_conn, $xml);
				break;
			case "browserCreateWebhook": // create webhook
				onBrowserCreateWebhook($cur_conn, $xml);
				break;
			case "browserUpdateWebhook": // update webhook
				onBrowserUpdateWebhook($cur_conn, $xml);
				break;
			case "browserDeleteWebhook": // delete webhook
				onBrowserDeleteWebhook($cur_conn, $xml);
				break;
			case "browserGetWebhookLogs": // get webhook logs
				onBrowserGetWebhookLogs($cur_conn, $xml);
				break;
			case "browserTestWebhook": // test webhook
				onBrowserTestWebhook($cur_conn, $xml);
				break;
			case "Register":		// register cmd from device
				onRegister($cur_conn, $xml);
				break;
			case "Login":			// login cmd from device
				onLogin($cur_conn, $xml);
				break;
			}
		}
		else if ($xml->Response != "") // all response messages should be relayed to Browser
		{
			if ($cur_conn->_host_session_id != null)
			{
				$host_conn = WsConnection::getConnectionBySession($cur_conn->_host_session_id);
				if ($host_conn != null)
					WsConnection::sendData($host_conn, $xml->saveXML());
			}
			$cur_conn->stop_request_timeout_monitor();
		}
		else if ($xml->Event != "")
		{
			onDeviceEvent($cur_conn, $xml);
		}
	} catch (\Exception $e) {
		echo "Exception in " . $e.getFile() . ":" . $e.getLine() . "\n";
		echo $e.getMessage();
		echo "\n";
	} catch (\Error $e) {
		echo "Error in " . $e.getFile() . ":" . $e.getLine() . "\n";
		echo $e.getMessage();
		echo "\n";
	}
};

$ws_worker->onWebSocketPing = function($connection, $data) {
	$cur_conn = WsConnection::$connections[$connection->id];
	$cur_conn->_last_alive_time = time();
	echo "Ping\n";
	$connection->send($data);
};

// Emitted when connection closed
$ws_worker->onClose = function ($connection) {
	echo "Connection closed\n";
	
	// Trigger DeviceOffline webhook if it's a device connection
	if (isset(WsConnection::$connections[$connection->id])) {
		$conn = WsConnection::$connections[$connection->id];
		if (!empty($conn->_dev_sn)) {
			try {
				getWebhookManager()->triggerEvent('DeviceOffline', [
					'device_sn' => (string)$conn->_dev_sn,
					'cloud_id' => (string)$conn->_cloud_id,
					'session_id' => $conn->_session_id,
					'time' => date('Y-m-d H:i:s')
				]);
			} catch (Exception $e) {
				echo "Webhook error: " . $e->getMessage() . "\n";
			}
		}
		unset(WsConnection::$connections[$connection->id]);
	}
};

// Run worker
Worker::runAll();
?>