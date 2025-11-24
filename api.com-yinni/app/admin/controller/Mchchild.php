<?php
namespace app\admin\controller;

use app\model\MchChild as MchChildModel;
use app\model\MchActionLog;
use PHPGangsta_GoogleAuthenticator;

class MchChild extends AdminBase
{
    public function index()
    {
        // 获取查询参数
        $name = $this->request->param('name', '');
        $page = $this->request->param('page', 1);
        $limit = $this->request->param('limit', 20);
        
        $model = new MchChildModel();
        
        // 使用别名，方便后续查询
        $model = $model->alias('mc');
        
        // 如果传入了name参数，进行模糊查询
        if (!empty($name)) {
            $model = $model->where('mc.name', 'like', '%' . $name . '%');
        }
        
        // 根据角色添加权限过滤
        if ($this->role === 'mch') {
            // 商户只能查看自己名下的子账户
            $model = $model->where('mc.mch_id', '=', $this->mch_id);
        } elseif ($this->role === 'mch_child') {
            // 子账户只能查看所属主商户的子账户
            $mchChild = MchChildModel::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $model = $model->where('mc.mch_id', '=', $mchChild->mch_id);
            } else {
                // 如果没有找到子账户或主商户ID，返回空结果
                $model = $model->where('mc.mch_id', '=', -1);
            }
        }
        // 注意：如果是 admin 或其他角色，不添加过滤条件，可以查看所有子账户
        
        // 使用 JOIN 查询关联主账户表
        $list = $model->join('mch m', 'mc.mch_id = m.id', 'LEFT')
            ->field('mc.id,mc.name,mc.status,mc.remark,mc.google_bind_at,mc.created_at,mc.updated_at,mc.mch_id as main_account_id,m.name as main_account_name,mc.permissions')
            ->order('mc.id desc')
            ->paginate([
                'page' => $page,
                'list_rows' => $limit
            ]);
            
