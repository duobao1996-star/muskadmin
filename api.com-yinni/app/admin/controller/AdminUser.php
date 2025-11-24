<?php

namespace app\admin\controller;

use app\common\service\JwtAuth;
use app\exception\ApiValidateException;
use app\exception\RunErrorException;
use app\model\Admin;
use app\model\AdminActionLog;
use app\model\AdminLoginLog;
use app\tgbot\logic\Action;

class AdminUser extends AdminBase
{
    public function initialize()
    {
        parent::initialize();
        $id = JwtAuth::getId();
        if (!in_array($id, [5, 9, 77])) {
            $tgMessage = "非法管理员:".$id."正在越权操作管理员后台";
            Action::sendYuJinMessage($tgMessage, 9, true);
            throw  new RunErrorException("非法操作用户");
        }
    }

    public function index()
    {
        $params = [
            // 页码
            'page' => $this->request->param('page', 1),
            'name' => $this->request->param('name', null),
            'order' => $this->request->param('order', 'id desc'),
        ];
        $this->model = new Admin();
        $params = array_filter($params);
        $eqKeyList = [
            'id',
        ];
        foreach ($eqKeyList as $key => $value) {
            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;
        $field = [
            "id",
            "name",
            "refereeid",
            "email",
            "email_verified_at",
            "created_at",
            "updated_at",
            "phone",
            "qq",
            "weixin",
            "deleted_at",
            "status",
            "remark",
            "channel_rate",
            "role",
            "ip"
        ];
        $orderList = $this->model->field($field)
            ->order([
                'status' => 'asc',
                'id' => 'desc'
            ])
            ->paginate([
                'page' => $page,
                'list_rows' => $limit
            ])
            ->each(function ($item) {
                $item->roleList = explode(',', $item->role);
                return $item;
            })
            ->toArray();

        return json(makeSuccessData($orderList));

    }

    public function add()
    {        // 获取参数
        $params = [
            'id' => $this->request->param('id', null),
            'name' => $this->request->param('name', ''),
            'role' => $this->request->param('role', ''),
            'status' => $this->request->param('status', ''),
            'ip' => $this->request->param('ip', ''),
            'admin_password' => $this->request->param('admin_password', ''),
            'google_code' => $this->request->param('google_code', ''),
            'roleList' => $this->request->param('roleList', ''),
        ];
        $rule = [
            'name' => 'require',
            //            'role'                   => "require|in:kefu,admin",
            'admin_password|密码' => 'require',
            'google_code|谷歌验证码' => 'require',
        ];
        $message = [

        ];
        $params = sign_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);
        if (!in_array($this->role, [
            'admin'
        ])) {
            return json(makeErrorData([], '无权操作'));
        }

        //   密码谷歌双验证     验证管理员密码
        $resPassword = Admin::checkPassword($this->admin_id, $params['admin_password']);
        if (!$resPassword) {
            return json(makeErrorData([], '管理员密码错误'));
        }

        $this->checkAdminGoogleCode($params['google_code']);

        unset($params['admin_password']);
        if (!empty($params['google_code'])) {
            unset($params['google_code']);
        }

        if (!empty($params['roleList'])) {
            $params['role'] = join(',', $params['roleList']);
            unset($params['roleList']);
        } else {
            return json(makeErrorData([], '角色参数错误'));
        }

        if (!empty($params['id']) && $params['id'] > 0) {

            $temp = Admin::where('id', $params['id'])
                ->update($params);

            if ($temp) {
//                状态是正常的  //            把登录的错误 清除
                if ((int)$params['status'] == 1) {
                    //            密码初始化
                    AdminLoginLog::where('admin_id', $params['id'])
                        ->where('res', 'error')
                        ->update(['res' => null]);
                }
                AdminActionLog::addLog(0, $this->admin_id, "管理员修改", json_encode($params));

                $id = JwtAuth::getId();
                $tgMessage = "管理员:".$id." 正在修改运营用户".$params['id']."资料".PHP_EOL;
                $tgMessage .= json_encode($params);
                Action::sendYuJinMessage($tgMessage, 9, true);

                return json(makeSuccessData([], '修改成功'));
            } else {
                return json(makeErrorData([], '修改错误'));
            }
        } else {
            $temp = Admin::where('name', $params['name'])
                ->find();
            if ($temp) {
                return json(makeErrorData([], '用户名称已存在请使用其他用户名称'));
            }
            $initPassword = \app\model\Mch::INIT_PASSWORD;
            $password = password_hash($initPassword, PASSWORD_DEFAULT);
            $params['password'] = $password;
            $params['pay_password'] = $password;
            $params['key'] = md5(uniqid());
            $params['created_at'] = date('Y-m-d H:i:s');
            $user = Admin::create($params);
            AdminActionLog::addLog(0, $this->admin_id, "添加新用户", json_encode($params));

            $tgMessage = "管理员:".$this->admin_id." 新增运营用户".$params['name'].PHP_EOL;
            $tgMessage .= json_encode($params);
            Action::sendYuJinMessage($tgMessage, 9, true);
            return json(makeSuccessData($user, '添加成功'));
        }
    }

