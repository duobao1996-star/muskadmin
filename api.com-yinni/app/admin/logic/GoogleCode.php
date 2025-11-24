<?php

namespace app\admin\logic;

use app\exception\RunErrorException;

class GoogleCode
{

    public function checkMchGoogleCode($id, string $code,$role ='mch')
    {

        if ($role === 'mch'){
            $tempInfo = \app\model\Mch::where('id', $id)->field('google_secret,google_bind_at')->find();
        }
        if ($role === 'admin'){
            $tempInfo = \app\model\Admin::where('id', $id)->field('google_secret,google_bind_at')->find();
        }
        if ($role === 'mch_child'){
            $tempInfo = \app\model\MchChild::where('id', $id)->field('google_secret,google_bind_at')->find();
        }

        if (empty($tempInfo['google_secret']) || empty($tempInfo['google_bind_at'])) {
            throw  new RunErrorException("请先完成谷歌验证码绑定");
        }
        $google_secret = $tempInfo['google_secret'];
        $google = new \PHPGangsta_GoogleAuthenticator();
        
        // 先尝试标准时间容差（±30秒）
        $res = $google->verifyCode($google_secret, $code, 1);
        
        // 如果失败，检查是否是时间同步问题，然后尝试扩展容差
        if (!$res) {
            // 记录验证失败日志
            \think\facade\Log::warning("谷歌验证码标准验证失败，尝试扩展时间容差", [
                'user_id' => $id,
                'role' => $role,
                'code' => $code,
                'time' => date('Y-m-d H:i:s')
            ]);
            
            // 扩展时间容差到±60秒（仅用于时间同步问题）
            $res = $google->verifyCode($google_secret, $code, 2);
            
            if ($res) {
                // 记录扩展容差验证成功
                \think\facade\Log::warning("谷歌验证码扩展容差验证成功，建议检查时间同步", [
                    'user_id' => $id,
                    'role' => $role,
                    'time' => date('Y-m-d H:i:s')
                ]);
            }
        }
        if ($res) {
            return true;
        } else {
            throw  new RunErrorException("谷歌验证码错误");
        }
    }
}