        return json(makeSuccessData($list, '获取成功'));
    }

    /**
     * 添加子账户
     */
    public function add()
    {
        // 获取请求参数
        $data = $this->request->post();
        
        // 验证必填字段
        if (empty($data['name'])) {
            return json(makeErrorData('name不能为空'));
        }
        
        if (empty($data['password'])) {
            return json(makeErrorData('password不能为空'));
        }
        
        // 验证谷歌验证码
        if (empty($data['google_code'])) {
            return json(makeErrorData('google_code不能为空'));
        }
        
        // 根据用户角色验证谷歌验证码
        if ($this->role === 'mch') {
            $this->checkMchGoogleCode($data['google_code']);
        } else {
            $this->checkAdminGoogleCode($data['google_code']);
        }
        
        // 获取当前登录用户的mch_id
        $mchId = $this->mch_id;
        
        // 检查名称是否已被使用（同一商户下）
        $exists = MchChildModel::where('name', $data['name'])
            ->where('mch_id', $mchId)
            ->find();
        if ($exists) {
            return json(makeErrorData('该名称已被使用'));
        }
        
        // 验证密码长度
        if (strlen($data['password']) < 6) {
            return json(makeErrorData('密码长度不能少于6位'));
        }
        
        // 设置默认值
        $insertData = [
            'mch_id' => $mchId,
            'name' => $data['name'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT), // 使用 bcrypt 加密密码
            'status' => isset($data['status']) ? $data['status'] : 1,
            'remark' => isset($data['remark']) ? $data['remark'] : '',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // 处理权限配置（如果传入了权限参数）
        if (isset($data['permissions']) && is_array($data['permissions'])) {
            // 使用统一的权限定义
            $allPermissionKeys = AdminBase::getAllPermissionKeys();
            
            // 验证权限列表
            $validPermissions = [];
            foreach ($data['permissions'] as $permission) {
                if (in_array($permission, $allPermissionKeys)) {
                    $validPermissions[] = $permission;
                }
            }
            
            // 去重并排序
            $validPermissions = array_unique($validPermissions);
            sort($validPermissions);
            
            // 设置权限（如果为空则不设置，保持默认行为：允许所有权限）
            if (!empty($validPermissions)) {
                $insertData['permissions'] = json_encode($validPermissions, JSON_UNESCAPED_UNICODE);
            }
        }
        
        try {
            $model = new MchChildModel();
            $result = $model->save($insertData);
            
            if ($result) {
                // 记录操作日志
                $operatorType = $this->role === 'mch' ? '商户' : '管理员';
                $operatorId = $this->role === 'mch' ? $this->mch_id : $this->admin_id;
                MchActionLog::addLog($mchId, "{$operatorType}(ID:{$operatorId})添加子账户: {$data['name']}");
                
                return json(makeSuccessData(['id' => $model->id], '添加成功'));
            } else {
                return json(makeErrorData('添加失败'));
            }
        } catch (\Exception $e) {
            return json(makeErrorData('添加失败: ' . $e->getMessage()));
        }
    }

    /**
     * 获取谷歌验证绑定信息（生成二维码）
     */
    public function getBindInfo()
    {
        $params = [
            'id' => $this->request->param('id', null),
        ];
        
        if (empty($params['id'])) {
            return json(makeErrorData('子账户ID不能为空'));
        }
        
        // 查询子账户
        $mchChild = MchChildModel::find($params['id']);
        if (empty($mchChild)) {
            return json(makeErrorData('子账户不存在'));
        }
        
        // 权限检查：商户只能操作自己名下的子账户，敏感操作管理员可以操作所有
        $this->checkCanManageChild($params['id']);
        
        if ($mchChild->google_bind_at) {
            $resData = [];
            $resData['google_bind_at'] = $mchChild->google_bind_at;
            $resData['is_bind'] = true;
            return json(makeSuccessData($resData, '已绑定'));
        } else {
            $country = env('app.country', 'yuenan');
            $user_display = $mchChild->id . '-' . (!empty($mchChild->name) ? $mchChild->name : 'User');
            $username = $user_display;
            $app_name = 'Musk:' . $country;
            
            $google = new PHPGangsta_GoogleAuthenticator();
            $secret = $google->createSecret();
            $qrcode_url = $google->getQRCodeGoogleUrl($username, $secret, $app_name);
            
            $mchChild->google_secret = $secret;
            $mchChild->save();
            
            $resData = [];
            $resData['qrcode_url'] = $qrcode_url;
            $resData['is_bind'] = false;
            return json(makeSuccessData($resData, '获取成功'));
        }
    }

    /**
     * 绑定谷歌验证码
     */
    public function bindGoogle()
    {
        $params = [
            'id' => $this->request->param('id', null),
            'code' => $this->request->param('code', null),
        ];
        
        if (empty($params['id'])) {
            return json(makeErrorData('子账户ID不能为空'));
        }
        
        if (empty($params['code'])) {
            return json(makeErrorData('谷歌验证码不能为空'));
        }
        
        // 查询子账户
        $mchChild = MchChildModel::find($params['id']);
        if (empty($mchChild)) {
            return json(makeErrorData('子账户不存在'));
        }
        
        // 权限检查：商户只能操作自己名下的子账户，敏感操作管理员可以操作所有
        $this->checkCanManageChild($params['id']);
        
        // 验证谷歌验证码
        $google = new PHPGangsta_GoogleAuthenticator();
        $res = $google->verifyCode($mchChild->google_secret, $params['code']);
        
        if ($res) {
            $mchChild->google_bind_at = date('Y-m-d H:i:s');
            $mchChild->save();
            
            // 记录操作日志
            $operatorType = $this->role === 'mch' ? '商户' : '管理员';
            $operatorId = $this->role === 'mch' ? $this->mch_id : $this->admin_id;
            MchActionLog::addLog($mchChild->mch_id, "{$operatorType}(ID:{$operatorId})为子账户 {$mchChild->name} 绑定谷歌验证码");
            
            return json(makeSuccessData([
                'google_bind_at' => date('Y-m-d H:i:s')
            ], '绑定谷歌验证码成功'));
        } else {
            return json(makeErrorData([], '验证码错误'));
        }
    }

    /**
     * 解绑谷歌验证码
     */
    public function unbindGoogle()
    {
        $params = [
            'id' => $this->request->param('id', null),
            'code' => $this->request->param('code', null),
        ];
        
        if (empty($params['id'])) {
            return json(makeErrorData('子账户ID不能为空'));
        }
        
        if (empty($params['code'])) {
            return json(makeErrorData('谷歌验证码不能为空'));
        }
        
        // 查询子账户
        $mchChild = MchChildModel::find($params['id']);
        if (empty($mchChild)) {
            return json(makeErrorData('子账户不存在'));
        }
        
        // 权限检查：商户只能操作自己名下的子账户，敏感操作管理员可以操作所有
        $this->checkCanManageChild($params['id']);
        
        // 验证谷歌验证码
        $google = new PHPGangsta_GoogleAuthenticator();
        $res = $google->verifyCode($mchChild->google_secret, $params['code']);
        
        if ($res) {
            $mchChild->google_bind_at = null;
            $mchChild->google_secret = null;
            $mchChild->save();
            
            // 记录操作日志
            $operatorType = $this->role === 'mch' ? '商户' : '管理员';
            $operatorId = $this->role === 'mch' ? $this->mch_id : $this->admin_id;
            MchActionLog::addLog($mchChild->mch_id, "{$operatorType}(ID:{$operatorId})为子账户 {$mchChild->name} 解绑谷歌验证码");
            
            return json(makeSuccessData([], '解绑谷歌验证码成功'));
        } else {
            return json(makeErrorData([], '验证码错误'));
        }
    }

    /**
     * 获取子账户详情（用于编辑）
     */
    public function edit()
    {
        $params = [
            'id' => $this->request->param('id', null),
        ];
        
        if (empty($params['id'])) {
            return json(makeErrorData('子账户ID不能为空'));
        }
        
        // 查询子账户
        $mchChild = MchChildModel::find($params['id']);
        if (empty($mchChild)) {
            return json(makeErrorData('子账户不存在'));
        }
        
        // 权限检查：商户只能查看自己名下的子账户，敏感操作管理员可以查看所有
        $this->checkCanManageChild($params['id']);
        
        // 解析权限列表
        $permissions = [];
        if (!empty($mchChild->permissions)) {
            $permissions = json_decode($mchChild->permissions, true);
            if (!is_array($permissions)) {
                $permissions = [];
            }
        }
        
        // 返回子账户信息（不返回密码）
        $data = [
            'id' => $mchChild->id,
            'name' => $mchChild->name,
            'status' => $mchChild->status,
            'remark' => $mchChild->remark,
            'google_bind_at' => $mchChild->google_bind_at,
            'created_at' => $mchChild->created_at,
            'updated_at' => $mchChild->updated_at,
            'mch_id' => $mchChild->mch_id,
            'permissions' => $permissions,
        ];
        
        return json(makeSuccessData($data, '获取成功'));
    }

    /**
     * 更新子账户信息
     */
    public function update()
    {
        $params = [
            'id' => $this->request->param('id', null),
            'name' => $this->request->param('name', ''),
            'password' => $this->request->param('password', ''),
            'status' => $this->request->param('status', null),
            'remark' => $this->request->param('remark', ''),
            'google_code' => $this->request->param('google_code', ''),
            'permissions' => $this->request->param('permissions', []),
        ];
        
        if (empty($params['id'])) {
            return json(makeErrorData('子账户ID不能为空'));
        }
        
        // 验证谷歌验证码
        if (empty($params['google_code'])) {
            return json(makeErrorData('google_code不能为空'));
        }
        
        // 根据用户角色验证谷歌验证码
        if ($this->role === 'mch') {
            $this->checkMchGoogleCode($params['google_code']);
        } else {
            $this->checkAdminGoogleCode($params['google_code']);
        }
        
        // 查询子账户
        $mchChild = MchChildModel::find($params['id']);
        if (empty($mchChild)) {
            return json(makeErrorData('子账户不存在'));
        }
        
        // 权限检查：商户只能修改自己名下的子账户，敏感操作管理员可以修改所有
        $this->checkCanManageChild($params['id']);
        
        // 构建更新数据
        $updateData = [
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // 更新名称
        if (!empty($params['name'])) {
            // 检查名称是否已被其他子账户使用（同一商户下）
            $exists = MchChildModel::where('name', $params['name'])
                ->where('mch_id', $mchChild->mch_id)
                ->where('id', '<>', $params['id'])
                ->find();
            if ($exists) {
                return json(makeErrorData('该名称已被使用'));
            }
            $updateData['name'] = $params['name'];
        }
        
        // 更新密码（如果提供了新密码）
        if (!empty($params['password'])) {
            if (strlen($params['password']) < 6) {
                return json(makeErrorData('密码长度不能少于6位'));
            }
            $updateData['password'] = password_hash($params['password'], PASSWORD_DEFAULT);
        }
        
        // 更新状态
        if (isset($params['status'])) {
            $updateData['status'] = (int)$params['status'];
        }
        
        // 更新备注
        if (isset($params['remark'])) {
            $updateData['remark'] = $params['remark'];
        }
        
        // 处理权限配置（如果传入了权限参数）
        if (isset($params['permissions']) && is_array($params['permissions'])) {
            // 使用统一的权限定义
            $allPermissionKeys = AdminBase::getAllPermissionKeys();
            
            // 验证权限列表
            $validPermissions = [];
            foreach ($params['permissions'] as $permission) {
                if (in_array($permission, $allPermissionKeys)) {
                    $validPermissions[] = $permission;
                }
            }
            
            // 去重并排序
            $validPermissions = array_unique($validPermissions);
            sort($validPermissions);
            
            // 更新权限（如果为空则设置为 null，表示允许所有权限）
            if (!empty($validPermissions)) {
                $updateData['permissions'] = json_encode($validPermissions, JSON_UNESCAPED_UNICODE);
            } else {
                // 如果传入空数组，表示清空权限（设置为 null，允许所有权限）
                $updateData['permissions'] = null;
            }
        }
        
        try {
            $result = $mchChild->save($updateData);
            
            if ($result) {
                // 记录操作日志
                $operatorType = $this->role === 'mch' ? '商户' : '管理员';
                $operatorId = $this->role === 'mch' ? $this->mch_id : $this->admin_id;
                $logContent = "{$operatorType}(ID:{$operatorId})修改子账户 {$mchChild->name} 信息: " . json_encode($updateData, JSON_UNESCAPED_UNICODE);
                MchActionLog::addLog($mchChild->mch_id, $logContent);
                
                return json(makeSuccessData(['id' => $mchChild->id], '修改成功'));
            } else {
                return json(makeErrorData('修改失败'));
            }
        } catch (\Exception $e) {
            return json(makeErrorData('修改失败: ' . $e->getMessage()));
        }
    }

    /**
     * 删除子账户
     */
    public function delete()
    {
        $params = [
            'id' => $this->request->param('id', null),
            'google_code' => $this->request->param('google_code', ''),
        ];
        
        if (empty($params['id'])) {
            return json(makeErrorData('子账户ID不能为空'));
        }
        
        // 验证谷歌验证码
        if (empty($params['google_code'])) {
            return json(makeErrorData('google_code不能为空'));
        }
        
        // 根据用户角色验证谷歌验证码
        if ($this->role === 'mch') {
            $this->checkMchGoogleCode($params['google_code']);
        } else {
            $this->checkAdminGoogleCode($params['google_code']);
        }
        
        // 查询子账户
        $mchChild = MchChildModel::find($params['id']);
        if (empty($mchChild)) {
            return json(makeErrorData('子账户不存在'));
        }
        
        // 权限检查：商户只能删除自己名下的子账户，敏感操作管理员可以删除所有
        $this->checkCanManageChild($params['id']);
        
        // 记录删除前的信息（用于日志）
        $childName = $mchChild->name;
        $mchId = $mchChild->mch_id;
        
        try {
            // 删除子账户
            $result = $mchChild->delete();
            
            if ($result) {
                // 记录操作日志
                $operatorType = $this->role === 'mch' ? '商户' : '管理员';
                $operatorId = $this->role === 'mch' ? $this->mch_id : $this->admin_id;
                MchActionLog::addLog($mchId, "{$operatorType}(ID:{$operatorId})删除子账户: {$childName}");
                
                return json(makeSuccessData([], '删除成功'));
            } else {
                return json(makeErrorData('删除失败'));
            }
        } catch (\Exception $e) {
            return json(makeErrorData('删除失败: ' . $e->getMessage()));
        }
    }

    /**
     * 获取子账户权限列表
     * 如果传入主商户ID，返回所有权限（全部启用，表示主商户拥有所有权限）
     */
    public function getPermissions()
    {
        $params = [
            'id' => $this->request->param('id', null),
        ];
        
        if (empty($params['id'])) {
            return json(makeErrorData('ID不能为空'));
        }
        
        // 定义核心权限列表（与前端界面显示的6个权限一致）
        $corePermissions = [
            'order_view' => '查看订单',
            'withdraw_view' => '查看提现',
            'withdraw_apply' => '申请提现',
            'money_log' => '资金流水',
            'mch_yeji' => '业绩统计',
            'dashboard' => '仪表盘',
        ];
        
        // 先尝试查询子账户
        $mchChild = MchChildModel::find($params['id']);
        
        if (!empty($mchChild)) {
            // 找到子账户，返回子账户的权限配置
            // 检查操作权限
            $this->checkCanManageChildPermission($params['id']);
            
            // 解析当前权限
            $currentPermissions = [];
            if (!empty($mchChild->permissions)) {
                $currentPermissions = json_decode($mchChild->permissions, true);
                if (!is_array($currentPermissions)) {
                    $currentPermissions = [];
                }
            }
            
            // 构建权限列表（只返回核心权限）
            $permissionList = [];
            foreach ($corePermissions as $key => $name) {
                $permissionList[] = [
                    'key' => $key,
                    'name' => $name,
                    'enabled' => in_array($key, $currentPermissions)
                ];
            }
            
            // 只返回核心权限中已配置的权限
            $currentCorePermissions = array_intersect($currentPermissions, array_keys($corePermissions));
            
            return json(makeSuccessData([
                'child_id' => $mchChild->id,
                'child_name' => $mchChild->name,
                'mch_id' => $mchChild->mch_id,
                'account_type' => 'sub_account',
                'permissions' => $permissionList,
                'current_permissions' => $currentCorePermissions
            ], '获取成功'));
        }
        
        // 如果没有找到子账户，检查是否是主商户ID
        $mch = \app\model\Mch::find($params['id']);
        if (!empty($mch)) {
            // 检查权限：只有该商户主账户或敏感操作管理员可以查看
            if ($this->role === 'mch') {
                if ($mch->id != $this->mch_id) {
                    return json(makeErrorData('无权限查看此商户的权限配置'));
                }
            } elseif (!$this->isSuperAdmin()) {
                return json(makeErrorData('无权限查看权限配置'));
            }
            
            // 主商户默认拥有所有权限，返回核心权限列表（全部启用）
            $permissionList = [];
            foreach ($corePermissions as $key => $name) {
                $permissionList[] = [
                    'key' => $key,
                    'name' => $name,
                    'enabled' => true  // 主商户默认拥有所有权限
                ];
            }
            
            return json(makeSuccessData([
                'mch_id' => $mch->id,
                'mch_name' => $mch->name,
                'account_type' => 'main_account',
                'permissions' => $permissionList,
                'current_permissions' => array_keys($corePermissions)  // 返回所有核心权限键
            ], '获取成功'));
        }
        
        // 既不是子账户也不是主商户
        return json(makeErrorData('账户不存在'));
    }

    /**
     * 设置子账户权限
     */
    public function setPermissions()
    {
        $params = [
            'id' => $this->request->param('id', null),
            'permissions' => $this->request->param('permissions', []),
            'google_code' => $this->request->param('google_code', ''),
        ];
        
        if (empty($params['id'])) {
            return json(makeErrorData('子账户ID不能为空'));
        }
        
        // 检查操作权限
        $this->checkCanManageChildPermission($params['id']);
        
        // 验证谷歌验证码
        if (empty($params['google_code'])) {
            return json(makeErrorData('google_code不能为空'));
        }
        
        // 根据用户角色验证谷歌验证码
        if ($this->role === 'mch') {
            $this->checkMchGoogleCode($params['google_code']);
        } else {
            $this->checkAdminGoogleCode($params['google_code']);
        }
        
        // 查询子账户
        $mchChild = MchChildModel::find($params['id']);
        if (empty($mchChild)) {
            return json(makeErrorData('子账户不存在'));
        }
        
        // 使用统一的权限定义
        $allPermissionKeys = AdminBase::getAllPermissionKeys();
        
        // 验证权限列表
        $validPermissions = [];
        if (is_array($params['permissions'])) {
            foreach ($params['permissions'] as $permission) {
                if (in_array($permission, $allPermissionKeys)) {
                    $validPermissions[] = $permission;
                }
            }
        }
        
        // 去重并排序
        $validPermissions = array_unique($validPermissions);
        sort($validPermissions);
        
        // 更新权限
        $mchChild->permissions = json_encode($validPermissions, JSON_UNESCAPED_UNICODE);
        $mchChild->updated_at = date('Y-m-d H:i:s');
        
        try {
            $result = $mchChild->save();
            
            if ($result) {
                // 记录操作日志
                $operatorType = $this->role === 'mch' ? '商户' : '管理员';
                $operatorId = $this->role === 'mch' ? $this->mch_id : $this->admin_id;
                MchActionLog::addLog($mchChild->mch_id, "{$operatorType}(ID:{$operatorId})为子账户 {$mchChild->name} 设置权限: " . implode(',', $validPermissions));
                
                return json(makeSuccessData([
                    'id' => $mchChild->id,
                    'permissions' => $validPermissions
                ], '设置成功'));
            } else {
                return json(makeErrorData('设置失败'));
            }
        } catch (\Exception $e) {
            return json(makeErrorData('设置失败: ' . $e->getMessage()));
        }
    }
}
