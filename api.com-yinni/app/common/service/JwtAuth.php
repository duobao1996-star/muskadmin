<?php
// +----------------------------------------------------------------------
// | JWT验签服务：https://packagist.org/packages/firebase/php-jwt
// +----------------------------------------------------------------------

namespace app\common\service;

use app\exception\RunErrorException;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtAuth
{
    /**
     * JWT解析缓存，避免重复解析
     */
    private static $payloadCache = null;
    

    /**
     * 是否到了刷新Token
     */
    public static function isRefreshToken(string $token, array $data)
    {
        $decoded = self::parse($token);
        if ($decoded !== null) {
            $exp = $decoded['exp'];
            $time = time();
            if ($exp - $time <= bcmul(config('jwt.refresh_ttl'), 60)) {
                return true;
            }
        }
        return false;
    }

    /**
     * 解析token
     */
    public static function parse(string $token)
    {
        try {
            // 当签名和验证服务器之间存在时钟偏移时间时，添加一个时间余地来考虑
            JWT::$leeway = config('jwt.leeway');

            $decoded = JWT::decode($token, new Key(config('jwt.secret'), 'HS256'));
            return (array)$decoded;
        } catch (Exception $e) {
            // 记录JWT解析错误的详细信息
            \think\facade\Log::write("JWT解析异常: " . $e->getMessage() . " Token: " . substr($token, 0, 20) . "...", 'error');
            return null;
        }
    }

    /**
     * 生成token
     */
    public static function token(array $data)
    {
        // 定义官方字段
        $time = time();
        $payload = [
            'iis'  => '',
            // issuer签发人,可以为空
            'exp'  => bcadd($time, bcmul(config('jwt.ttl'), 60)),
            // expiration time过期时间
            'sub'  => '',
            // subjet主题
            'aud'  => request()->host(),
            // audience受众，即面向的用户，可以为空
            'nbf'  => $time,
            // Not Before生效时间，比如设置 time + 30，表示当前时间30秒后才能使用
            'iat'  => $time,
            // Issued At签发时间
            'jti'  => '',
            // JWT ID编号
            'data' => $data
        ];
        return JWT::encode($payload, config('jwt.secret'), 'HS256');
    }

    /**
     * 一定经过中间件验证后的
     * @return mixed
     */
    public static function getId()
    {

        $payLoad = self::getPayLoad();
        return $payLoad['data']->id;

    }

    private static function getPayLoad()
    {
        // 如果已经解析过，直接返回缓存
        if (self::$payloadCache !== null) {
            return self::$payloadCache;
        }
        
        try {
            $jwt = request()->header('Authorization');
            
            // 检查Authorization header是否存在
            if (empty($jwt)) {
                throw new RunErrorException("请重新登录#01 - 缺少Authorization头");
            }
            
            // 处理Bearer前缀
            if (strpos($jwt, 'Bearer ') === 0) {
                $jwt = substr($jwt, 7); // 移除 "Bearer " 前缀
            }
            
            // 只在调试模式下记录详细日志
            if (config('app.debug')) {
                \think\facade\Log::write("JWT调试 - Authorization头长度: " . strlen($jwt), 'debug');
            }
            
            $payLoad = JwtAuth::parse($jwt);
            
            // 检查token解析是否成功
            if ($payLoad === null) {
                if (config('app.debug')) {
                    \think\facade\Log::write("JWT调试 - Token解析失败，可能已过期或格式错误", 'debug');
                }
                throw new RunErrorException("请重新登录#02 - Token解析失败");
            }
            
            // 只在调试模式下记录详细日志
            if (config('app.debug')) {
                \think\facade\Log::write("JWT调试 - Payload解析成功: " . json_encode($payLoad), 'debug');
            }
            
            // 检查data字段是否存在
            if (empty($payLoad['data'])) {
                if (config('app.debug')) {
                    \think\facade\Log::write("JWT调试 - Payload中data字段为空", 'debug');
                }
                throw new RunErrorException("请重新登录#03 - Token数据缺失");
            }
            
            // 检查role字段是否存在
            if (empty($payLoad['data']->role)) {
                if (config('app.debug')) {
                    \think\facade\Log::write("JWT调试 - Payload中role字段为空: " . json_encode($payLoad['data']), 'debug');
                }
                throw new RunErrorException("请重新登录#03 - 用户角色信息缺失");
            }
            
            if (config('app.debug')) {
                \think\facade\Log::write("JWT调试 - 认证成功，用户ID: " . $payLoad['data']->id . ", 角色: " . $payLoad['data']->role, 'debug');
            }
            
            // 缓存解析结果
            self::$payloadCache = $payLoad;
            return $payLoad;
        } catch (RunErrorException $e) {
            // 重新抛出业务异常
            throw $e;
        } catch (Exception $e) {
            // 记录详细错误信息用于调试
            \think\facade\Log::write("JWT解析错误: " . $e->getMessage() . " 文件: " . $e->getFile() . " 行号: " . $e->getLine(), 'error');
            throw new RunErrorException("请重新登录#04 - 系统错误");
        }
    }

    public static function getRole()
    {
        $payLoad = self::getPayLoad();
        return $payLoad['data']->role;

    }

//$role = JwtAuth::getRole();

    public static function checkIp()
    {
        $payLoad = self::getPayLoad();
        $role = JwtAuth::getRole();
        if ($payLoad['data']->ip !== getRealIp()) {
            $aId = self::getId();
            if ($aId !== 5 ){
                // throw new  RunErrorException("当前的环境的ip已发生变化，为了您的账号安全请重新登录#03");
            }
            if ($role =='mch'){
                 throw new  RunErrorException("当前的环境的ip已发生变化，为了您的账号安全请重新登录#03");
            }

        }

    }

    /**
     * 清理JWT缓存
     * 在用户登出或token更新时调用
     */
    public static function clearCache()
    {
        self::$payloadCache = null;
    }

    /**
     * 重置Token时清理缓存
     */
    public static function resetToken(string $token, array $data): ?string
    {
        $bool = self::isRefreshToken($token, $data);
        if ($bool) {
            // 重置token时清理缓存
            self::clearCache();
            return self::token($data);
        }
        return null;
    }


}
