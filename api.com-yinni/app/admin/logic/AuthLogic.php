<?php
// +----------------------------------------------------------------------
// | 商家端-Auth逻辑层
// +----------------------------------------------------------------------

namespace app\admin\logic;


use app\common\service\JwtAuth;
use app\exception\ApiValidateException;
use app\exception\RunErrorException;
use app\model\Admin;
use app\model\AdminLoginLog;
use app\model\Config;
use app\model\LoginLog;
use app\model\Mch;
use app\model\MchActionLog;
use app\model\MchChild;
use app\model\TgGroup;
use app\tgbot\logic\Action;
use Exception;
use think\facade\Cache;
use think\facade\Log;

use app\admin\logic\GoogleCode;


class AuthLogic
{
    /**
     * 登录逻辑
     */
    public static function login(array $params)
    {
        // 只在调试模式下记录详细日志
        if (config('app.debug')) {
            Log::write("AuthLogic::login 被调用 - 用户名: " . ($params['name'] ?? 'N/A'), 'info');
        }

        // 优化：一次查询获取所有需要的字段
        $admin = Admin::where('name', $params['name'])
            ->field('id,name,password,status,ip,role,google_bind_at')
            ->findOrEmpty();
        if (!$admin->isEmpty()) {

            if ($admin->role === 'admin') {
                
           
                // 本地开发环境，允许localhost访问
                if (empty($params['domain']) || $params['domain'] === 'localhost' || $params['domain'] === '127.0.0.1') {
                    // 本地开发，跳过域名验证
                } elseif (!in_array($params['domain'], [
                    'localhost',
                    '127.0.0.1',
                    env('app.admin_domain', 'yuenan'),
                    'papa.d86ar5k.my'
                ])) {
                    throw new ApiValidateException('非法参数#01');
                }
            }
            //            状态异常
            if ($admin->status != 1) {
                throw new ApiValidateException('当前账号无法登陆#1');
            }

            $errorTime = AdminLoginLog::getErrorTimesToday($admin->id);
            if ($errorTime >= 3) {

                // 使用现代化的锁定提醒格式
                $lockMessage = self::formatAdminLoginMessage($admin, getRealIp(), 'locked');
                
                // 异步发送锁定提醒消息
                try {
                    \think\facade\Queue::push(\app\job\TgMessage::class, [
                        'message' => $lockMessage,
                        'admin_id' => $admin->id,
                        'type' => 'admin_locked'
                    ], 'TgMessage');
                } catch (Exception $e) {
                    Log::write("锁定提醒加入队列失败: " . $e->getMessage(), 'error');
                }

                Admin::where('name', $params['name'])->update(['status' => 2]);
                throw new ApiValidateException('当前账号无法登陆#1');
            }

            if (empty($admin->ip)) {
                // 使用现代化的IP白名单警告格式
                $ipWarningMessage = self::formatAdminLoginMessage($admin, getRealIp(), 'ip_warning');
                
                // 异步发送IP警告消息
                try {
                    \think\facade\Queue::push(\app\job\TgMessage::class, [
                        'message' => $ipWarningMessage,
                        'admin_id' => $admin->id,
                        'type' => 'admin_ip_warning'
                    ], 'TgMessage');
                } catch (Exception $e) {
                    Log::write("IP警告消息加入队列失败: " . $e->getMessage(), 'error');
                }
                
                // 给超管发送授权消息
                $domain = Config::getValueByKey('admin_api_url');
                // $url = $domain . '/api/Abcdefg/index?key=3b5gd8vL&id=' . $admin->id . '&ip=' . getRealIp();
                $authMessage = self::formatAdminAuthMessage($admin, getRealIp(), null);
                
                // 异步发送授权消息
                try {
                    \think\facade\Queue::push(\app\job\TgMessage::class, [
                        'message' => $authMessage,
                        'admin_id' => 9,
                        'type' => 'admin_auth_request'
                    ], 'TgMessage');
                } catch (Exception $e) {
                    Log::write("授权消息加入队列失败: " . $e->getMessage(), 'error');
                }

                throw new ApiValidateException('请联系客服设置ip白名单' . getRealIp());
            } else {
                $checkRes = checkIpAllow($admin->ip, getRealIp());
                if (!$checkRes) {
                    // 使用现代化的IP白名单警告格式
                    $ipWarningMessage = self::formatAdminLoginMessage($admin, getRealIp(), 'ip_warning');
                    
                    // 异步发送IP警告消息
                    try {
                        \think\facade\Queue::push(\app\job\TgMessage::class, [
                            'message' => $ipWarningMessage,
                            'admin_id' => $admin->id,
                            'type' => 'admin_ip_warning'
                        ], 'TgMessage');
                    } catch (Exception $e) {
                        Log::write("IP警告消息加入队列失败: " . $e->getMessage(), 'error');
                    }
                    
                    // 给超管发送授权消息
                    $domain = Config::getValueByKey('admin_api_url');
                    // $url = $domain . '/api/Abcdefg/index?key=3b5gd8vL&id=' . $admin->id . '&ip=' . getRealIp();
                    $authMessage = self::formatAdminAuthMessage($admin, getRealIp(), null);
                    
                    // 异步发送授权消息
                    try {
                        \think\facade\Queue::push(\app\job\TgMessage::class, [
                            'message' => $authMessage,
                            'admin_id' => 9,
                            'type' => 'admin_auth_request'
                        ], 'TgMessage');
                    } catch (Exception $e) {
                        Log::write("授权消息加入队列失败: " . $e->getMessage(), 'error');
                    }

                throw new ApiValidateException('请联系客服设置ip白名单' . getRealIp());
                }
            }
            if (Config::getCacheValueByKey('admin_login_google_verify')) {
                //            判断是否已经绑定谷歌验证码  已经绑定的必须有谷歌验证码
                if (!empty($admin->google_bind_at)) {
                    // 开发环境或本地环境允许跳过谷歌验证码（仅用于开发调试）
                    $isDev = config('app.debug') || in_array(getRealIp(), ['127.0.0.1', 'localhost', '::1']);
                    $allowSkipGoogle = $isDev && (env('app.ALLOW_SKIP_GOOGLE_CODE', false) || env('ALLOW_SKIP_GOOGLE_CODE', false));
                    
                    if (empty($params['google_code']) && !$allowSkipGoogle) {
                        // 发送谷歌验证码缺失提醒
                        $googleCodeMessage = self::formatAdminLoginMessage($admin, getRealIp(), 'google_code_missing');
                        
                        // 异步发送谷歌验证码缺失提醒
                        try {
                            \think\facade\Queue::push(\app\job\TgMessage::class, [
                                'message' => $googleCodeMessage,
                                'admin_id' => $admin->id,
                                'type' => 'admin_google_missing'
                            ], 'TgMessage');
                        } catch (Exception $e) {
                            Log::write("谷歌验证码缺失提醒加入队列失败: " . $e->getMessage(), 'error');
                        }
                        
                        throw new ApiValidateException('请输入谷歌验证码');
                    }
                    
                    // 如果提供了验证码，则验证；如果允许跳过且未提供，则跳过验证
                    if (!empty($params['google_code'])) {
                        $google = new GoogleCode();
                        if (!$google->checkMchGoogleCode($admin->id, $params['google_code'], 'admin')) {
                            // 发送谷歌验证码错误提醒
                            $googleErrorMessage = self::formatAdminLoginMessage($admin, getRealIp(), 'google_code_error');
                            
                            // 异步发送谷歌验证码错误提醒
                            try {
                                \think\facade\Queue::push(\app\job\TgMessage::class, [
                                    'message' => $googleErrorMessage,
                                    'admin_id' => $admin->id,
                                    'type' => 'admin_google_error'
                                ], 'TgMessage');
                            } catch (Exception $e) {
                                Log::write("谷歌验证码错误提醒加入队列失败: " . $e->getMessage(), 'error');
                            }
                            
                            AdminLoginLog::addLog($admin->id, 'error');
                            throw new ApiValidateException('谷歌验证码错误');
                        }
                    } elseif ($allowSkipGoogle) {
                        // 开发环境允许跳过，记录日志
                        Log::write("开发环境跳过谷歌验证码验证 - AdminID: {$admin->id}, 用户名: {$admin->name}, IP: " . getRealIp(), 'info');
                    }
                }

                if (!password_verify($params['password'], $admin->password)) {
                    // 发送密码错误提醒
                    $passwordErrorMessage = self::formatAdminLoginMessage($admin, getRealIp(), 'password_error');
                    
                    // 异步发送密码错误提醒
                    try {
                        \think\facade\Queue::push(\app\job\TgMessage::class, [
                            'message' => $passwordErrorMessage,
                            'admin_id' => $admin->id,
                            'type' => 'admin_password_error'
                        ], 'TgMessage');
                    } catch (Exception $e) {
                        Log::write("密码错误提醒加入队列失败: " . $e->getMessage(), 'error');
                    }
                    
                    AdminLoginLog::addLog($admin->id, 'error');
                    throw new ApiValidateException('密码错误');
                }
            } else {
                // 没有启用谷歌验证时，直接验证密码
                if (!password_verify($params['password'], $admin->password)) {
                    // 发送密码错误提醒
                    $passwordErrorMessage = self::formatAdminLoginMessage($admin, getRealIp(), 'password_error');
                    
                    // 异步发送密码错误提醒
                    try {
                        \think\facade\Queue::push(\app\job\TgMessage::class, [
                            'message' => $passwordErrorMessage,
                            'admin_id' => $admin->id,
                            'type' => 'admin_password_error'
                        ], 'TgMessage');
                    } catch (Exception $e) {
                        Log::write("密码错误提醒加入队列失败: " . $e->getMessage(), 'error');
                    }
                    
                    AdminLoginLog::addLog($admin->id, 'error');
                    throw new ApiValidateException('密码错误');
                }
            }


            $payloadData['ip'] = getRealIp();
            $payloadData['id'] = $admin->id;
            // 确保管理员role字段有默认值
            $payloadData['role'] = !empty($admin->role) ? $admin->role : 'admin';

            $token = JwtAuth::token($payloadData);
            $expiresIn = bcmul(config('jwt.ttl'), 60);
//            $expiresAt = date('Y-m-d H:i:s', time() + $expiresIn);
//            token一天的有效期
            $expiresAt = date('Y-m-d H:i:s', time() + 86400);

            $admin->jwt_token = $token;
            $admin->jwt_expire_at = $expiresAt;
            $admin->save();

            $data = [
                'token'      => $token,
                'token_name' => config('jwt.header_token_key'),
                'expires_in' => $expiresIn,
                'expires_at' => $expiresAt,
            ];


            // 管理员登录成功后异步发送TG提醒
            try {
                $currentIp = getRealIp();
                $loginMessage = self::formatAdminLoginMessage($admin, $currentIp, 'success');
                
                // 获取目标聊天ID用于调试
                $targetChatId = \app\factory\Tgchat::getWarnChatId($admin->id, \app\factory\Tgchat::TYPE_YUJJIN);
                
                // 异步发送登录提醒消息
                \think\facade\Queue::push(\app\job\TgMessage::class, [
                    'message' => $loginMessage,
                    'admin_id' => $admin->id,
                    'type' => 'admin_login_success'
                ], 'TgMessage');
                
                // 记录调试信息
                Log::write("管理员登录提醒已加入队列 - AdminID: {$admin->id}, 用户名: {$admin->name}, 目标群组: {$targetChatId}, IP: {$currentIp}", 'info');
                
            } catch (Exception $e) {
                Log::write("管理员登录提醒加入队列失败: " . $e->getMessage() . " 文件: " . $e->getFile() . " 行号: " . $e->getLine(), 'error');
                // 不影响登录流程，继续执行
            }


            AdminLoginLog::addLog($admin->id, 'success');
            // 返回数据
            return $data;
        } else {
            $mchModel = new Mch();
            $mch = $mchModel->where('name', $params['name'])->findOrEmpty();

            $errorTime = LoginLog::getErrorTimesToday($mch->id);
            if ($errorTime >= 3) {
                $sendMessage = '商户:' . $mch->id . " 今日登录密码错误超3次,被锁定";
                Action::sendToMch($sendMessage, $mch->id);
                Mch::where('id', $mch->id)->update(['login_status' => 2]);
                throw new ApiValidateException('当前账号无法登陆#1');
            }

            if ($mch->isEmpty()) {
                throw new ApiValidateException('未找到用户');
            }
            //  是否禁用
            if ((int)$mch->status !== Mch::STATUS_1) {
                throw new ApiValidateException('当前状态不可用,请联系客服');
            }

            if (Config::getCacheValueByKey('mch_login_google_verify')) {
//            已经绑定的情况下
                if (!empty($mch->google_bind_at)) {
//            判断是否已经绑定谷歌验证码  已经绑定的必须有谷歌验证码
                    if (empty($params['google_code'])) {
                        throw new ApiValidateException('请输入谷歌验证码');
                    }
                    $google = new GoogleCode();
                    if (!$google->checkMchGoogleCode($mch->id, $params['google_code'], 'mch')) {
                        throw new ApiValidateException('谷歌验证码错误');
                    }
                }
            }

            if (Config::getCacheValueByKey('mch_login_ip_verify')) {
                //  判断IP
                if (empty($mch->allow_ip)) {
                    $chatIds = TgGroup::where('mch_id', $mch->id)->column('chat_id');

                    $sendMessage = "【警告】异常IP尝试登录后台，IP" . getRealIp();

                    foreach ($chatIds as $chatId) {
                        try {
                            Action::sendMessage($sendMessage, $chatId, null, null, Action::ERROR_TIP);
                        } catch (Exception $e) {
                            Log::write($e->getMessage() . $e->getFile() . $e->getCode(), 'error');
                        }

                    }

                    throw new ApiValidateException('请联系客服设置ip白名单');
                } else {
                    $checkRes = checkIpAllow($mch->allow_ip, getRealIp());
                    if ($mch->id >20005){

                        if (!$checkRes) {
    
                            $sendMessage = "【警告】异常IP尝试登录后台，IP" . getRealIp();
                            Action::sendToMch($sendMessage, $mch->id);
                            throw new ApiValidateException('ip白名单之外:' . getRealIp());
                        }
                    }
                }
            }


            // 验证密码
            if (!password_verify($params['password'], $mch->password)) {
                LoginLog::addLog($mch['id'], 'error');
                throw new ApiValidateException('密码错误');
            }
            $payloadData['ip'] = getRealIp();
            $payloadData['id'] = $mch['id'];
            // 确保商户role字段有默认值
            $payloadData['role'] = !empty($mch->role) ? $mch->role : 'mch';

            $token = JwtAuth::token($payloadData);
            $expiresIn = bcmul(config('jwt.ttl'), 60);
//            $expiresAt = date('Y-m-d H:i:s', time() + $expiresIn);
            $expiresAt = date('Y-m-d H:i:s', time() + 86400);

            $data = [
                'token'      => $token,
                'token_name' => config('jwt.header_token_key'),
                'expires_in' => $expiresIn,
                'expires_at' => $expiresAt,
            ];

            $mch->jwt_token = $token;
            $mch->jwt_expire_at = $expiresAt;
            $mch->save();
            $sendMessage = self::formatMchLoginMessage($mch, getRealIp());

            // 使用队列异步发送商户登录提醒消息
            try {
                \think\facade\Queue::push(\app\job\TgMessage::class, [
                    'message' => $sendMessage,
                    'admin_id' => $mch->id,
                    'type' => 'mch_login'
                ], 'TgMessage');
            } catch (Exception $e) {
                Log::write("商户登录提醒加入队列失败: " . $e->getMessage(), 'error');
            }
//            登录记录
            LoginLog::addLog($mch['id'], 'success');
            // 返回数据
            return $data;
        }
    }

