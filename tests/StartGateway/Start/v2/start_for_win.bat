@echo off
rem Start gateway: Register + Gateway + BusinessWorker
rem Location: tests/StartGateway/Start/v2 -> jump 4 levels up to project root
cd /d %~dp0..\..\..\..
php src\StartGateway\Server\start_register.php src\StartGateway\Server\start_gateway.php tests\StartGateway\chat\start_business.php
pause
