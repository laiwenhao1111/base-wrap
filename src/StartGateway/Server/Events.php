<?php
/**
 * This file is part of workerman.
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the MIT-LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @author    walkor<walkor@workerman.net>
 * @copyright walkor<walkor@workerman.net>
 * @link      http://www.workerman.net/
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Wenhao\Wrap\StartGateway\Server;

use GatewayWorker\Lib\Gateway;

/**
 * WS 侧事件骨架（不含业务，业务写在子类）
 *
 * 协议约定：
 *   1. 客户端连上后第一包必须发 {"type":"auth","token":"xxx"}
 *   2. 子类实现 auth()：查 token 得到 uid（查库 / 调业务层内部接口均可）
 *   3. 鉴权通过后本类自动 bindUid，之后 HTTP 侧可用 Chat::sendToUid 推送
 *   4. 心跳：客户端每 20~30 秒发 {"type":"ping"}，本类直接忽略
 *
 * 项目侧继承示例：
 *   use Wenhao\Wrap\StartGateway\Server\Events;
 *   class MyEvents extends Events
 *   {
 *       protected static function auth($token)
 *       {
 *           return Db::table('user_token')->where('token', $token)->value('uid') ?: false;
 *       }
 *       protected static function onClientAuth($client_id, $uid, $authData)
 *       {
 *           // 断线重连场景：按数据库重建 WS 群组
 *       }
 *   }
 *   // start_businessworker.php 里：$worker->eventHandler = '\App\Ws\MyEvents';
 */
class Events
{
    /**
     * 客户端连接时触发：发 init 报文（告知 client_id），然后进入钩子
     *
     * @param int $client_id 连接id
     */
    public static function onConnect($client_id)
    {
        Gateway::sendToClient($client_id, json_encode([
            'type'      => 'init',
            'client_id' => $client_id,
            'msg'       => '连接成功',
        ], JSON_UNESCAPED_UNICODE));
        static::onClientConnect($client_id);
    }

    /**
     * 客户端发来消息：统一分发（心跳忽略 / auth 绑定 / 其余进钩子）
     *
     * @param int    $client_id 连接id
     * @param string $message   客户端原始报文（JSON）
     */
    public static function onMessage($client_id, $message)
    {
        $data = json_decode($message, true);
        if (!is_array($data)) {
            return;
        }

        switch ($data['type'] ?? '') {
            case 'ping':
                return; // 心跳：客户端定时发，服务端什么都不用回

            case 'auth':
                $uid = static::auth($data['token'] ?? '');
                if ($uid === false || $uid === null || $uid === '') {
                    Gateway::sendToClient($client_id, json_encode([
                        'type' => 'auth_fail',
                        'msg'  => 'token无效',
                    ], JSON_UNESCAPED_UNICODE));
                    Gateway::closeClient($client_id);
                    return;
                }
                // 绑定：uid <-> client_id 映射写入 Gateway 内存（此后 Chat::sendToUid 才找得到他）
                Gateway::bindUid($client_id, (string) $uid);
                Gateway::sendToClient($client_id, json_encode([
                    'type' => 'auth_ok',
                    'uid'  => $uid,
                ], JSON_UNESCAPED_UNICODE));
                static::onClientAuth($client_id, (string) $uid, $data);
                return;

            default:
                static::onClientMessage($client_id, $data);
        }
    }

    /**
     * 客户端断开时触发：进入钩子
     *
     * @param int $client_id 连接id
     */
    public static function onClose($client_id)
    {
        static::onClientClose($client_id);
    }

    /* ================ 子类覆写区（业务逻辑写在这里） ================ */

    /** 校验 token，返回 uid；无效返回 false（子类必须实现） */
    protected static function auth($token)
    {
        return false;
    }

    /** 连接建立后（init 已发送） */
    protected static function onClientConnect($client_id)
    {
    }

    /** 鉴权成功、bindUid 完成后（断线重连会再次触发，适合按库重建群组） */
    protected static function onClientAuth($client_id, $uid, $authData = [])
    {
    }

    /** 收到非 auth/ping 的业务消息 */
    protected static function onClientMessage($client_id, array $data)
    {
    }

    /** 连接断开后 */
    protected static function onClientClose($client_id)
    {
    }
}