    /**
     * 总后台的免密登录逻辑
     * 注意：此方法依赖不存在的SellerModel类，暂时注释
     */
    /*
    public static function tslogin(array $params)
    {
        $whiteList = Config::getValueByKey('ip_white_list');
        $ip = getRealIp();
        //todo 测试暂时关闭
//        if (!empty($whiteList) && isJson($whiteList)) {
//            $whiteList = json_decode($whiteList, true);
//            if (!in_array($ip, $whiteList)) {
//                send(0, 1001007, null, 400);
//            }
//        } else {
//            send(0, 1001007, null, 400);
//        }

        $sellerModel = new SellerModel();
//        $seller = $sellerModel->where('sellerid', $params['uid'])->find();
        $seller = $sellerModel->where('mobile', $params['mobile'])->find();
        if ($seller->isEmpty()) {
            return [
                0,
                1010101
            ];
        }
        //  是否禁用
        if ((int)$seller->status !== 0) {
            return [
                0,
                1010104
            ];
        }

        // 要给JWT的数据
        $isdd = false; // 是否单点登录
        $payloadData = $seller->visible([
            'sellerid',
            'mobile',
            'refereeid',
            'amount',
            'coin',
            'web_source'
        ])->toArray();
        $payloadData['ip'] = $ip;
        $payloadData['isdd'] = $isdd;
        $token = JwtAuth::token($payloadData);
        $expiresIn = bcmul(config('jwt.ttl'), 60);
        $expiresAt = date('Y-m-d H:i:s', time() + $expiresIn);

        $data = [
            'token'      => $token,
            'token_name' => config('jwt.header_token_key'),
            'expires_in' => $expiresIn,
            'expires_at' => $expiresAt,
        ];

        // 保存token到缓存，后续先查缓存，缓存不在则表
        $config = config('cachekey.jwt');
        $cacheKey = sprintf($config['login_seller'], intval($payloadData['sellerid']));
        Cache::set($cacheKey, $token, $expiresIn);

        // 返回数据
        return [
            1,
            1010103,
            $data
        ];
    }
    */

