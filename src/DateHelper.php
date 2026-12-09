<?php

namespace Wenhao\Wrap;

/**
 * 日期时间工具类
 *
 * 全部为静态方法，无需实例化：
 *
 *   use Wenhao\Wrap\DateHelper;
 *
 *   DateHelper::getFormatDateTime('Y-m-d', '2026-12-09');  // 格式化日期
 *   DateHelper::getCurrentMonth();                          // 本月起止
 *   DateHelper::getWeekRange('2026-12-09');                 // 所在周的周一/周日
 */
class DateHelper
{
    /**
     * 格式化日期时间
     *
     * - $date 传日期字符串（如 '2026-12-09 10:00:00'），留空取当前时间
     * - $date 为无效日期时，返回当前时间的格式化结果
     * - 注意：只支持日期字符串，不支持直接传时间戳
     *
     * @param string $fmt  日期格式（date() 函数格式，默认 Y-m-d H:i:s）
     * @param string $date 日期字符串，留空取当前时间
     * @return string 格式化后的日期时间
     */
    public static function getFormatDateTime(string $fmt = "Y-m-d H:i:s", string $date = ""): string
    {
        $strtotime = is_int($date) ? $date : strtotime($date);

        if ($strtotime < 0) {
            $strtotime = 0;
            return date($fmt, $strtotime);
        }
        return $strtotime ? date($fmt, $strtotime) : date($fmt);
    }


    /**
     * 获取某月的起止时间
     *
     * 返回示例：
     *   ['start' => '2026-12-01 00:00:00', 'end' => '2026-12-31 23:59:59']
     *
     * @param string $date 日期字符串（取其所在月份），留空取当前月
     * @return array 包含 start / end 两个键，格式 Y-m-d H:i:s
     */
    public static function getCurrentMonth(string $date = ''): array
    {
        $timestamp  = self::getFormatDateTime("Y-m", $date);
        $timestamp  = strtotime($timestamp);
        $start_time = date('Y-m-1 00:00:00', $timestamp);
        $mdays      = date('t', $timestamp);
        $end_time   = date('Y-m-' . $mdays . ' 23:59:59', $timestamp);
        return [
            'start' => self::getFormatDateTime("Y-m-d H:i:s", $start_time),
            'end'   => self::getFormatDateTime("Y-m-d H:i:s", $end_time),
        ];
    }

    /**
     * 获取两个日期之间的所有日期（含首尾两天）
     *
     * 返回示例：
     *   getDateFromRange('2026-12-01', '2026-12-03')
     *   => ['2026-12-01', '2026-12-02', '2026-12-03']
     *
     * @param string|null $start_date 开始日期，格式 Y-m-d
     * @param string|null $end_date   结束日期，格式 Y-m-d
     * @return array 日期列表，格式 Y-m-d；任一参数为空或结束早于开始时返回空数组
     */
    public static function getDateFromRange(string $start_date = null, string $end_date = null): array
    {
        if (empty($start_date) || empty($end_date)) {
            return [];
        }
        $stimestamp = strtotime($start_date);
        $etimestamp = strtotime($end_date);
        $days       = ($etimestamp - $stimestamp) / 86400 + 1;
        $date       = array();
        for ($i = 0; $i < $days; $i++) {
            $date[] = date('Y-m-d', $stimestamp + (86400 * $i));
        }
        return $date;
    }


    /**
     * 获取某日期所在自然周的起止日期（周一 ~ 周日）
     *
     * 返回示例：
     *   getWeekRange('2026-12-09') => ['2026-12-07', '2026-12-13']
     *
     * @param string $date 日期字符串，留空取本周
     * @return array [周一日期, 周日日期]，格式 Y-m-d
     */
    public static function getWeekRange(string $date = ''): array
    {
        $date = $date ?: self::getFormatDateTime('Y-m-d');
        $w    = date('N', strtotime($date));

        $week_start = date('Y-m-d', strtotime("$date -" . ($w - 1) . ' days'));
        $week_end   = date('Y-m-d', strtotime("$week_start +6 days"));

        return [$week_start, $week_end];
    }


    /**
     * 获取某年份的起止完整时间
     *
     * 返回示例：
     *   yearRange('2026') => ['2026-01-01 00:00:00', '2026-12-31 23:59:59']
     *
     * @param string $date 4 位年份字符串（如 '2026'），注意不要传完整日期
     * @return array [年初时间, 年末时间]，格式 Y-m-d H:i:s
     */
    public static function yearRange(string $date = ''): array
    {
        $timestamp_start_year = mktime(0, 0, 0, 1, 1, $date);
        $timestamp_end_year   = mktime(23, 59, 59, 12, 31, $date);
        $start_year           = date('Y-m-d H:i:s', $timestamp_start_year);
        $end_year             = date('Y-m-d H:i:s', $timestamp_end_year);
        return [$start_year, $end_year];
    }
}
