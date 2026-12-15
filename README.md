# wenhao/base-wrap

通用 PHP 工具包。包含：

- **FillData**：通用数据回填引擎。包本身不依赖任何业务模型，各项目 composer 引入后，
  写一个子类覆盖 `fillCondition()` 注册本项目的填充类型，即可使用统一的查询 + 回填 API。
- **DateHelper**：日期时间工具类（格式化、月/周/年起止、日期区间遍历）。

## 安装

```bash
composer require wenhao/base-wrap
```

> 私有包需要在项目的 composer.json 里加仓库源：
>
> ```json
> "repositories": [
>     { "type": "vcs", "url": "https://github.com/laiwenhao1111/base-wrap.git" }
> ]
> ```

## 项目侧子类（放在 common/components/ 等公共位置，写一次即可）

```php
<?php

namespace common\components;

use common\models\MemberModel;
use common\models\oa\SysUserModel;
use Wenhao\Wrap\FillData as BaseFillData;

class FillData extends BaseFillData
{
    const FILL_USER_DATA_BY_ID   = 'user_data_by_id';
    const FILL_MEMBER_DATA_BY_ID = 'member_data_by_id';

    /**
     * 填充配置：只需覆盖这一个方法，其余方法全部继承
     * 注意：baseQuery 里 select 的别名必须与 fills / map_key 严格对应
     */
    protected static function fillCondition(): array
    {
        return [
            self::FILL_USER_DATA_BY_ID => [
                'fills'          => [
                    'user_data_account',
                    'user_data_username',
                    'user_data_avatar',
                    'user_data_name',
                    'user_data_nickname',
                ],
                'main_table_key' => 'user_id',
                'link_table_key' => 'user_id',
                'map_key'        => 'user_data_id',
                'baseQuery'      => SysUserModel::find()->select([
                    'user_id as user_data_id',
                    'company_id as user_data_company_id',
                    'dept_id as user_data_dept_id',
                    'roles as user_data_roles',
                    'account as user_data_account',
                    'username as user_data_username',
                    'avatar as user_data_avatar',
                    'name as user_data_name',
                    'nickname as user_data_nickname',
                ])->where(['deleted' => NO_TIME]),
            ],

            self::FILL_MEMBER_DATA_BY_ID => [
                'fills'          => [
                    'member_data_mobile',
                    'member_data_nickname',
                    'member_data_realname',
                    'member_data_avatar',
                ],
                'main_table_key' => 'id',
                'link_table_key' => 'mid',
                'map_key'        => 'member_data_id',
                'baseQuery'      => MemberModel::find()->select([
                    'id as member_data_id',
                    'mobile as member_data_mobile',
                    'nickname as member_data_nickname',
                    'realname as member_data_realname',
                    'avatar as member_data_avatar',
                ])->where(['deleted_at' => NO_TIME]),
            ],
        ];
    }
}
```

## 使用（业务代码里直接调用子类）

```php
use common\components\FillData;

// 单条查询
$user = FillData::getOne($userId, FillData::FILL_USER_DATA_BY_ID);

// 批量查询，返回以 map_key 为键的 map
$userMap = FillData::getMap($userIds, FillData::FILL_USER_DATA_BY_ID);

// 单条回填（原地改 $item）
FillData::fillOne(FillData::getOne($row['user_id'], FillData::FILL_USER_DATA_BY_ID), $row, FillData::FILL_USER_DATA_BY_ID);

// 批量回填（原地改每个 $item）：先批量查，再逐条回填
$userMap   = FillData::getMap(array_column($list, 'user_id'), FillData::FILL_USER_DATA_BY_ID);
$memberMap = FillData::getMap(array_column($list, 'mid'),     FillData::FILL_MEMBER_DATA_BY_ID);
foreach ($list as &$item) {
    FillData::fillMap($userMap,   $item, FillData::FILL_USER_DATA_BY_ID);
    FillData::fillMap($memberMap, $item, FillData::FILL_MEMBER_DATA_BY_ID);
}
unset($item);
```

## 方法一览

| 方法 | 说明 |
|---|---|
| `fillCondition()` (protected) | 子类覆盖，提供填充配置（唯一需要写的东西） |
| `getOne($id, $fillName)` | 单条查询 |
| `getMap($ids, $fillName)` | 批量查询，返回 map |
| `fillOne($data, &$item, $fillName)` | 单条回填 |
| `fillMap($dataMap, &$item, $fillName)` | 按 map 回填单条 |

## DateHelper 日期工具

