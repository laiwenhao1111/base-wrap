<?php
/**
 * 演示用 BusinessWorker 启动文件（eventHandler 指向 tests 里的 MyEvents）
 * Windows 下运行：php tests/start_businessworker.php
 */
use Workerman\Worker;
use GatewayWorker\BusinessWorker;

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/MyEvents.php';

$worker = new BusinessWorker();
$worker->name = 'Demo-BusinessWorker';
$worker->count = 1;
$worker->registerAddress = '127.0.0.1:1236';
$worker->eventHandler = '\StartGateway\MyEvents'; // 指向继承示范子类（composer 自动加载）

Worker::runAll();
