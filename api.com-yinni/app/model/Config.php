<?php

namespace app\model;

use app\factory\RedisFactory;
use think\Model;

class Config extends Model
{


    public static function setValueByKey($key, $value)
    {
        $res = self::where('key', $key)->update([
            'updated_at' => date('Y-m-d H:i:s'),
            'value'      => $value
        ]);
        self::getCacheValueByKey($key, true);
        return $res;
    }

    public static function getCacheValueByKey(string $string, $clearCache = false)
    {
        $key = "config:" . date('YmdH') . $string;
        $client = RedisFactory::getClient();
        if ($clearCache) {
            $value = null;
        } else {
            $value = (string)$client->get($key);
        }
        if (empty($value)) {
            $value = self::getValueByKey($string);
            $client->set($key, $value);
            RedisFactory::expireKey($key, 60);
        }
        return $value;
    }

    public static function getValueByKey(string $string)
    {
        return self::where('key', $string)->value('value');
    }

    public static function getCacheValueById($id, $clearCache = false)
    {
        $info = self::find($id);
        if (!$info) {
            throw new \RuntimeException("配置ID {$id} 不存在");
        }
        $configKey = (string)$info->key;
        if ($configKey === '') {
            throw new \RuntimeException("配置ID {$id} 缺少 key 字段");
        }
        return self::getCacheValueByKey($configKey, $clearCache);
    }
}
