rem 一条命令同时启动三个服务（Register + Gateway + 演示 BusinessWorker）
rem Workerman Windows 限制：一个 PHP 文件只能跑一个 Worker，所以三个文件并列列出
cd /d %~dp0..\..
php src\StartGateway\Server\start_register.php src\StartGateway\Server\start_gateway.php tests\StartGateway\start_businessworker.php
pause