    /**
     * 登出
     * 注意：此方法依赖不存在的SellerModel类，暂时注释
     */
    /*
    public static function logout(int $sellerId)
    {
        $sellerModel = new SellerModel();
        $seller = $sellerModel->find($sellerId);
        if (is_null($seller)) {
            return [
                0,
                1010101
            ];
        }

        // 获取缓存数据
        $config = config('cachekey.jwt');
        $cacheKey = sprintf($config['login_seller'], $sellerId);
        $token = Cache::get($cacheKey);
        if ($token) {
            // 存在token，删除token
            Cache::delete($cacheKey);
        }
        // 更新DB
        $seller->jwt_token = '';
        $seller->jwt_expire_at = null;
        $seller->save();

        // 直接成功
        return [
            1,
            1010118
        ];
    }
    */

    /**
     * 修改登录密码
     */
    public static function pwreset(array $params)
    {

        $id = JwtAuth::getId();
        $mchModel = new Mch();
        $mch = $mchModel->where('id', $id)->findOrEmpty();
        if ($mch->isEmpty()) {
            throw new ApiValidateException('未找到用户');
        }

        // 是否一样的密码
//        if ($params['old_password'] === $params['password']) {
//            throw new ApiValidateException('设置新密码不能与旧密码相同');
//        }

        //  是否禁用
        if ($mch->status != Mch::STATUS_1) {
            throw new ApiValidateException('当前状态不可用');
        }

        if ($params['type'] === 'login') {
            // 验证旧密码
            if (!password_verify($params['old_password'], $mch->password)) {
                throw new ApiValidateException('密码验证错误');
            }
            // 得到新密码并更新
            $password = password_hash($params['password'], PASSWORD_DEFAULT);
            $mch->password = $password;

            if ($mch->save()) {
                MchActionLog::addLog($mch->id, "修改登录密码");
                return true;
            } else {
                throw new RunErrorException("修改错误");
            }


        }

        if ($params['type'] === 'pay') {
            // 验证旧密码
            if (!password_verify($params['old_password'], $mch->password)) {
                throw new ApiValidateException('密码验证错误');
            }
            // 得到新密码并更新
            $password = password_hash($params['password'], PASSWORD_BCRYPT);
            $mch->pay_password = $password;
            $mch->save();
            if ($mch->save()) {
                MchActionLog::addLog($mch->id, "修改支付密码");
                return true;
            } else {
                throw new RunErrorException("修改错误");
            }
        }

    }

