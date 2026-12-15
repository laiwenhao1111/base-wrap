<?php
/**
 * Windows 演示用 BusinessWorker 启动文件
 * （Workerman Windows 限制：一个 PHP 文件只能跑一个 Worker，由 start_for_win.bat 与 Register/Gateway 并列启动）
 */
use Workerman\Worker;
use GatewayWorker\BusinessWorker;

require_once __DIR__ . '/../../../vendor/autoload.php';

$worker = new BusinessWorker();
$worker->name = 'BusinessWorker';
$worker->count = 1;
$worker->registerAddress = '127.0.0.1:1236';
$worker->eventHandler = '\StartGateway\chat\MyEvents'; // composer psr-4 自动加载

Worker::runAll();
