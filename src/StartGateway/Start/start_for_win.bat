rem Workerman Windows 限制：一个 PHP 文件只能启动一个 Worker，所以三个文件一条命令列出
cd /d %~dp0..
php Server\start_register.php Server\start_gateway.php Server\start_business.php
pause