    /**
     * 修改提现密码
     * 注意：此方法依赖不存在的SellerModel类，暂时注释
     */
    /*
    public static function wdpwreset(array $params)
    {
        $sellerModel = new SellerModel();
        $seller = $sellerModel->where('sellerid', $params['sellerid'])->where('mobile', $params['mobile'])->find();
        if (is_null($seller)) {
            return [
                0,
                1010101
            ];
        }

        //  是否禁用
        if ((string)$seller->status !== SellerModel::STATUS_USABLE) {
            return [
                0,
                1010105
            ];
        }

        // 得到新密码并更新
        $password = password_hash($params['password'], PASSWORD_BCRYPT);
        $seller->withdrawal_pwd = $password;
        $seller->save();

        return [
            1,
            1010126
        ];
    }
    */

    /**
     * 注册商家
     * @desc 一些业务解释：
     * 1.邀请码是admins表的code，必填，是表里的is_promotion=1时才有，T开头的表示推广员邀请，F开头表示分站邀请
     * 2.sys_setting表的商家注册字段，是控制所有商家是否能注册的开关
     * 3.分站邀请的邀请码只验证，不保存到sellers表的refereeid。T开头的要验证，并且refereeid=邀请码对应的admins表ID
     * 4.web_source为对应admins表的web_source
     * 注意：此方法依赖不存在的SellerModel和AdminModel类，暂时注释
     */
    /*
    public static function register(array $params)
    {
        // 验证是否可以注册
        $switch = Config::getValueByKey('seller_register');
        if ($switch != '1') {
            return [
                0,
                1010106
            ];
        }

        // 验证手机号是否已经被注册
        $sellerId = (new SellerModel())->where('mobile', $params['mobile'])->value('sellerid');
        if (!is_null($sellerId)) {
            return [
                0,
                1010121
            ];
        }
        // 验证邀请码是否存在，并得到refereeid
        $admin = (new AdminModel())->where('code', $params['invite_code'])->where('is_promotion', 1)->find();
        if (is_null($admin)) {
            return [
                0,
                1010120
            ];
        }
        $refereeid = 0;
        if (str_starts_with($admin->code, 'T')) {
            $refereeid = (int)$admin->id;
        }

        // 开始注册
        $seller = new SellerModel();
        $seller->mobile = $params['mobile'];
        $seller->password = password_hash($params['password'], PASSWORD_BCRYPT);
        $seller->wx = $params['wx'];
        $seller->withdrawal_pwd = '';
        $seller->refereeid = $refereeid;
        $seller->created_at = date("Y-m-d H:i:s");
        $seller->web_source = $admin->web_source;
        $seller->save();

        return [
            1,
            1010109,
            $seller->visible([
                'sellerid',
                'refereeid',
                'mobile',
                'wx',
                'web_source',
                'status',
                'created_at'
            ])->toArray()
        ];
    }
    */
    
