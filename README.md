# wenhao/base-wrap

通用数据回填引擎。包本身不依赖任何业务模型，各项目 composer 引入后，
写一个子类覆盖 `fillCondition()` 注册本项目的填充类型，即可使用统一的查询 + 回填 API。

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

## 说明

- 单条查询的 id 会先转 int，非正整数（0、null 等）返回空数组。
- 批量查询的 ids 会自动 `array_unique` 去重。
- 回填字段缺省时统一填空字符串 `''`，保证键存在。
- 未在 `fillCondition()` 中定义的类型会直接报错（undefined index），方便及早发现配置遗漏。
