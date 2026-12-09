<?php

namespace Wenhao\Wrap;

use Closure;
use InvalidArgumentException;

/**
 * 通用数据回填引擎
 *
 * 包本身不依赖任何业务模型。各项目在使用前先注册自己的填充类型：
 *
 *   FillData::registerAll([
 *       'user_data_by_id' => [
 *           'query'          => fn() => SysUserModel::find()->select([...])->where(['deleted' => NO_TIME]),
 *           'fills'          => ['user_data_account', 'user_data_username', ...],
 *           'main_table_key' => 'user_id',
 *           'link_table_key' => 'user_id',
 *           'map_key'        => 'user_data_id',
 *       ],
 *   ]);
 *
 * 之后即可使用 getOne / getMap / fillOne / fillMap。
 */
class FillData
{
    /** @var array<string, array> 已注册的填充配置 */
    private static array $configs = [];

    /** 注册单个填充类型（同名覆盖） */
    public static function register(string $fillName, array $config): void
    {
        foreach (['query', 'fills', 'main_table_key', 'link_table_key', 'map_key'] as $required) {
            if (!array_key_exists($required, $config)) {
                throw new InvalidArgumentException("填充类型 [{$fillName}] 缺少配置项: {$required}");
            }
        }
        if (!$config['query'] instanceof Closure) {
            throw new InvalidArgumentException("填充类型 [{$fillName}] 的 query 必须是返回 ActiveQuery 的闭包");
        }
        self::$configs[$fillName] = $config;
    }

    /** 批量注册 */
    public static function registerAll(array $configs): void
    {
        foreach ($configs as $fillName => $config) {
            self::register((string)$fillName, $config);
        }
    }

    /** 注销某个填充类型 */
    public static function unregister(string $fillName): void
    {
        unset(self::$configs[$fillName]);
    }

    /** 是否已注册 */
    public static function has(string $fillName): bool
    {
        return isset(self::$configs[$fillName]);
    }

    /**
     * 单条查询
     * @param mixed  $id
     * @param string $fillName
     * @return array
     */
    public static function getOne($id, string $fillName): array
    {
        $id = self::normalizeId($id);
        if ($id === null) {
            return [];
        }
        return self::baseQuery($fillName)
            ->andWhere([self::meta($fillName, 'main_table_key') => $id])
            ->asArray()->one() ?: [];
    }

    /**
     * 批量查询，返回以 map_key 为键的 map
     * @param array  $ids
     * @param string $fillName
     * @return array
     */
    public static function getMap(array $ids, string $fillName): array
    {
        $ids = self::normalizeIds($ids);
        if (empty($ids)) {
            return [];
        }
        $mapKey = self::meta($fillName, 'map_key');
        $rows   = self::baseQuery($fillName)
            ->andWhere([self::meta($fillName, 'main_table_key') => $ids])
            ->asArray()->all();
        return array_column($rows, null, $mapKey);
    }

    /**
     * 单条回填（原地改 $item，无返回值）
     * @param array  $data    getOne() 的结果
     * @param array  $item    目标数组（引用）
     * @param string $fillName
     */
    public static function fillOne(array $data, array &$item, string $fillName): void
    {
        self::applyFill($data, $item, $fillName);
    }

    /**
     * 批量回填（按 link_table_key 自动从 dataMap 取对应行，原地改 $item）
     * @param array  $dataMap getMap() 的结果
     * @param array  $item    目标数组（引用）
     * @param string $fillName
     */
    public static function fillMap(array $dataMap, array &$item, string $fillName): void
    {
        $linkKey = self::meta($fillName, 'link_table_key');
        $id      = self::normalizeId($item[$linkKey] ?? null);
        $row     = $id === null ? [] : ($dataMap[$id] ?? []);
        self::applyFill($row, $item, $fillName);
    }

    /** 公共查询骨架 */
    private static function baseQuery(string $fillName)
    {
        $config = self::config($fillName);
        /** @var Closure $query */
        $query = $config['query'];
        return $query();
    }

    /** 回填的公共方法 */
    private static function applyFill(array $dataSet, array &$item, string $fillName): void
    {
        $fills = self::meta($fillName, 'fills');
        if (empty($fills)) {
            return;
        }
        foreach ($fills as $field) {
            $v            = $dataSet[$field] ?? '';
            $item[$field] = is_scalar($v) ? (string)$v : '';
        }
    }

    /** @return mixed */
    private static function meta(string $fillName, string $key)
    {
        return self::config($fillName)[$key] ?? '';
    }

    private static function config(string $fillName): array
    {
        if (!isset(self::$configs[$fillName])) {
            throw new InvalidArgumentException("未知的回填数据类型: {$fillName}（请先调用 FillData::register / registerAll）");
        }
        return self::$configs[$fillName];
    }

    /** 单条获取-归一化 id（非正整数返回 null） */
    private static function normalizeId($id): ?int
    {
        $v = filter_var($id, FILTER_VALIDATE_INT);
        return ($v === false || $v <= 0) ? null : $v;
    }

    /** 多条数据-去重 id */
    private static function normalizeIds(array $ids): array
    {
        $out = [];
        foreach ($ids as $id) {
            $v = self::normalizeId($id);
            if ($v !== null) {
                $out[$v] = true; // 自动去重
            }
        }
        return array_keys($out);
    }


    /** 是否已注册 */
    public static function test(string $fillName): bool
    {
        return isset(self::$configs[$fillName]);
    }

}