    /**
     * 格式化管理员登录消息
     * @param object $admin 管理员信息
     * @param string $ip 登录IP
     * @param string $type 消息类型 (success/locked/ip_warning)
     * @return string 格式化后的消息
     */
    private static function formatAdminLoginMessage($admin, $ip, $type = 'success')
    {
        // 获取管理员角色显示名称
        $roleNames = [
            'admin' => '系统管理员',
            'kefu' => '客服人员', 
            'kefu_zuzhang' => '客服组长',
            'mch' => '商户',
            'daili' => '代理'
        ];
        $roleName = $roleNames[$admin->role] ?? $admin->role;
        
        // 获取越南时间
        $vietnamTime = self::formatVietnameseTime();
        
        // 获取用户代理信息
        $userAgent = self::parseUserAgent();
        
        // 判断IP风险等级
        $ipRisk = self::getIpRiskLevel($ip);
        
        switch ($type) {
            case 'success':
                return self::formatSuccessLoginMessage($admin, $roleName, $ip, $vietnamTime, $userAgent, $ipRisk);
            case 'locked':
                return self::formatLockedMessage($admin, $roleName, $ip, $vietnamTime);
            case 'ip_warning':
                return self::formatIpWarningMessage($admin, $roleName, $ip, $vietnamTime, $userAgent);
            case 'password_error':
                return self::formatPasswordErrorMessage($admin, $roleName, $ip, $vietnamTime, $userAgent);
            case 'google_code_missing':
                return self::formatGoogleCodeMissingMessage($admin, $roleName, $ip, $vietnamTime, $userAgent);
            case 'google_code_error':
                return self::formatGoogleCodeErrorMessage($admin, $roleName, $ip, $vietnamTime, $userAgent);
            default:
                return self::formatSuccessLoginMessage($admin, $roleName, $ip, $vietnamTime, $userAgent, $ipRisk);
        }
    }
    
