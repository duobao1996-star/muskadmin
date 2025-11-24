<?php

namespace app\admin\controller;

use app\model\Admin;
use app\model\MchActionLog;
use app\model\MchChild;
use PHPGangsta_GoogleAuthenticator;

class GoogleAuth extends AdminBase
{


    public function bindInfo()
    {
        if (in_array($this->role, [
            'mch',
            'daili'
        ])) {
            $mchInfo = \app\model\Mch::find($this->mch_id);
        } elseif ($this->role === 'mch_child') {
            // 子账户使用自己的谷歌验证码
            $mchChild = MchChild::find($this->mch_id);
            if (!$mchChild) {
                return json(makeErrorData(null, '子账户信息不存在'));
            }
            $mchInfo = $mchChild;
        } else {
            $mchInfo = Admin::find($this->admin_id);
        }

        // 检查是否找到用户信息
        if (!$mchInfo) {
            return json(makeErrorData(null, '用户信息不存在'));
        }

        if ($mchInfo->google_bind_at) {
            $resData = [];
            $resData['google_bind_at'] = $mchInfo->google_bind_at;
            return json(makeSuccessData($resData, '已绑定'));
        } else {
            //用户名，这里可以随意填写，保证唯一就行
            //用户名，这里可以随意填写，保证唯一就行
            $country = env('app.country', 'yuenan');
            $user_display = $mchInfo->id . '-' . (!empty($mchInfo->name) ? $mchInfo->name : 'User');
            $username = $user_display;  // 使用相同的显示格式作为用户名
//app名称，这里可以随意填写，能让用户分辨出您的app/系统就行
            $app_name = 'Musk:'.$country;
// 引用谷歌验证类 若无法引用请看文章最后
            $google = new PHPGangsta_GoogleAuthenticator();
            $resData = [];
// 生成谷歌key
            $secret = $google->createSecret();
//            $resData['secret'] = $secret;
// 将谷歌加密key信息保存，并生成二维码链接
            $qrcode_url = $google->getQRCodeGoogleUrl($username, $secret, $app_name);
            $resData['qrcode_url'] = $qrcode_url;
            $mchInfo->google_secret = $secret;
            $mchInfo->save();
//$secret是谷歌生成的key，可以直接输入绑定
//$qrcod_url是二维码链接，可以使用谷歌身份验证工具扫码绑定
            return json(makeSuccessData($resData, '获取成功'));
        }


    }

    public function bind()
    {
        $params = [
            'code' => $this->request->param('code', null),
        ];
        $rule = [
            'code' => 'require',
        ];
        $message = [

        ];

        if ($this->role === 'mch' || $this->role === 'daili') {
            $mchInfo = \app\model\Mch::find($this->mch_id);
        } elseif ($this->role === 'mch_child') {
            // 子账户使用自己的谷歌验证码
            $mchChild = MchChild::find($this->mch_id);
            if (!$mchChild) {
                return json(makeErrorData(null, '子账户信息不存在'));
            }
            $mchInfo = $mchChild;
        } elseif ($this->isEmployee()) {
            $mchInfo = Admin::find($this->admin_id);
        } else {
            return json(makeErrorData(null, '不支持的用户角色'));
        }

        // 检查是否找到用户信息
        if (!$mchInfo) {
            return json(makeErrorData(null, '用户信息不存在'));
        }

//        基础数据验证
        $this->validate($params, $rule, $message);

        $google = new PHPGangsta_GoogleAuthenticator();
        $res = $google->verifyCode($mchInfo->google_secret, $params['code']);
//        $res = $this->check($params['code']);
        if ($res) {
            $mchInfo->google_bind_at = date('Y-m-d H:i:s');
            $mchInfo->save();
            
            // 对于子账户，使用父商户ID记录日志；对于其他账户，使用自身ID
            $logId = ($this->role === 'mch_child' && isset($mchInfo->mch_id)) ? $mchInfo->mch_id : $mchInfo->id;
            MchActionLog::addLog($logId, "绑定谷歌验证码");
            
            return json(makeSuccessData([
                'google_bind_at' => date('Y-m-d H:i:s')
            ], '绑定谷歌验证码成功'));
        } else {
            return json(makeErrorData([], '验证码错误'));
        }
    }


}
