<?php

namespace StartGateway\chat;

use GatewayWorker\Lib\Gateway;

/**
 * 继承示范：项目侧的事件子类
 *
 * 每个钩子都演示一类"包内基类不可能有"的业务，
 * 只有 start_businessworker.php 里 eventHandler 指向本类时，这些行为才会发生：
 *
 *   auth()          -> 项目的 token 规则（基类 auth() 永远 false，全拒）
 *   onClientAuth    -> 登录后按业务进房间（真实项目：查库重建群组）
 *   onClientMessage -> 处理业务消息：房间发言 -> 群发给房间全员
 *   onClientClose   -> 下线处理
 */
class MyEvents extends \Wenhao\Wrap\StartGateway\Server\Events
{
    /**
     * 验 token：演示规则为 "token-{uid}"，如 token-1001 => uid 1001
     * 真实项目里这里查库（或调业务层内部接口），查不到返回 false
     */
    protected static function auth($token)
    {
        if (is_string($token) && strpos($token, 'token-') === 0) {
            $uid = substr($token, 6);
            return $uid !== '' ? $uid : false;
        }
        return false;
    }

    /** 鉴权成功后：自动进"演示房间"。真实项目：按数据库把该用户所有群 joinGroup 一遍 */
    protected static function onClientAuth($client_id, $uid, $authData = [])
    {
        echo "[MyEvents] uid {$uid} 鉴权成功，已绑定 uid，进入房间 demo-room" . PHP_EOL;
        Gateway::joinGroup($client_id, 'demo-room');
    }

    /** 业务消息：type=say 房间发言，群发给房间所有人（走 MyChat::sendToGroup） */
    protected static function onClientMessage($client_id, array $data)
    {
        switch ($data['type'] ?? '') {
            case 'say':
                $text = (string) ($data['text'] ?? '');
                echo "[MyEvents] 房间发言：{$text}" . PHP_EOL;
                // 房间群发——"demo-room" 这个概念只存在于项目侧，基类根本不知道
                MyChat::sendToGroup('demo-room', ['from' => $data['uid'] ?? '', 'text' => $text], 'room_chat');
                return;

            default:
                echo '[MyEvents] 未识别的业务消息 type=' . ($data['type'] ?? '') . PHP_EOL;
        }
    }

    /** 下线处理（真实项目：通知房间成员、清理在线状态等） */
    protected static function onClientClose($client_id)
    {
        echo "[MyEvents] {$client_id} 已断开" . PHP_EOL;
    }
}