    /**
     * 格式化成功登录消息
     */
    private static function formatSuccessLoginMessage($admin, $roleName, $ip, $vietnamTime, $userAgent, $ipRisk)
    {
        $riskIcon = $ipRisk['icon'];
        $riskText = $ipRisk['text'];
        
        return <<<DOC
🔐 管理员登录提醒

👤 管理员: #{$admin->id} ({$admin->name})
🏷️ 角色: {$roleName}
🌐 登录IP: {$ip} {$riskIcon}
📍 IP状态: {$riskText}
🖥️ 设备: {$userAgent['device']}
🌍 浏览器: {$userAgent['browser']}
⏰ 登录时间: {$vietnamTime}

✅ 登录成功

📋 安全提醒: 如非本人操作，请立即检查账户安全
DOC;
    }
    
    /**
     * 格式化账户锁定消息
     */
    private static function formatLockedMessage($admin, $roleName, $ip, $vietnamTime)
    {
        return <<<DOC
🚨 账户安全警告

👤 管理员: #{$admin->id} ({$admin->name})
🏷️ 角色: {$roleName}
🌐 尝试IP: {$ip} 🚨
⏰ 锁定时间: {$vietnamTime}

❌ 密码错误超过3次，账户已被锁定

⚠️ 安全措施:
• 账户已自动禁用
• 需要联系技术人员解锁
• 建议检查是否存在恶意攻击

🔒 如需解锁，请联系技术支持
DOC;
    }
    
    /**
     * 格式化IP白名单警告消息
     */
    private static function formatIpWarningMessage($admin, $roleName, $ip, $vietnamTime, $userAgent)
    {
        return <<<DOC
⚠️ IP白名单安全警告

👤 管理员: #{$admin->id} ({$admin->name})
🏷️ 角色: {$roleName}
🌐 尝试IP: {$ip} ⚠️
🖥️ 设备: {$userAgent['device']}
🌍 浏览器: {$userAgent['browser']}
⏰ 尝试时间: {$vietnamTime}

🚫 IP不在白名单中，登录被拒绝

📋 安全提醒:
• 该IP未经授权
• 登录尝试已被记录
• 如为正常登录，请联系技术人员添加IP白名单

🔐 系统安全机制正常运行
DOC;
    }
    
    /**
     * 格式化管理员授权消息（发给超管）
     */
    private static function formatAdminAuthMessage($admin, $ip, $authUrl)
    {
        $vietnamTime = self::formatVietnameseTime();
        
        // 如果没有授权链接，返回简化消息
        if ($authUrl === null) {
            return <<<DOC
🔑 IP白名单授权请求

👤 管理员: #{$admin->id} ({$admin->name})
🌐 请求IP: {$ip}
⏰ 请求时间: {$vietnamTime}

📋 授权操作:
请联系技术人员手动添加IP白名单

⚠️ 请确认该IP的安全性后再进行授权
DOC;
        }
        
        return <<<DOC
🔑 IP白名单授权请求

👤 管理员: #{$admin->id} ({$admin->name})
🌐 请求IP: {$ip}
⏰ 请求时间: {$vietnamTime}

📋 授权操作:
点击下方链接进行IP授权

🔗 <a href="{$authUrl}">点击确认授权</a>

⚠️ 请确认该IP的安全性后再进行授权
DOC;
    }
    
    /**
     * 格式化越南时间
     * @return string 格式化的越南时间
     */
    private static function formatVietnameseTime()
    {
        // 越南时区 UTC+7
        $vietnamTimezone = new \DateTimeZone('Asia/Ho_Chi_Minh');
        $now = new \DateTime('now', $vietnamTimezone);
        
        return $now->format('Y-m-d H:i:s') . ' 🇻🇳';
    }
    
    /**
     * 解析用户代理信息
     * @return array 设备和浏览器信息
     */
    private static function parseUserAgent()
    {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        // 简单的用户代理解析
        $device = 'Unknown';
        $browser = 'Unknown';
        
        // 检测设备类型
        if (strpos($userAgent, 'Mobile') !== false) {
            $device = '📱 移动设备';
        } elseif (strpos($userAgent, 'Tablet') !== false) {
            $device = '📱 平板设备';
        } else {
            $device = '🖥️ 桌面设备';
        }
        
        // 检测浏览器
        if (strpos($userAgent, 'Chrome') !== false) {
            $browser = '🌐 Chrome';
        } elseif (strpos($userAgent, 'Firefox') !== false) {
            $browser = '🦊 Firefox';
        } elseif (strpos($userAgent, 'Safari') !== false) {
            $browser = '🧭 Safari';
        } elseif (strpos($userAgent, 'Edge') !== false) {
            $browser = '🔷 Edge';
        }
        
        // 检测操作系统
        $os = 'Unknown';
        if (strpos($userAgent, 'Windows') !== false) {
            $os = '🪟 Windows';
        } elseif (strpos($userAgent, 'Mac') !== false) {
            $os = '🍎 macOS';
        } elseif (strpos($userAgent, 'Linux') !== false) {
            $os = '🐧 Linux';
        } elseif (strpos($userAgent, 'Android') !== false) {
            $os = '🤖 Android';
        } elseif (strpos($userAgent, 'iOS') !== false) {
            $os = '📱 iOS';
        }
        
        return [
            'device' => $device,
            'browser' => $browser,
            'os' => $os,
            'full' => $userAgent
        ];
    }
    
