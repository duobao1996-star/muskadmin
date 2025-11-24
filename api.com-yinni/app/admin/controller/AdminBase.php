<?php

namespace app\admin\controller;

use app\BaseController;
use app\common\service\JwtAuth;
use app\exception\AuthErrorException;
use app\exception\RunErrorException;
use app\model\Admin;
use PHPGangsta_GoogleAuthenticator;

class AdminBase extends BaseController
{

    public $model = null;
    public $role  = null;
    /**
     * @var 商户ID
     */
    public $mch_id   = 0;
    public $admin_id = 0;

    public function indexAll()
    {
        $params = [
            'name' => $this->request->param('name', null),
        ];
        if (!empty($params['name'])) {
            $this->model = $this->model->where('name', 'like', '%' . $params['name'] . '%');
        }

        //        带商户ID条件
        if ($this->role === 'mch') {
            $this->model = $this->model->where('mch_id', '=', $this->mch_id);
        }
        if ($this->role === 'mch_child') {
            // 子账户只能看所属主商户的数据
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $this->model = $this->model->where('mch_id', '=', $mchChild->mch_id);
            } else {
                // 如果没有找到子账户或主商户ID，返回空结果
                $this->model = $this->model->where('mch_id', '=', -1);
            }
        }

//
//        if (in_array('show', $this->model->getTableFields())) {
//            $this->model = $this->model->where('show', '=', 1);
//        }

        $field = '*';
        $list = $this->model->field($field)->select()->toArray();
        return json(makeSuccessData($list));
    }

    public function index()
    {
        $params = [
            // 页码
            'page'      => $this->request->param('page', 1),
            'name'      => $this->request->param('name', null),
            'page_size' => $this->request->param('limit', 10),
        ];
        if (!empty($params['name'])) {
            $this->model = $this->model->where('name', 'like', '%' . $params['name'] . '%');
        }
        //        带商户ID条件
        if ($this->role === 'mch') {
            $this->model = $this->model->where('mch_id', '=', $this->mch_id);
        }
        if ($this->role === 'mch_child') {
            // 子账户只能看所属主商户的数据
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $this->model = $this->model->where('mch_id', '=', $mchChild->mch_id);
            } else {
                // 如果没有找到子账户或主商户ID，返回空结果
                $this->model = $this->model->where('mch_id', '=', -1);
            }
        }

        if ($this->role === 'daili') {
            $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)->column('id');
            $this->model = $this->model->whereIn('mch_id', $mchIds);
        }

//        if (in_array('show', $this->model->getTableFields())) {
//            $this->model = $this->model->where('show', '=', 1);
//        }

        $field = '*';
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;
        $orderList = $this->model->field($field)->order('id desc')->paginate([
            'page'      => $page,
            'list_rows' => $limit
        ])->toArray();
        $orderList['data'] = $this->dealDataList($orderList['data']);
        return json(makeSuccessData($orderList));
    }

    public function dealDataList($orderList)
    {
        return $orderList;
    }

//    谷歌验证码验证

    public function checkMchGoogleCode(string $code)
    {
        $tempInfo = \app\model\Mch::where('id', $this->mch_id)->field('google_secret,google_bind_at')->find();
        if (empty($tempInfo['google_secret']) || empty($tempInfo['google_bind_at'])) {
            throw  new RunErrorException("请先完成谷歌验证码绑定");
        }
        $google_secret = $tempInfo['google_secret'];
        $google = new PHPGangsta_GoogleAuthenticator();
        $res = $google->verifyCode($google_secret, $code);
        if ($res) {
            return true;
        } else {
            throw  new RunErrorException("谷歌验证码错误");
        }
    }

    public function checkAdminGoogleCode(string $code)
    {
        $tempInfo = Admin::where('id', $this->admin_id)->field('google_secret,google_bind_at')->find();
        if (empty($tempInfo['google_secret']) || empty($tempInfo['google_bind_at'])) {
            throw  new RunErrorException("请先完成谷歌验证码绑定");
        }
        $google_secret = $tempInfo['google_secret'];
        $google = new PHPGangsta_GoogleAuthenticator();
        $res = $google->verifyCode($google_secret, $code);
        if ($res) {
            return true;
        } else {
            throw  new RunErrorException("谷歌验证码错误");
        }
    }

//    敏感操作管理员ID
    public function checkSuperAdmin()
    {
        if (!in_array((int)$this->admin_id, [
            15,
            22,
            77,
            78,
            79
        ])) {
            throw  new RunErrorException('非法操作人员,当前管理员id:' . $this->admin_id);
        }
    }

