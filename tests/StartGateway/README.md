# tests/StartGateway 演示目录

模拟一个"项目侧"如何使用 wenhao/base-wrap 的 StartGateway 封装。

## 文件说明

| 文件 | 角色 |
|---|---|
| `MyEvents.php` | 继承示范：事件子类，实现 `auth()` 验 token（规则 `token-{uid}`） |
| `MyChat.php` | 继承示范：发消息子类（空壳，全部继承包内 Chat） |
| `start_businessworker.php` | 演示 BusinessWorker，eventHandler 指向 MyEvents |
| `start.php` | **Linux 统一入口：一条命令同时启动三个服务** |
| `start_for_win.bat` | **Windows 双击：一条命令同时启动三个服务** |
| `client.php` | 模拟客户端：连 WS -> auth -> 等消息 |
| `send.php` | 模拟 HTTP 侧：sendToUidOr 推送 / 离线兜底 |

## 一键启动三个服务

**Windows**：双击 `tests/StartGateway/start_for_win.bat`
（一条命令列出三个启动文件：包内 Register + 包内 Gateway + tests 的 BusinessWorker）

**Linux**：

```bash
php tests/StartGateway/start.php start
```

> Workerman 在 Windows 有"一个 PHP 文件只能跑一个 Worker"的限制，
> 所以 Windows 是一条命令列三个文件、由 Workerman 分别拉起；
> Linux 则在一个脚本里 require 三个启动文件一次启动。
> 三个服务会在同一个窗口滚动输出日志。

## 验证全链路

三服务跑起来后，另开两个窗口：

```bash
php tests/StartGateway/client.php 1001 token-1001   # 客户端鉴权在线
php tests/StartGateway/send.php 1001 你好           # HTTP 侧推送 -> 客户端实时收到
php tests/StartGateway/send.php 9999 离线消息        # 演示离线兜底
```

## 用包内默认三服务（不带 MyEvents）

双击 `src/StartGateway/Start/start_for_win.bat`，eventHandler 指向包内
Events（auth() 默认返回 false，所有 token 都会被拒绝，仅用于看服务结构）。
