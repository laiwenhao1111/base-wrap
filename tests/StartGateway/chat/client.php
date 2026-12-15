<?php
/**
 * 演示客户端：连接 WS -> auth 鉴权 -> 持续收消息（按 Ctrl+C 退出）
 *
 * 用法：php tests/client.php 1001 token-1001
 */
require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/MyEvents.php';

$uid   = $argv[1] ?? '1001';
$token = $argv[2] ?? 'token-' . $uid;

/* ---------- 极简 WebSocket 客户端 ---------- */

function ws_connect(string $host, int $port, string $path = '/ws/bridge')
{
    $fp = stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 3);
    if (!$fp) {
        exit("connect fail: $errstr($errno)\n");
    }
    $key = base64_encode(random_bytes(16));
    fwrite($fp, "GET {$path} HTTP/1.1\r\nHost: {$host}:{$port}\r\nUpgrade: websocket\r\n"
        . "Connection: Upgrade\r\nSec-WebSocket-Key: {$key}\r\nSec-WebSocket-Version: 13\r\n\r\n");
    // 读掉握手响应头
    $header = '';
    while (strpos($header, "\r\n\r\n") === false) {
        $header .= fread($fp, 1024);
    }
    return $fp;
}

function ws_send($fp, string $payload): void
{
    $len  = strlen($payload);
    $mask = random_bytes(4);
    $head = chr(0x81); // FIN + text
    if ($len < 126) {
        $head .= chr(0x80 | $len);
    } elseif ($len < 65536) {
        $head .= chr(0x80 | 126) . pack('n', $len);
    } else {
        $head .= chr(0x80 | 127) . pack('J', $len);
    }
    $masked = '';
    for ($i = 0; $i < $len; $i++) {
        $masked .= $payload[$i] ^ $mask[$i % 4];
    }
    fwrite($fp, $head . $mask . $masked);
}

function ws_read($fp): ?string
{
    $head = fread($fp, 2);
    if (strlen($head) < 2) {
        return null;
    }
    $len = ord($head[1]) & 0x7f;
    if ($len === 126) {
        $len = unpack('n', fread($fp, 2))[1];
    } elseif ($len === 127) {
        $len = unpack('J', fread($fp, 8))[1];
    }
    $payload = '';
    while (strlen($payload) < $len) {
        $payload .= fread($fp, $len - strlen($payload));
    }
    return $payload;
}

/* ---------- 主流程 ---------- */

$fp = ws_connect('127.0.0.1', 18800);
echo "[client] init: " . ws_read($fp) . "\n";

ws_send($fp, json_encode(['type' => 'auth', 'token' => $token]));
echo "[client] auth 回包: " . ws_read($fp) . "\n";

// 可选第三个参数：房间发言（演示 MyEvents::onClientMessage -> 房间群发）
if (isset($argv[3]) && $argv[3] !== '') {
    ws_send($fp, json_encode(['type' => 'say', 'uid' => $uid, 'text' => $argv[3]], JSON_UNESCAPED_UNICODE));
    echo "[client] 已发送房间发言: {$argv[3]}\n";
}

echo "[client] uid {$uid} 已在线，等待消息中...\n";
while (true) {
    $msg = ws_read($fp);
    if ($msg === null) {
        echo "[client] 连接已断开\n";
        break;
    }
    echo "[client] 收到: {$msg}\n";
}
