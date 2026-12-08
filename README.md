# wenhao/wrap

通用数据回填引擎。包本身不依赖任何业务模型，各项目 composer 引入后，
在自己的公共配置里注册填充类型，即可使用统一的查询 + 回填 API。

## 安装

```bash
composer require wenhao/base-wrap
```

> 如果是私有包，先在项目的 composer.json 里加仓库源：
>
> ```json
> "repositories": [
>     { "type": "vcs", "url": "https://你的git地址/wenhao-wrap.git" }
> ]
> ```

## 项目侧注册（放在公共配置 / bootstrap 里，执行一次即可）

```php
use common\models\MemberModel;
use common\models\oa\SysUserModel;
use Wenhao\Wrap\FillData;

FillData::registerAll([
    'user_data_by_id' => [
        'query'          => fn() => SysUserModel::find()->select([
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
    ],

    'member_data_by_id' => [
        'query'          => fn() => MemberModel::find()->select([
            'id as member_data_id',
            'mobile as member_data_mobile',
            'nickname as member_data_nickname',
            'realname as member_data_realname',
            'avatar as member_data_avatar',
        ])->where(['deleted_at' => NO_TIME]),
        'fills'          => [
            'member_data_mobile',
            'member_data_nickname',
            'member_data_realname',
            'member_data_avatar',
        ],
        'main_table_key' => 'id',
        'link_table_key' => 'mid',
        'map_key'        => 'member_data_id',
    ],
]);
```

## 使用

```php
use Wenhao\Wrap\FillData;

// 单条查询
$user = FillData::getOne($userId, 'user_data_by_id');

// 批量查询，返回以 map_key 为键的 map
$userMap = FillData::getMap($userIds, 'user_data_by_id');

// 单条回填（原地改 $item）
FillData::fillOne(FillData::getOne($row['user_id'], 'user_data_by_id'), $row, 'user_data_by_id');

// 批量回填（按 link_table_key 自动匹配，原地改每个 $item）
$userMap = FillData::getMap(array_column($list, 'user_id'), 'user_data_by_id');
foreach ($list as &$item) {
    FillData::fillMap($userMap, $item, 'user_data_by_id');
}
unset($item);
```

## 说明

- id 归一化：非正整数一律视为无效（返回空 / 跳过），批量时自动去重。
- 回填字段缺省时统一填空字符串 `''`，保证键存在。
- 未注册的类型调用会抛 `InvalidArgumentException`，方便及早发现配置遗漏。
