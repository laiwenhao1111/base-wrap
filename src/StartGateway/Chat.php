<?php

namespace Wenhao\Wrap\StartGateway;

use GatewayWorker\Lib\Gateway as Gw;

/**
 * HTTP 侧推送 API（框架无关）
 *
 * 在 Yii / ThinkPHP / Laravel 的控制器里，完成"消息落库"之后调用本类，
 * 把消息推给在线的接收方（离线则返回 false，由业务侧标记未读）：
 *
 *   Chat::sendToUidOr($toUid, ['from' => $from, 'msg' => 'hello'], function ($uid, $payload) {
 *       // 离线兜底：比如把消息标记为未读
 *   });
 *
 * 下行报文格式：{"type":"chat","data":{"from":1001,"msg":"hello","time":1700000000}}
 *
 * 本类为继承而开放：所有内部调用走后期静态绑定（static::），
 * 项目侧写一个子类覆盖 protected 方法即可定制报文格式、发送行为等：
 *
 *   class MyChat extends \Wenhao\Wrap\StartGateway\Chat
 *   {
 *       // 覆盖报文格式：所有 send* 方法自动使用新格式
 *       protected static function envelope(string $type, array $data): array
 *       {
 *           $data['app'] = 'my-app';
 *           return parent::envelope($type, $data);
 *       }
 *   }
 *   // 之后业务里统一用 MyChat::sendToUid(...) 即可
 *
 * 拆机部署时（WS 服务在另一台机）：改用 gatewayclient 并指向远程 Register：
 *   Chat::setRegisterAddress('101.2.3.4:1236');
 *   （vendor 里已装 workerman/gatewayclient；单机部署无需任何设置）
 */
class Chat
{
    /** Register 地址，null 表示用 Lib\Gateway 默认值 */
    protected static ?string $registerAddress = null;

    public static function setRegisterAddress(string $address): void
    {
        self::$registerAddress = $address;
        Gw::$registerAddress = $address;
    }

    /** 发给单个 uid；不在线返回 false（不抛异常，HTTP 接口可放心调用） */
    public static function sendToUid($toUid, array $data, string $type = 'chat'): bool
    {
        try {
            if (!static::isUidOnline($toUid)) {
                return false;
            }
            Gw::sendToUid((string) $toUid, json_encode(
                static::envelope($type, $data),
                JSON_UNESCAPED_UNICODE
            ));
            return true;
        } catch (\Throwable $e) {
            return false; // Register/Gateway 未启动等情况
        }
    }

    /** 发给单个 uid；离线时触发 $onOffline 兜底回调 */
    public static function sendToUidOr($toUid, array $data, ?callable $onOffline = null, string $type = 'chat'): bool
    {
        $sent = static::sendToUid($toUid, $data, $type);
        if (!$sent && $onOffline !== null) {
            call_user_func($onOffline, (string) $toUid, static::envelope($type, $data));
        }
        return $sent;
    }

    /** 广播给所有在线客户端 */
    public static function sendToAll(array $data, string $type = 'notice'): bool
    {
        try {
            Gw::sendToAll(json_encode(static::envelope($type, $data), JSON_UNESCAPED_UNICODE));
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * 定向批量发送：给指定的多个 uid 各自的在线连接发消息（一次内部广播，替代手动循环）
     *
     * @param array $toUids 目标 uid 列表
     * @return int 实际送达的连接数（离线的 uid 自动跳过）
     */
    public static function sendToUids(array $toUids, array $data, string $type = 'chat'): int
    {
        $clientIds = [];
        foreach ($toUids as $uid) {
            foreach (static::getClientIdsByUid($uid) as $clientId) {
                $clientIds[] = $clientId;
            }
        }
        if ($clientIds === []) {
            return 0;
        }
        try {
            Gw::sendToAll(
                json_encode(static::envelope($type, $data), JSON_UNESCAPED_UNICODE),
                $clientIds   // 指定 client_id 数组时，只发给这些连接
            );
            return count($clientIds);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /** uid 是否在线 */
    public static function isUidOnline($uid): bool
    {
        try {
            return (int) Gw::isUidOnline((string) $uid) === 1;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** 某个 uid 的所有在线 client_id（多端登录一个 uid 可有多条连接） */
    public static function getClientIdsByUid($uid): array
    {
        try {
            return (array) Gw::getClientIdByUid((string) $uid);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** 所有在线 uid 列表 */
    public static function getOnlineUids(): array
    {
        try {
            return (array) Gw::getAllUidList();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /* ---------------- 群组 ---------------- */

    /**
     * 把某个 uid 的所有在线连接加入群组（进群时在 HTTP 接口里调用）
     * 注意：GatewayWorker 的群组按 client_id 维度，uid 多端登录时逐条连接都加入
     */
    public static function joinGroup($uid, string $group): bool
    {
        try {
            $clientIds = static::getClientIdsByUid($uid);
            if ($clientIds === []) {
                return false; // 不在线：进群记录走数据库，上线后由 Events::onClientAuth 重新加入
            }
            foreach ($clientIds as $clientId) {
                Gw::joinGroup($clientId, $group);
            }
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** 把某个 uid 的所有在线连接移出群组（退群时在 HTTP 接口里调用） */
    public static function leaveGroup($uid, string $group): bool
    {
        try {
            $clientIds = static::getClientIdsByUid($uid);
            foreach ($clientIds as $clientId) {
                Gw::leaveGroup($clientId, $group);
            }
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** 群发消息给群内所有在线成员（发送前请先在业务侧落库群消息） */
    public static function sendToGroup(string $group, array $data, string $type = 'chat'): bool
    {
        try {
            Gw::sendToGroup($group, json_encode(
                static::envelope($type, $data),
                JSON_UNESCAPED_UNICODE
            ));
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** 群内所有在线 uid 列表（用于统计群在线人数等） */
    public static function getGroupUids(string $group): array
    {
        try {
            return (array) Gw::getUidListByGroup($group);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** 组装下行报文，自动补 time 字段 */
    protected static function envelope(string $type, array $data): array
    {
        if (!isset($data['time'])) {
            $data['time'] = time();
        }
        return ['type' => $type, 'data' => $data];
    }
}
