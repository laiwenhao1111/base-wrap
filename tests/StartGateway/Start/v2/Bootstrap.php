<?php
/**
 * Gateway 网关统一启动入口（Linux）
 *
 * 启动: php start.php start      守护: php start.php start -d
 * 状态: php start.php status     平滑重启: php start.php reload     停止: php start.php stop
 *
 * Windows 不支持本文件（一个文件只能跑一个 Worker），请用 start_for_win.bat
 */
namespace StartGateway\Start\v2;

use GatewayWorker\BusinessWorker;
use GatewayWorker\Gateway;
use GatewayWorker\Register;
use Workerman\Worker;

class Bootstrap
{
    public static function run(array $opts = []): void
    {
        // ---------- 环境检查 ----------
        if (strpos(strtolower(PHP_OS), 'win') === 0) {
            exit("Windows 不支持本文件，请用 start_for_win.bat\n");
        }
        if (!extension_loaded('pcntl') || !extension_loaded('posix')) {
            exit("请安装 pcntl & posix 扩展\n");
        }

        // ---------- 配置（写死默认值，$opts 可覆盖） ----------
        $registerAddress = $opts['register']     ?? '127.0.0.1:1236';
        $listen          = $opts['listen']       ?? '0.0.0.0:18800/ws/bridge';
        $gatewayCount    = $opts['gatewayCount'] ?? 4;
        $workerCount     = $opts['workerCount']  ?? 4;
        $eventHandler    = $opts['events']       ?? '\StartGateway\chat\MyEvents';

        // ---------- 1. Register：登记处（HR） ----------
        // 监听 0.0.0.0:1236，Gateway 和 BusinessWorker 都来这里登记/领名单
        new Register('text://' . $registerAddress);

        // ---------- 2. Gateway：前台（守用户连接的） ----------
        // 正门 0.0.0.0:18800/ws/bridge 给 C 端用户
        // 后门 lanIp:startPort(2900~2903) 给 BusinessWorker 内部通讯
        $gateway = new Gateway('websocket://' . $listen);
        $gateway->name            = 'AppGateway';
        $gateway->count           = $gatewayCount;
        $gateway->lanIp           = '127.0.0.1';        // 拆机部署时改成 Gateway 所在机的内网 IP
        $gateway->startPort       = 2900;
        $gateway->registerAddress = $registerAddress;

        // ---------- 3. BusinessWorker：员工（跑业务代码的） ----------
        // onConnect/onMessage/onClose 等事件回调都在这里执行，按 eventHandler 指向的类分发
        $worker = new BusinessWorker();
        $worker->name            = 'BusinessWorker';
        $worker->count           = $workerCount;
        $worker->registerAddress = $registerAddress;
        $worker->eventHandler    = $eventHandler;

        // ---------- 发令枪：读命令行参数，拉起全部进程 ----------
        Worker::runAll();
    }
}
