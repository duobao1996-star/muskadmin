<?php

namespace app\factory;

use Predis\Client;

class RedisFactory
{

    /**
     * 设置key  过期时间
     * @param string $key
     * @param int $int
     * @return void
     */
    public static function expireKey(string $key, int $int)
    {
        $client = self::getClient();
        $client->expire($key, $int);
    }

    /**
     * 获取Redis客户端（连接池优化）
     * @return Client
     */
    public static function getClient()
    {
        static $client = null;
        
        if ($client === null) {
            // 默认读取 .env 中的 Redis 配置，便于统一管理
            $host = function_exists('env') ? env('redis.hostname', '127.0.0.1') : '127.0.0.1';
            $port = function_exists('env') ? env('redis.hostport', env('redis.port', 6379)) : 6379;
            $password = function_exists('env') ? env('redis.password', '') : '';
            $database = function_exists('env') ? env('redis.database', 0) : 0;
            $username = function_exists('env') ? env('redis.username', null) : null;
            
            $config = [
                'scheme'   => 'tcp',
                'host'     => $host,
                'port'     => $port,
                'password' => $password,
                'database' => $database,
                'options'  => [
                    'persistent' => true, // 持久连接
                    'timeout' => 5,
                    'read_write_timeout' => 5,
                ]
            ];
            if (!empty($username)) {
                $config['username'] = $username;
            }
            
            $client = new Client($config);
        }
        
        return $client;
    }

    /**
     * 获取锁（优化版本）
     * @param string $key 锁的键名
     * @param int $timeout 超时时间（秒），默认15秒 - 推荐选择
     * @return bool
     */
    public static function getLockKey(string $key, int $timeout = 15)
    {
        $predis = self::getClient();
        
        // 使用原子操作：SET key value NX EX timeout
        $res = $predis->set($key, 1, 'NX', 'EX', $timeout);
        
        // Predis返回Status对象，需要转换为字符串比较
        if ($res && (string)$res === 'OK') {
            // 简化日志记录，避免依赖问题
            error_log('Redis锁获取成功: ' . $key . ', timeout=' . $timeout);
            return true;
        } else {
            $ttl = $predis->ttl($key);
            error_log('Redis锁获取失败: ' . $key . ', TTL=' . $ttl);
            return false;
        }
    }

    /**
     * 释放锁
     * @param string $key 锁的键名
     * @return bool
     */
    public static function delLock(string $key)
    {
        $predis = self::getClient();
        $res = $predis->del($key);
        error_log('Redis锁释放: ' . $key . ', result=' . $res);
        return $res > 0;
    }

    /**
     * 检查锁状态
     * @param string $key 锁的键名
     * @return array
     */
    public static function checkLockStatus(string $key)
    {
        $predis = self::getClient();
        $exists = $predis->exists($key);
        $ttl = $predis->ttl($key);
        
        return [
            'exists' => (bool)$exists,
            'ttl' => $ttl,
            'status' => $exists ? 'locked' : 'free',
            'expires_in' => $ttl > 0 ? $ttl : 0
        ];
    }

    /**
     * 强制释放锁（紧急情况使用）
     * @param string $key 锁的键名
     * @return bool
     */
    public static function forceUnlock(string $key)
    {
        $predis = self::getClient();
        $res = $predis->del($key);
        error_log('强制释放锁: ' . $key . ', result=' . $res);
        return $res > 0;
    }

    /**
     * 清理所有锁（调试用）
     * @param string $pattern 锁的模式，如 "MCH:MoneyAction:*"
     * @return int 清理的锁数量
     */
    public static function clearLocks(string $pattern = "MCH:MoneyAction:*")
    {
        $predis = self::getClient();
        $keys = $predis->keys($pattern);
        $count = 0;
        
        foreach($keys as $key) {
            $ttl = $predis->ttl($key);
            if ($ttl > 0) {
                $predis->del($key);
                $count++;
                error_log('清理锁: ' . $key . ', TTL=' . $ttl);
            }
        }
        
        error_log('锁清理完成: pattern=' . $pattern . ', count=' . $count);
        return $count;
    }
}