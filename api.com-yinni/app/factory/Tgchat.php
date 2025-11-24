<?php

namespace app\factory;

class Tgchat
{

//    风控预警
    const TYPE_YUJJIN = '预警类型';
//    上游错误
    const SUPPLIER_ERROR = '上游错误';

    public static function getWarnChatId($adminId = null, $type = null)
    {
//        技术员的特别报错群
        $groupsConfig = config('telegram.groups', []);
        $technicalGroupId = $groupsConfig['technical_monitor_id'] ?? '-4817287973';
        $adminIds = config('telegram.admin_ids', []);

        if (!empty($adminIds) && in_array($adminId, $adminIds)) {
            return $technicalGroupId;
        }

        $dev = function_exists('env') ? env('app.dev', false) : false;

        if ($dev) {
            $development = $groupsConfig['development'] ?? [];
            return self::pickGroupId($development, $type, $technicalGroupId);
        }

        $country = function_exists('env') ? env('app.country', 'cn') : 'cn';
        return self::getRunWarnChatId($country, $type, $technicalGroupId);
    }

    private static function getRunWarnChatId($country, $type, $fallback)
    {
        $groupsConfig = config('telegram.groups', []);
        $regionMap = $groupsConfig['regions'] ?? [];
        $groupSet = $regionMap[$country] ?? ($groupsConfig['default'] ?? []);
        return self::pickGroupId($groupSet, $type, $fallback);
    }

    private static function pickGroupId(array $groupSet, ?string $type, string $fallback): string
    {
        if ($type === self::TYPE_YUJJIN) {
            return $groupSet['risk'] ?? $fallback;
            }
        if ($type === self::SUPPLIER_ERROR) {
            return $groupSet['supplier'] ?? $fallback;
            }
        return $groupSet['risk'] ?? $fallback;
    }
}
