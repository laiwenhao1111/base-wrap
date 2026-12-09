<?php

namespace Wenhao\Wrap;

/**
 * 通用数据回填引擎
 *
 * 包本身不依赖任何业务模型。使用方式：项目里写一个子类覆盖 fillCondition()，
 * 提供本项目的填充配置，其余方法全部继承，无需注册：
 *
 *   class FillData extends \Wenhao\Wrap\FillData
 *   {
 *       const FILL_USER_DATA_BY_ID = 'user_data_by_id';
 *
 *       protected static function fillCondition(): array
 *       {
 *           return [
 *               self::FILL_USER_DATA_BY_ID => [
 *                   'fills'          => ['user_data_account', ...],
 *                   'main_table_key' => 'user_id',
 *                   'link_table_key' => 'user_id',
 *                   'map_key'        => 'user_data_id',
 *                   'baseQuery'      => SysUserModel::find()->select([
 *                       'user_id as user_data_id',
 *                       'account as user_data_account',
 *                       ...
 *                   ])->where(['deleted' => NO_TIME]),
 *               ],
 *           ];
 *       }
 *   }
 *
 *   // 业务代码直接调用子类：
 *   \common\components\FillData::getOne($id, 'user_data_by_id');
 */
class FillData
{
    /**
     * 填充配置（子类覆盖此方法）
     *
     * 返回格式：
     * [
     *     'fill_name' => [
     *         'fills'          => ['field_a', 'field_b'],   // 要回填的字段
     *         'main_table_key' => 'id',                     // 主表的主键
     *         'link_table_key' => 'mid',                    // 主表里存关联 id 的字段
     *         'map_key'        => 'member_data_id',         // 查询结果里的主键别名
     *         'baseQuery'      => XxxModel::find()->select([...])->where([...]),  // 查询骨架
     *     ],
     * ]
     *
     * 注意：select 的别名必须与 fills / map_key 严格对应。
     *
     * @return array
     */
    protected static function fillCondition(): array
    {
        return [];
    }

    /**
     * 单条查询
     * @param        $id
     * @param string $fillName
     * @return array
     */
    public static function getOne($id, string $fillName): array
    {
        $id = (int)$id;
        if (empty($id)) {
            return [];
        }
        return static::fillCondition()[$fillName]['baseQuery']
            ->andWhere([self::meta($fillName, 'main_table_key') => $id])
            ->asArray()->one() ?: [];
    }

    /**
     * 批量查询，返回 map
     * @param array  $ids
     * @param string $fillName
     * @return array
     */
    public static function getMap(array $ids, string $fillName): array
    {
        if (empty($ids)) {
            return [];
        }
        $ids    = array_unique($ids);
        $mapKey = self::meta($fillName, 'map_key');
        $rows   = static::fillCondition()[$fillName]['baseQuery']
            ->andWhere([self::meta($fillName, 'main_table_key') => $ids])
            ->asArray()->all();
        return array_column($rows, null, $mapKey);
    }

    /**
     * 单条回填（原地改，返回 void）
     * @param array  $data
     * @param array  $item
     * @param string $fillName
     * @return void
     */
    public static function fillOne(array $data, array &$item, string $fillName): void
    {
        self::applyFill($data, $item, $fillName);
    }

    /**
     * 批量回填（按 link_table_key 自动从 dataMap 取对应行，原地改 $item）
     * @param array  $dataMap
     * @param array  $item
     * @param string $fillName
     * @return void
     */
    public static function fillMap(array $dataMap, array &$item, string $fillName): void
    {
        $linkKey = self::meta($fillName, 'link_table_key');

        $link_table_id = $item[$linkKey] ?? 0;
        $row           = empty($link_table_id) ? [] : ($dataMap[$link_table_id] ?? []);

        self::applyFill($row, $item, $fillName);
    }

    /**
     * 回填的公共方法
     * @param array  $dataSet
     * @param array  $item
     * @param string $fillName
     * @return void
     */
    private static function applyFill(array $dataSet, array &$item, string $fillName): void
    {
        $fills = self::meta($fillName, 'fills');
        if (empty($fills)) {
            return;
        }
        foreach ($fills as $field) {
            $item[$field] = $dataSet[$field] ?? '';
        }
    }

    /**
     * 获取 字段查询
     * @param string $fillName
     * @param string $key
     * @return mixed|string
     */
    private static function meta(string $fillName, string $key)
    {
        return static::fillCondition()[$fillName][$key] ?? '';
    }
}