//    可以普通操作的管理员Id
    public function checkActionAdminId()
    {
        if (!in_array((int)$this->admin_id, [
            15,
            21,
            22,
            23,
            77,
            78,
            79,
            80
        ])) {
            throw  new RunErrorException('非法操作人员,当前管理员id:' . $this->admin_id . "#2");
        }
    }

    public function checkPassword($password)
    {

//        if ($this->role === 'admin') {
        if ($this->isAdmin()) {
            //        验证管理员密码
            $resPassword = Admin::checkPassword($this->admin_id, $password);
            if (!$resPassword) {
                return false;
            }
        } else {
            //        验证管理员密码
            $resPassword = \app\model\Mch::checkPassword($this->mch_id, $password);
            if (!$resPassword) {
                return false;
            }
        }
        return true;

    }

    public function isAdmin()
    {
        $role = JwtAuth::getRole();
        $tempArray = explode(',', $role);
        if (in_array('admin', $tempArray)) {
            return true;
        } else {
            return false;
        }

    }

    /**
     * 检查是否为敏感操作管理员
     * @return bool
     */
    public function isSuperAdmin()
    {
        if (!$this->isAdmin()) {
            return false;
        }
        $superAdminIds = [22, 78, 21, 77];
        return in_array((int)$this->admin_id, $superAdminIds);
    }
    
    /**
     * 获取所有可用权限定义
     * @return array 权限键值对数组，key为权限标识，value为权限名称
     */
    public static function getAllPermissions(): array
    {
        return [
            'order_view' => '查看订单',
            'order_history_view' => '订单历史',
            'pay_order_view' => '代付订单',
            'pay_order_history_view' => '代付订单历史',
            'order_export' => '订单导出',
            'withdraw_view' => '查看提现',
            'withdraw_apply' => '申请提现',
            'money_log' => '资金流水',
            'mch_yeji' => '业绩统计',
            'dashboard' => '仪表盘',
            'action_log_view' => '操作日志',
        ];
    }

    /**
     * 获取所有可用权限键列表
     * @return array 权限键数组
     */
    public static function getAllPermissionKeys(): array
    {
        return array_keys(self::getAllPermissions());
    }

    /**
     * 检查子账户权限
     * @param string $permission 权限标识
     * @return bool
     * @throws RunErrorException
     */
    public function checkMchChildPermission(string $permission)
    {
        // 如果不是子账户，直接通过
        if ($this->role !== 'mch_child') {
            return true;
        }
        
        // google_auth 权限始终允许（子账户登录必需，默认启用，不需要配置）
        if ($permission === 'google_auth') {
            return true;
        }
        
        // 获取子账户信息
        $mchChild = \app\model\MchChild::find($this->mch_id);
        if (empty($mchChild)) {
            throw new RunErrorException('子账户信息不存在');
        }
        
        // 如果权限字段为空，默认允许所有权限（向后兼容）
        if (empty($mchChild->permissions)) {
            return true;
        }
        
        // 解析权限列表
        $permissions = json_decode($mchChild->permissions, true);
        if (!is_array($permissions)) {
            // 如果解析失败，默认允许所有权限
            return true;
        }
        
        // 定义权限继承关系：order_view 包含以下权限
        $permissionInheritance = [
            'order_history_view' => 'order_view',      // 订单历史继承自查看订单
            'pay_order_view' => 'order_view',           // 代付订单继承自查看订单
            'pay_order_history_view' => 'order_view',  // 代付订单历史继承自查看订单
            'order_export' => 'order_view',              // 订单导出继承自查看订单
        ];
        
        // 检查直接权限
        if (in_array($permission, $permissions)) {
            return true;
        }
        
        // 检查权限继承：如果当前权限有父权限，检查是否拥有父权限
        if (isset($permissionInheritance[$permission])) {
            $parentPermission = $permissionInheritance[$permission];
            if (in_array($parentPermission, $permissions)) {
                return true;  // 拥有父权限，允许访问
            }
        }
        
        // 没有权限，抛出异常
        throw new RunErrorException('您没有权限执行此操作');
    }

   /**
     * 检查是否可以操作子账户权限设置
     * 仅商户主账户和敏感操作管理员可操作
     * @param int $childId 子账户ID
     * @throws RunErrorException
     */
    public function checkCanManageChildPermission(int $childId)
    {
        // 查询子账户信息
        $mchChild = \app\model\MchChild::find($childId);
        if (empty($mchChild)) {
            throw new RunErrorException('子账户不存在');
        }
        
        // 敏感操作管理员可以操作任何子账户
        if ($this->isSuperAdmin()) {
            return true;
        }
        
        // 商户主账户只能操作自己名下的子账户
        if ($this->role === 'mch') {
            if ($mchChild->mch_id != $this->mch_id) {
                throw new RunErrorException('无权限操作此子账户');
            }
            return true;
        }
        
        // 其他角色不允许操作
        throw new RunErrorException('无权限操作子账户权限设置');
    }

