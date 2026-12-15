<?php
/**
 * 纯启动文件：直接 php start.php start 运行（无类包装，顶层裸代码）
 *
 * 启动: php start.php start      守护: php start.php start -d
 * 状态: php start.php status     平滑重启: php start.php reload     停止: php start.php stop
 *
 * Windows 不支持本文件（一个文件只能跑一个 Worker），请用 start_for_win.bat
 */
if (strpos(strtolower(PHP_OS), 'win') === 0) {
    exit("Windows 不支持本文件，请用 start_for_win.bat\n");
}
if (!extension_loaded('pcntl') || !extension_loaded('posix')) {
    exit("请安装 pcntl & posix 扩展\n");
}

require_once __DIR__ . '/../../../../vendor/autoload.php';
// MyEvents 由 composer psr-4（StartGateway\ => tests/StartGateway/）自动加载，无需手动 require

use GatewayWorker\BusinessWorker;
use GatewayWorker\Gateway;
use GatewayWorker\Register;
use Workerman\Worker;

// ---------- 配置区：改这里就行 ----------
$config = [
    'register'     => '127.0.0.1:1236',              // Register 登记处地址
    'listen'       => '0.0.0.0:18800/ws/bridge',     // 对外 WebSocket 正门
    'gatewayCount' => 4,                             // Gateway 进程数（后门端口 2900 起顺延）
    'workerCount'  => 4,                             // BusinessWorker 进程数
    'events'       => '\StartGateway\chat\MyEvents',      // 事件处理类（业务逻辑）
];
// ----------------------------------------

// 1. Register：登记处（HR），Gateway 和 BusinessWorker 都来这里登记/领名单
new Register('text://' . $config['register']);

// 2. Gateway：前台。正门给 C 端用户，后门 lanIp:startPort 给 BusinessWorker 内部通讯
$gateway = new Gateway('websocket://' . $config['listen']);
$gateway->name            = 'AppGateway';
$gateway->count           = $config['gatewayCount'];
$gateway->lanIp           = '127.0.0.1';           // 拆机部署时改成 Gateway 所在机的内网 IP
$gateway->startPort       = 2900;
$gateway->registerAddress = $config['register'];

// 3. BusinessWorker：员工。onConnect/onMessage/onClose 等事件回调都在这里跑
$worker = new BusinessWorker();
$worker->name            = 'BusinessWorker';
$worker->count           = $config['workerCount'];
$worker->registerAddress = $config['register'];
$worker->eventHandler    = $config['events'];

// 发令枪：读命令行参数（start/stop/reload/status），拉起全部进程
Worker::runAll();