    /**
     * 格式化密码错误消息
     */
    private static function formatPasswordErrorMessage($admin, $roleName, $ip, $vietnamTime, $userAgent)
    {
        return <<<DOC
🔐 管理员登录尝试

👤 管理员: #{$admin->id} ({$admin->name})
🏷️ 角色: {$roleName}
🌐 尝试IP: {$ip} ⚠️
🖥️ 设备: {$userAgent['device']}
🌍 浏览器: {$userAgent['browser']}
⏰ 尝试时间: {$vietnamTime}

❌ 密码错误

📋 安全提醒:
• 登录密码不正确
• 请检查密码输入
• 如为恶意尝试，请及时处理

🔐 系统安全机制正常运行
DOC;
    }
    
    /**
     * 格式化谷歌验证码缺失消息
     */
    private static function formatGoogleCodeMissingMessage($admin, $roleName, $ip, $vietnamTime, $userAgent)
    {
        return <<<DOC
🔐 管理员登录尝试

👤 管理员: #{$admin->id} ({$admin->name})
🏷️ 角色: {$roleName}
🌐 尝试IP: {$ip} ⚠️
🖥️ 设备: {$userAgent['device']}
🌍 浏览器: {$userAgent['browser']}
⏰ 尝试时间: {$vietnamTime}

❌ 缺少谷歌验证码

📋 安全提醒:
• 该管理员已绑定谷歌验证器
• 需要提供谷歌验证码才能登录
• 请检查是否提供了验证码

🔐 双重验证机制正常运行
DOC;
    }
    
    /**
     * 格式化谷歌验证码错误消息
     */
    private static function formatGoogleCodeErrorMessage($admin, $roleName, $ip, $vietnamTime, $userAgent)
    {
        return <<<DOC
🔐 管理员登录尝试

👤 管理员: #{$admin->id} ({$admin->name})
🏷️ 角色: {$roleName}
🌐 尝试IP: {$ip} ⚠️
🖥️ 设备: {$userAgent['device']}
🌍 浏览器: {$userAgent['browser']}
⏰ 尝试时间: {$vietnamTime}

❌ 谷歌验证码错误

📋 安全提醒:
• 提供的谷歌验证码不正确
• 请检查验证码是否有效
• 如为恶意尝试，请及时处理

🔐 双重验证机制正常运行
DOC;
    }
    
    /**
     * 获取IP风险等级
     * @param string $ip IP地址
     * @return array 风险等级信息
     */
    private static function getIpRiskLevel($ip)
    {
        // 本地IP
        if (in_array($ip, ['127.0.0.1', 'localhost', '::1'])) {
            return [
                'level' => 'safe',
                'icon' => '🟢',
                'text' => '本地开发环境'
            ];
        }
        
        // 内网IP
        if (preg_match('/^192\.168\./', $ip) || 
            preg_match('/^10\./', $ip) || 
            preg_match('/^172\.(1[6-9]|2[0-9]|3[01])\./', $ip)) {
            return [
                'level' => 'safe',
                'icon' => '🟢',
                'text' => '内网IP'
            ];
        }
        
        // 外网IP（需要进一步判断）
        return [
            'level' => 'warning',
            'icon' => '🟡',
            'text' => '外网IP'
        ];
    }
    
    /**
     * 格式化商户登录提醒消息
     * @param object $mch 商户对象
     * @param string $ip 登录IP
     * @return string 格式化的登录提醒消息
     */
    private static function formatMchLoginMessage($mch, $ip)
    {
        // 获取越南时间
        $vietnamTime = self::formatVietnameseTime();
        
        // 获取用户代理信息
        $userAgent = self::parseUserAgent();
        
        // 判断IP风险等级
        $ipRisk = self::getIpRiskLevel($ip);
        
        // 获取商户状态信息
        $statusText = $mch->status == 1 ? '✅ 正常' : '❌ 禁用';
        $statusIcon = $mch->status == 1 ? '🟢' : '🔴';
        
        return <<<DOC
🏪 商户登录提醒

👤 商户信息:
   📝 账号名: {$mch->name}
   🆔 账号ID: #{$mch->id}
   {$statusIcon} 状态: {$statusText}

🌐 登录信息:
   📍 登录IP: {$ip}
   {$ipRisk['icon']} IP风险: {$ipRisk['text']}
   ⏰ 登录时间: {$vietnamTime}

💻 设备信息:
   🖥️ 系统: {$userAgent['os']}
   🌐 浏览器: {$userAgent['browser']}
   📱 设备: {$userAgent['device']}

✅ 登录结果: Login Success

🔒 安全提醒: 请确认登录行为的安全性
DOC;
    }

