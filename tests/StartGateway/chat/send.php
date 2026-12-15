<?php
/**
 * 演示 HTTP 侧发消息（模拟 Yii 控制器"落库后推送"）
 *
 * 用法：
 *   php tests/send.php 1001 你好            # 私聊（在线推送 / 离线兜底）
 *   php tests/send.php                      # 在线状态演示
 */

use StartGateway\chat\MyChat;

require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/MyChat.php';

$toUid = $argv[1] ?? null;
$msg   = $argv[2] ?? '你好，这是来自 HTTP 侧的推送';

echo '在线 uid 列表: ' . json_encode(MyChat::getOnlineUids()) . "\n";

if ($toUid === null) {
    exit("用法: php tests/send.php <toUid> <msg>\n");
}

// 核心两连招：先落库（此处省略），再推送
$sent = MyChat::sendToUidOr($toUid, ['from' => 999, 'msg' => $msg], function ($uid, $payload) {
    echo "[send] uid {$uid} 不在线，走离线兜底：写未读标记（演示为打印）\n";
    echo '[send] 待补推内容: ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . "\n";
});

echo $sent ? "[send] 已推送给 uid {$toUid}\n" : "[send] 未送达（离线）\n";