/**
     * 检查是否可以操作子账户（编辑、删除等）
     * 仅商户主账户和敏感操作管理员可操作
     * @param int $childId 子账户ID
     * @throws RunErrorException
     */
    public function checkCanManageChild(int $childId)
    {
        // 查询子账户信息
        $mchChild = \app\model\MchChild::find($childId);
        if (empty($mchChild)) {
            throw new RunErrorException('子账户不存在');
        }
        
        // 敏感操作管理员可以操作任何子账户
        if ($this->isSuperAdmin()) {
            return true;
        }
        
        // 商户主账户只能操作自己名下的子账户
        if ($this->role === 'mch') {
            if ($mchChild->mch_id != $this->mch_id) {
                throw new RunErrorException('无权限操作此子账户');
            }
            return true;
        }
        
        // 其他角色不允许操作
        throw new RunErrorException('无权限操作此子账户');
    }

    protected function initialize()
    {
        $jwt = request()->header('Authorization');
        if (empty($jwt)) {
            throw new RunErrorException('请重新登录#01');
        }
        parent::initialize();


//        获取商户ID
        $this->mch_id = JwtAuth::getId();
        $this->admin_id = JwtAuth::getId();
        $this->role = JwtAuth::getRole();
        JwtAuth::checkIp();


//        除了谷歌绑定接口全部提示 绑定谷歌
        if ($this->isEmployee()) {
            $info = Admin::where('id', $this->admin_id)->field('id,google_bind_at,google_secret')->find();
            if (!$info->google_bind_at || !$info->google_secret) {
                if ($this->request->controller() !== 'GoogleAuth') {
                    throw new RunErrorException('请点击安全中心完成谷歌验证码绑定#01');
                }
            }
        }
        if ($this->role === 'mch') {
            $info = \app\model\Mch::where('id', $this->mch_id)->field('id,google_bind_at,google_secret')->find();
            if (!$info->google_bind_at || !$info->google_secret) {
                if ($this->request->controller() !== 'GoogleAuth') {
                    throw new RunErrorException('请点击安全中心完成谷歌验证码绑定#02');
                }
            }
        }
        if ($this->role === 'mch_child') {
            $info = \app\model\MchChild::where('id', $this->mch_id)->field('id,google_bind_at,google_secret')->find();
            if (!$info->google_bind_at || !$info->google_secret) {
                if ($this->request->controller() !== 'GoogleAuth') {
                    throw new RunErrorException('请点击安全中心完成谷歌验证码绑定#03');
                }
            }
        }

        $this->AuthCheck();

    }

    //    提现打款

    public function isEmployee()
    {
        $role = JwtAuth::getRole();
        $tempArray = explode(',', $role);
        if (in_array('admin', $tempArray) || in_array('kefu', $tempArray) || in_array('kefu_zuzhang', $tempArray)) {
            return true;
        } else {
            return false;
        }

    }

    //    内部人员

    /**
     * 登录安全验证
     * @return void
     */
    private function AuthCheck()
    {
        

        $signHeader = request()->header('Sign');
        $timestamp = request()->header('timestamp');
        if ($signHeader  && $signHeader ) {
            // 从环境变量读取密钥
            $secretKey = env('ADMIN_SIGN_KEY', 'dalaohu');
            $csign = md5($timestamp . $secretKey);
            if ($csign != $signHeader){
                throw new AuthErrorException('请是使用有效的客户端登录#2');
            }
        } else {
            throw new AuthErrorException('请是使用有效的客户端登录');
        }

        $jwt = request()->header('Authorization');
        if (empty($jwt)) {
            throw new AuthErrorException('请重新登录#02');
        }
        
        // 处理Bearer前缀
        if (strpos($jwt, 'Bearer ') === 0) {
            $jwt = substr($jwt, 7); // 移除 "Bearer " 前缀
        }

        $role = JwtAuth::getRole();
        $tempArray = explode(',', $role);
        if (in_array('admin', $tempArray) || in_array('kefu', $tempArray) || in_array('kefu_zuzhang', $tempArray)) {
            $mode = new Admin();
            $mode = $mode->where('id', '=', $this->admin_id);
        } elseif (in_array('mch_child', $tempArray)) {
            // 子账户使用 MchChild 模型
            $mode = new \app\model\MchChild();
            $mode = $mode->where('id', '=', $this->mch_id);
        } else {
            $mode = new \app\model\Mch();
            $mode = $mode->where('id', '=', $this->mch_id);
        }

        // 开发关闭单点登录
        $dandian = \app\model\Config::getValueByKey('dandian_login');
//        商家的单独控制
        if ($this->role === 'mch') {
            $dandian = \app\model\Config::getValueByKey('mch_dandian_login');
        }
//        子账户的单独控制
        if ($this->role === 'mch_child') {
            $dandian = \app\model\Config::getValueByKey('mch_dandian_login');
        }
       if ($dandian) {


            $info = $mode->field('jwt_token,jwt_expire_at')->find();

            if (in_array('admin', $tempArray) || in_array('kefu', $tempArray) || in_array('kefu_zuzhang', $tempArray)) {
                $checkRes = checkIpAllow($info->ip, getRealIp());
                //            不在白名单的才会 验证单点   白名单IP 不验证单点
                if (!$checkRes) {
                    if ($jwt !== $info['jwt_token']) {
                        throw new AuthErrorException('请重新登录#adm1', '');
                    }
                    if (time() > strtotime($info['jwt_expire_at'])) {
                        throw new AuthErrorException('账户登录有效期已过,请重新登录');
                    }
                }
            } else {
                if ($jwt !== $info['jwt_token']) {
                    throw new AuthErrorException('请重新登录#mc1', '');
                }
                if (time() > strtotime($info['jwt_expire_at'])) {
                    throw new AuthErrorException('账户登录有效期已过,请重新登录');
                }
            }


        }

    }


}