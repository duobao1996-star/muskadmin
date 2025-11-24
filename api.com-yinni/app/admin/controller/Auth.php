<?php
// +----------------------------------------------------------------------
// | 商家端-Auth模块 控制器
// +----------------------------------------------------------------------
namespace app\admin\controller;

use app\admin\logic\AuthLogic;
use app\BaseController;
use app\common\service\JwtAuth;
use app\model\Admin;

class Auth extends BaseController
{
    
    /**
     * 登录
     */
    public function login()
    {
        // 获取参数
        $params = [
            'name'        => $this->request->param('username', ''),
            'password'    => $this->request->param('password', ''),
            'google_code' => $this->request->param('google_code', ''),
            'domain'      => $this->request->param('domain', ''),
            'type'        => $this->request->param('type', 'normal') // 添加type参数
        ];
        $rule = [
            'name'     => 'require',
            'password' => 'require',
        ];
        $message = [

        ];
//        $params['name'] = trim($params['name']);
//        基础数据验证
        $this->validate($params, $rule, $message);
        
        // 根据登录类型调用不同的登录方法
        if ($params['type'] === 'child') {
            // 子账户登录
            $data = AuthLogic::childLogin($params);
        } else {
            // 普通登录（管理员/商户）
            $data = AuthLogic::login($params);
        }
        return json(makeSuccessData($data));
    }


    /**
     * 登出
     */
    public function logout()
    {
        return json(makeSuccessData([]));
    }

    /**
     * 当前登录用户信息
     */
    public function info()
    {
        $id = JwtAuth::getId();
        $role = JwtAuth::getRole();
        $tempArray = explode(',', $role);
        
        // 使用缓存获取用户信息
        $cacheKey = "user_info_{$id}_{$role}";
        $resData = \think\facade\Cache::get($cacheKey);
        
        if (empty($resData)) {
            if (in_array('admin', $tempArray) || in_array('kefu', $tempArray) || in_array('kefu_zuzhang', $tempArray)) {
                $resData['roles'] = $tempArray;
                $tempInfo = Admin::field('id,name')->find($id);
                $resData['mch'] = $tempInfo;
                $resData['name'] = $tempInfo->name;
                $resData['introduction'] = 'I am a super administrator';
                $resData['avatar'] = ''; // 头像留空，避免加载失败
            } elseif (in_array('mch_child', $tempArray)) {
                // 子账户信息处理
                $resData['roles'] = $tempArray;
                $tempInfo = \app\model\MchChild::field('id,name,mch_id,permissions')->find($id);
                if ($tempInfo) {
                    // 获取主商户信息（父商户信息）
                    $mchInfo = \app\model\Mch::field('id,name,money,min_withdraw_number')->find($tempInfo->mch_id);
                    $resData['mch'] = $mchInfo; // 主商户信息（兼容现有前端）
                    $resData['parent_merchant'] = $mchInfo; // 更清晰的父商户信息
                    $resData['name'] = $tempInfo->name; // 子账户名称
                    $resData['child_info'] = $tempInfo; // 子账户自身信息
                    $resData['parent_mch_id'] = $tempInfo->mch_id; // 主商户ID
                    $resData['introduction'] = 'Sub-account of ' . ($mchInfo->name ?? 'merchant'); // 更详细的介绍
                    $resData['avatar'] = ''; // 头像留空，避免加载失败
                    $resData['account_type'] = 'sub_account'; // 账户类型标识
                    
                    // 解析权限列表
                    $permissions = [];
                    if (!empty($tempInfo->permissions)) {
                        $permissions = json_decode($tempInfo->permissions, true);
                        if (!is_array($permissions)) {
                            $permissions = [];
                        }
                    }
                    // 如果权限为空，默认允许所有权限（向后兼容）
                    // 前端可以根据 permissions 数组是否为空来判断
                    $resData['permissions'] = $permissions; // 返回权限数组，前端用于控制菜单显示
                }
            } else {
                // 普通商户
                $resData['roles'] = $tempArray;
                $tempInfo = \app\model\Mch::field('id,name,money,min_withdraw_number')->find($id);
                $resData['mch'] = $tempInfo;
                $resData['name'] = $tempInfo->name;
                $resData['introduction'] = 'I am a merchant';
                $resData['avatar'] = ''; // 头像留空，避免加载失败
            }
            
            // 超级管理ID（只对管理员添加，不对子账户和商户添加）
            // 明确排除子账户角色，确保子账户不会添加 super_admin
            if (in_array($id, [5, 9, 77]) && !in_array('mch_child', $tempArray) && !in_array('mch', $tempArray)) {
                $role = JwtAuth::getRole();
                $tempArray = explode(',', $role);
                // 只有当角色是管理员时才添加 super_admin
                if (in_array('admin', $tempArray) || in_array('kefu', $tempArray) || in_array('kefu_zuzhang', $tempArray)) {
                    $tempArray[] = 'super_admin';
                    $resData['roles'] = $tempArray;
                }
            }
            
            // 缓存用户信息5分钟
            \think\facade\Cache::set($cacheKey, $resData, 300);
        } else {
            // 如果从缓存获取，也需要检查并修正 roles（防止旧缓存数据包含错误的 super_admin）
            if (isset($resData['account_type']) && $resData['account_type'] === 'sub_account') {
                // 如果是子账户，确保 roles 中不包含 super_admin
                if (isset($resData['roles']) && is_array($resData['roles'])) {
                    $resData['roles'] = array_filter($resData['roles'], function($role) {
                        return $role !== 'super_admin';
                    });
                    $resData['roles'] = array_values($resData['roles']); // 重新索引数组
                }
            }
        }

        return json(makeSuccessData($resData));
    }


    /**
     * 注册商家
     */
    public function register()
    {
        // 获取参数
        $params = [
            'mobile'      => $this->request->param('mobile', ''),
            'password'    => $this->request->param('password', 0),
            'code'        => $this->request->param('code', ''),
            // 微信
            'wx'          => $this->request->param('wx', ''),
            // 邀请码
            'invite_code' => $this->request->param('invite_code', ''),
        ];

        // 验证参数
//        $validate = $this->validate($params);
//        if ($validate) {
//            return show(0, $validate);
//        }

        // 逻辑处理 - 暂时注释掉，因为register方法不存在
        // $data = AuthLogic::register($params);

        // 响应数据
        return json(makeErrorData([], '注册功能暂未开放'));
    }
}
