<?php

namespace app\admin\controller;

use app\exception\ApiValidateException;
use app\exception\RunErrorException;
use app\model\Admin;
use app\model\Mch;
use app\model\MchActionLog;

class Password extends AdminBase
{
    /**
     * 修改登录密码（要先获取短信并校验验证码）
     */
    public function pwreset()
    {
        // 获取参数
        $params = [
            // 旧密码
            'old_password'     => $this->request->param('old_password', ''),
            // 新密码
            'password'         => $this->request->param('password', ''),
            // 确认新密码
            'password_confirm' => $this->request->param('password_confirm', ''),
            'type'             => $this->request->param('type', 'login'),
            // 当前用户手机号
        ];
        $rule = [
            'old_password|原始密码'     => 'require',
            'password|密码'             => 'require',
            'password_confirm|确认密码' => 'require|confirm:password',
        ];
        $message = [

        ];
//        基础数据验证
        $this->validate($params, $rule, $message);


        if ($this->role === 'mch' || $this->role === 'daili') {
            $mch = Mch::findOrEmpty($this->mch_id);

            if ($mch->status != Mch::STATUS_1) {
                throw new ApiValidateException('当前状态不可用');
            }
        }
        if ($this->isEmployee()) {
            $mch = Admin::findOrEmpty($this->admin_id);
        }
        if ($mch->isEmpty()) {
            throw new ApiValidateException('未找到用户');
        }

        $temPres = isSimplePassword($params['password']);
        if ($temPres){
            throw new ApiValidateException('您的密码强度太弱了,请重新输入');
        }
        // 是否一样的密码
//        if ($params['old_password'] === $params['password']) {
//            throw new ApiValidateException('设置新密码不能与旧密码相同');
//        }

        //  是否禁用


        if ($params['type'] === 'login') {
            // 验证旧密码
            if (!password_verify($params['old_password'], $mch->password)) {
                throw new ApiValidateException('密码验证错误');
            }
            // 得到新密码并更新
            $password = password_hash($params['password'], PASSWORD_DEFAULT);
            $mch->password = $password;

            if ($mch->save()) {
                if ($this->role === 'mch') {
                    MchActionLog::addLog($mch->id, "修改登录密码");
                }

                return json(makeSuccessData([], "密码修改成功"));
            } else {
                throw new RunErrorException("修改错误");
            }


        }

        if ($params['type'] === 'pay') {
            // 验证旧密码
            if (!password_verify($params['old_password'], $mch->pay_password)) {
                throw new ApiValidateException('密码验证错误');
            }
            // 得到新密码并更新
            $password = password_hash($params['password'], PASSWORD_BCRYPT);
            $mch->pay_password = $password;
            $mch->save();
            if ($mch->save()) {

                if ($this->role === 'mch') {
                    MchActionLog::addLog($mch->id, "修改支付密码");
                }

                return json(makeSuccessData([], "密码修改成功"));
            } else {
                throw new RunErrorException("修改错误");
            }
        }
//
//
//        AuthLogic::pwreset($params);
//        // 响应数据
//        return json(makeSuccessData([], "密码修改成功"));
    }


}