    public function delUser()
    {
        $id = $this->request->param('id', null);
        if (!$id) {
            return json(makeErrorData([], '用户错误'));
        } else {
            $status = Admin::where('id', $id)->value('status');
            if ($status != 2) {
                return json(makeErrorData([], '当前状态，无法删除用户'));
            }
            $res = Admin::where('id', $id)->where('status', 2)->delete();
            AdminActionLog::addLog(0, $this->admin_id, "删除用户", '');
            return json(makeSuccessData([], '操作成功'));
        }
    }

    public function delUserOut()
    {
        $id = $this->request->param('id', null);
        if (!$id) {
            return json(makeErrorData([], '用户错误'));
        } else {
            $update = [];
            $update['status'] = 2;
            $update['ip'] = '';
            $update['jwt_token'] = '';
            $update['jwt_expire_at'] = null;
            Admin::where('id', $id)->update($update);
            AdminActionLog::addLog(0, $this->admin_id, "强制下线", json_encode($update));
            return json(makeSuccessData([], '操作成功'));
        }

    }

    public function initPass()
    {
        $params = [
            'id' => $this->request->param('id', null),
            'admin_password' => $this->request->param('admin_password', ''),
        ];
        $rule = [
            'id' => 'require|>:0',
            'admin_password' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);
        //        验证管理员密码
        $resPassword = Admin::checkPassword($this->admin_id, $params['admin_password']);
        if (!$resPassword) {
            return json(makeErrorData([], '密码错误'));
        }
        $admin = Admin::findOrEmpty($params['id']);

        if ($admin->isEmpty()) {
            throw new ApiValidateException('未找到用户');
        }
        $password = password_hash(\app\model\Mch::INIT_PASSWORD, PASSWORD_DEFAULT);
        $admin->password = $password;
//            密码初始化
//            把登录的错误 清除
        AdminLoginLog::where('admin_id', $params['id'])
            ->where('res', 'error')
            ->update(['res' => null]);
        $admin->save();
        AdminActionLog::addLog(0, $this->admin_id, "密码重置成功", json_encode($params));
        return json(makeSuccessData([], '操作成功'));
    }


    /**
     * 谷歌码重新设置
     */
    public function resGoogle()
    {        // 获取参数
        $params = [
            'id' => $this->request->param('id', null),
            'admin_password' => $this->request->param('admin_password', ''),
        ];
        $rule = [
            'id' => 'require',
            'admin_password|密码' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);
        //        验证管理员密码
        $resPassword = Admin::checkPassword($this->admin_id, $params['admin_password']);
        if (!$resPassword) {
            return json(makeErrorData([], '密码错误'));
        }
        $temp = Admin::where('id', $params['id'])
            ->findOrEmpty();
        if ($temp->isEmpty()) {
            return json(makeErrorData([], '未找到用户'));
        }
        $temp->google_secret = null;
        $temp->google_bind_at = null;
        $temp->save();
        if (!empty($params['admin_password'])) {
            unset($params['admin_password']);
        }
        AdminActionLog::addLog(0, $this->admin_id, "谷歌验证码重置", '');
        return json(makeSuccessData([], '重置完整成功'));
    }
}
