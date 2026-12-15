<?php
/**
 * 演示统一启动入口（Linux）
 *
 * 一次启动三个服务：Register + Gateway（用包内 Server 的）
 * + BusinessWorker（用 tests 的，eventHandler 指向 MyEvents）
 *
 * 运行：php tests/StartGateway/start.php start
 */
use Workerman\Worker;

if (strpos(strtolower(PHP_OS), 'win') === 0) {
    exit("not support windows, please use start_for_win.bat\n");
}

if (!extension_loaded('pcntl') || !extension_loaded('posix')) {
    exit("Please install pcntl & posix extensions\n");
}

define('GLOBAL_START', 1);

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/MyEvents.php';

// 三个服务：前两个来自包内，BusinessWorker 来自 tests（挂 MyEvents）
require_once __DIR__ . '/../../src/StartGateway/Server/start_register.php';
require_once __DIR__ . '/../../src/StartGateway/Server/start_gateway.php';
require_once __DIR__ . '/start_business.php';

Worker::runAll();