```php
use Wenhao\Wrap\DateHelper;

// 格式化日期时间（留空取当前时间，无效日期兜底返回当前时间）
DateHelper::getFormatDateTime('Y-m-d', '2026-12-09');

// 某月的起止时间
DateHelper::getCurrentMonth('2026-12-09');
// => ['start' => '2026-12-01 00:00:00', 'end' => '2026-12-31 23:59:59']

// 两个日期之间的所有日期（含首尾）
DateHelper::getDateFromRange('2026-12-01', '2026-12-03');
// => ['2026-12-01', '2026-12-02', '2026-12-03']

// 某日期所在自然周（周一 ~ 周日），留空取本周
DateHelper::getWeekRange('2026-12-09');
// => ['2026-12-07', '2026-12-13']

// 某年份的起止完整时间（注意：参数传 4 位年份，如 '2026'）
DateHelper::yearRange('2026');
// => ['2026-01-01 00:00:00', '2026-12-31 23:59:59']
```

| 方法 | 说明 |
|---|---|
| `getFormatDateTime($fmt, $date)` | 格式化日期时间，`$date` 留空取当前时间 |
| `getCurrentMonth($date)` | 某月起止时间，返回 `['start', 'end']` |
| `getDateFromRange($start, $end)` | 日期区间内所有日期（含首尾），格式 Y-m-d |
| `getWeekRange($date)` | 所在自然周起止，返回 `[周一, 周日]` |
| `yearRange($date)` | 年份起止时间，参数为 4 位年份字符串 |

## 说明

- 单条查询的 id 会先转 int，非正整数（0、null 等）返回空数组。
- 批量查询的 ids 会自动 `array_unique` 去重。
- 回填字段缺省时统一填空字符串 `''`，保证键存在。
- 未在 `fillCondition()` 中定义的类型会直接报错（undefined index），方便及早发现配置遗漏。

---

# Workman：GatewayWorker 封装（WS 推送）

目录结构（对齐官方 demo 文件名，拆成 Start / Server 两层）：

```
src/Workman/
├── Start/                          # 统一入口层
│   ├── start.php                   # Linux 统一启动：php start.php start -d
│   └── start_for_win.bat           # Windows 双击启动三个服务
├── Server/                         # 服务与事件层
│   ├── start_register.php          # Register（指挥台，1236）
│   ├── start_gateway.php           # Gateway（对外 WS，18800/ws/bridge）
│   ├── start_businessworker.php    # BusinessWorker（eventHandler 在这里指到项目子类）
│   └── Events.php                  # 事件骨架：auth 鉴权 + bindUid + 心跳 + 钩子（无业务）
└── Chat.php                        # HTTP 侧发消息 API（sendToUid / sendToGroup / ...）
```

## 使用步骤

1. **继承 Events**：项目侧子类实现 `auth($token)`（查库得 uid），其余钩子按需覆写：

```php
class MyEvents extends \Wenhao\Wrap\StartGateway\Server\Events
{
    protected static function auth($token)
    {
        return Db::table('user_token')->where('token', $token)->value('uid') ?: false;
    }
}
```

2. **改 eventHandler**：`Server/start_businessworker.php` 里
   `$worker->eventHandler = '\App\Ws\MyEvents';`

3. **客户端连接**：连 `ws://主机:18800/ws/bridge`，首包发
   `{"type":"auth","token":"xxx"}` → 收到 `auth_ok` 即已绑定 uid；
   之后每 20~30 秒发 `{"type":"ping"}` 维持心跳。

4. **HTTP 侧发消息**（Yii / ThinkPHP / Laravel 控制器里，先落库再推送）：

```php
use Wenhao\Wrap\StartGateway\Chat;

Chat::sendToUid($toUid, ['from' => $from, 'msg' => $msg]);          // 在线推送
Chat::sendToUidOr($toUid, $data, function ($uid, $payload) {        // 离线兜底
    // 标记未读等
});
Chat::sendToGroup($group, $data);                                   // 群发
Chat::isUidOnline($uid);                                            // 在线判断
```

## 启动命令

```bash
# Windows：双击 src/Workman/Start/start_for_win.bat
# Linux：
php src/Workman/Start/start.php start -d     # 统一启动三服务
php src/Workman/Start/start.php stop         # 停止
php src/Workman/Start/start.php status       # 状态
```

> 拆机部署（WS 服务独立一台机）时，HTTP 侧改用 gatewayclient：
> `Chat::setRegisterAddress('远程IP:1236')` 并把 Chat 的 `use` 换成
> `GatewayClient\Gateway`，其余代码零改动。

演示见 `tests/README.md`。