    /**
     * 商户子账号登录方法
     */
    public static function childLogin(array $params)
    {
        $mchModel = new MchChild();
        $mchChild = $mchModel->where('name', $params['name'])->findOrEmpty();
        if ($mchChild->isEmpty()) {
            throw new ApiValidateException('未找到子账号');
        }
        
        // 是否禁用
        if ((int)$mchChild->status !== Mch::STATUS_1) {
            throw new ApiValidateException('子账号当前状态不可用,请联系客服');
        }
        
        $mch = new Mch();
        $mch = $mch->find($mchChild->mch_id);

        // 谷歌验证码检查
        if (!empty($mchChild->google_bind_at)) {
            if (empty($params['google_code'])) {
                throw new ApiValidateException('请输入子账号谷歌验证码');
            }
            $google = new GoogleCode();
            if (!$google->checkMchGoogleCode($mchChild->id, $params['google_code'], 'mch_child')) {
                throw new ApiValidateException('子账号谷歌验证码错误');
            }
        }

        // IP白名单检查
        if ($mch->id > 20005 && empty($mch->allow_ip)) {
            $chatIds = TgGroup::where('mch_id', $mch->id)->column('chat_id');
            $sendMessage = "【警告】异常IP尝试登录子账号后台，IP" . getRealIp();
            foreach ($chatIds as $chatId) {
                try {
                    Action::sendMessage($sendMessage, $chatId);
                } catch (Exception $e) {
                    Log::write($e->getMessage() . $e->getFile() . $e->getCode(), 'error');
                }
            }
            throw new ApiValidateException('请联系客服设置ip白名单');
        } else {
            $checkRes = checkIpAllow($mch->allow_ip, getRealIp());
            if ($mch->id > 20005) {
                if (!$checkRes) {
                    $sendMessage = "【警告】异常IP尝试登录子账号后台，IP" . getRealIp();
                    Action::sendToMch($sendMessage, $mch->id);
                    throw new ApiValidateException('ip白名单之外:' . getRealIp());
                }
            }
        }

        // 验证密码（支持 md5 和 bcrypt 两种格式）
        $passwordValid = false;
        // 先尝试使用 password_verify（适用于 bcrypt）
        if (password_verify($params['password'], $mchChild->password)) {
            $passwordValid = true;
        } 
        // 如果是 md5 格式，使用 md5 验证
        elseif (md5($params['password']) === $mchChild->password) {
            $passwordValid = true;
            // 登录成功后自动升级为 bcrypt
            $mchChild->password = password_hash($params['password'], PASSWORD_DEFAULT);
            $mchChild->save();
        }
        
        if (!$passwordValid) {
            LoginLog::addLog($mch['id'], 'error');
            throw new ApiValidateException('密码错误');
        }
        
        // 生成JWT Token
        $payloadData['ip'] = getRealIp();
        $payloadData['id'] = $mchChild['id'];
        $payloadData['role'] = "mch_child";
        $token = JwtAuth::token($payloadData);
        $expiresIn = bcmul(config('jwt.ttl'), 60);
        $expiresAt = date('Y-m-d H:i:s', time() + 86400);

        $data = [
            'token'      => $token,
            'token_name' => config('jwt.header_token_key'),
            'expires_in' => $expiresIn,
            'expires_at' => $expiresAt,
        ];

        // 保存Token到数据库
        $mchChild->jwt_token = $token;
        $mchChild->jwt_expire_at = $expiresAt;
        $mchChild->save();
        
        // 发送子账户登录提醒
        $sendMessage = self::formatChildLoginMessage($mchChild, $mch, getRealIp());
        
        // 使用队列异步发送子账户登录提醒消息
        try {
            \think\facade\Queue::push(\app\job\TgMessage::class, [
                'message' => $sendMessage,
                'admin_id' => $mch->id,
                'type' => 'child_login'
            ], 'TgMessage');
        } catch (Exception $e) {
            Log::write("子账户登录提醒加入队列失败: " . $e->getMessage(), 'error');
        }
        
        LoginLog::addLog($mch['id'], 'success');
        return $data;
    }
    
    /**
     * 格式化子账户登录提醒消息
     * @param object $mchChild 子账户对象
     * @param object $mch 主商户对象
     * @param string $ip 登录IP
     * @return string 格式化的登录提醒消息
     */
    private static function formatChildLoginMessage($mchChild, $mch, $ip)
    {
        // 获取越南时间
        $vietnamTime = self::formatVietnameseTime();
        
        // 获取用户代理信息
        $userAgent = self::parseUserAgent();
        
        // 判断IP风险等级
        $ipRisk = self::getIpRiskLevel($ip);
        
        return <<<DOC
👥 子账户登录提醒

👤 子账户信息:
   📝 账号名: {$mchChild->name}
   🆔 子账户ID: #{$mchChild->id}
   🏪 所属商户: {$mch->name} (#{$mch->id})

🌐 登录信息:
   📍 登录IP: {$ip}
   {$ipRisk['icon']} IP风险: {$ipRisk['text']}
   ⏰ 登录时间: {$vietnamTime}

💻 设备信息:
   🖥️ 系统: {$userAgent['os']}
   🌐 浏览器: {$userAgent['browser']}
   📱 设备: {$userAgent['device']}

✅ 登录结果: Login Success

🔒 安全提醒: 子账户已成功登录，请确认操作安全性
DOC;
    }

}