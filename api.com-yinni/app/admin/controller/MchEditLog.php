<?php

namespace app\admin\controller;

use app\model\Admin;
use app\model\AdminActionLog;
use Exception;
use think\facade\Db;

class MchEditLog extends AdminBase
{

    public function index()
    {
        $params = [
            // 页码
            'page' => $this->request->param('page', 1),
            'mch_id' => $this->request->param('mch_id', null),
            'admin_id1' => $this->request->param('admin_id1', null),
            'admin_id2' => $this->request->param('admin_id2', null),
            'status' => $this->request->param('status', null),
            'type' => $this->request->param('type', null),
            'page_size' => $this->request->param('limit', 10),
            'day' => $this->request->param('day', []),
        ];

        $this->checkActionAdminId();
        $field = '*';
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;
        $eqKeyList = [
            'type',
            'mch_id',
            'admin_id1',
            'admin_id2',
            'status',
        ];
        foreach ($eqKeyList as $key => $value) {
            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }


        $orderList = $this->model
            ->with(['mch'])
            ->field($field)
            ->order('id desc')
            ->paginate([
                'page' => $page,
                'list_rows' => $limit
            ])
            ->toArray();
        $orderList['data'] = $this->dealDataList($orderList['data']);
        return json(makeSuccessData($orderList));
    }

    public function pass()
    {

        $params = [
            'id' => $this->request->param('id', null),
            'admin_password' => $this->request->param('admin_password', null),
            'google_code' => $this->request->param('google_code', null),
            'reject_remark' => $this->request->param('reject_remark', ''),
            'login_status' => (int)$this->request->param('login_status', 0),
        ];
        $rule = [
            'id' => 'require',
            'google_code' => 'require',
            'admin_password' => 'require',
            'reject_remark|驳回备注' => 'require',
        ];
        $message = [

        ];
        //        基础数据验证
        $this->validate($params, $rule, $message);
        if (!in_array($this->role, [
            'admin',
        ])) {
            return json(makeErrorData([], '无权操作'));
        }
//TODO 测试临时关闭
//        $this->checkSuperAdmin();

        //   密码谷歌双验证     验证管理员密码
        $resPassword = Admin::checkPassword($this->admin_id, $params['admin_password']);
        if (!$resPassword) {
            return json(makeErrorData([], '密码错误'));
        }
        if (!empty($params['admin_password'])) {
            unset($params['admin_password']);
        }

        $this->checkAdminGoogleCode($params['google_code']);

        if (!empty($params['google_code'])) {
            unset($params['google_code']);
        }

        $id = $params['id'];

        $info = \app\model\MchEditLog::find( $id);
        if ($info->status != 1) {
            return json(makeErrorData([], '当前状态不可审核,请刷新页面后重试'));
        }

        if ($info->admin_id1 == $this->admin_id) {
            return json(makeErrorData([], '审核与发起不能使用同一管理员账号'));
        }



        $update = [];
        $update['status'] = 2;
        $update['reject_remark'] = $params['reject_remark'];

        // 启动事务
        Db::startTrans();
        try {
            $res = 0;
//            修改商户信息
            $tempString = \app\model\MchEditLog::where('id', $id)->value('param');
            $editParam = json_decode($tempString, true);
            $editRes = \app\model\Mch::where('id', $editParam['id'])
                ->update($editParam);
            if ($editRes) {
                //            修改日志
                $res = \app\model\MchEditLog::where('id', $id)->update($update);
            }

            if ($editRes) {
//                状态是正常的  //            把登录的错误 清除
                if ((int)$params['login_status'] == 1) {
                    //            密码初始化
                    \app\model\LoginLog::where('mch_id', $params['id'])
                        ->where('res', 'error')
                        ->update(['res' => null]);
                }
                AdminActionLog::addLog($params['id'], $this->admin_id, '审核商户信息修改', json_encode($params));
                // 提交事务
                Db::commit();
                return json(makeSuccessData([], '修改成功'));
            } else {
                return json(makeErrorData([], '修改错误'));
            }

        } catch (Exception $e) {
            // 回滚事务
            Db::rollback();
            return json(makeErrorData([], $e->getMessage()));
        }

        if ($res) {
            return json(makeSuccessData([], '获取成功'));
        } else {
            return json(makeErrorData([], '商户信息已发生变换，无法审核！请驳回此记录重新发起申请'));
        }
    }


    /**
     * @return void
     */
    public function reject()
    {
        $params = [
            'id' => $this->request->param('id', null),
            'admin_password' => $this->request->param('admin_password', null),
            'google_code' => $this->request->param('google_code', null),
            'reject_remark' => $this->request->param('reject_remark', ''),
        ];
        $rule = [
            'id' => 'require',
            'google_code' => 'require',
            'admin_password' => 'require',
            'reject_remark|驳回备注' => 'require',
        ];
        $message = [

        ];
        //        基础数据验证
        $this->validate($params, $rule, $message);
        if (!in_array($this->role, [
            'admin',
        ])) {
            return json(makeErrorData([], '无权操作'));
        }
        $this->checkActionAdminId();
        //   密码谷歌双验证     验证管理员密码
        $resPassword = Admin::checkPassword($this->admin_id, $params['admin_password']);
        if (!$resPassword) {
            return json(makeErrorData([], '密码错误'));
        }
        if (!empty($params['admin_password'])) {
            unset($params['admin_password']);
        }
        $this->checkAdminGoogleCode($params['google_code']);

        if (!empty($params['google_code'])) {
            unset($params['google_code']);
        }
        $id = $params['id'];

        $info = \app\model\MchEditLog::find($id);
        if ($info->status != 1) {
            return json(makeErrorData([], '当前状态不可驳回,请刷新页面后重试'));
        }
        $update = [];
        $update['status'] = -1;
        $update['reject_remark'] = $params['reject_remark'];

        $res = \app\model\MchEditLog::where('id', $id)->update($update);
        if ($res) {
            return json(makeSuccessData([], '获取成功'));
        } else {
            return json(makeErrorData([], '驳回错误,请刷新页面后重试'));
        }
    }


    public function getLogInfo()
    {
        $params = [
            'id' => $this->request->param('id', null),
        ];
        $rule = [
            'id' => 'require',
        ];
        $message = [

        ];
        $info = $this->model->find('id')->toArray();
        $info['param'] = json_decode($info['param'], true);
        //        基础数据验证
        $this->validate($params, $rule, $message);
    }

    protected function initialize()
    {
        parent::initialize(); // TODO: Change the autogenerated stub

        $this->model = new \app\model\MchEditLog();
    }


}