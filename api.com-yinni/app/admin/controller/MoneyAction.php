<?php

namespace app\admin\controller;

use app\model\Admin;
use app\model\AdminActionLog;
use app\model\FundAdjustment;
use app\tgbot\logic\Action;
use Exception;
use think\facade\Db;

class MoneyAction extends AdminBase
{
    public function index()
    {
        $params = [
            // 页码
            'page' => $this->request->param('page', 1),
            'status' => $this->request->param('status', null),
            'mch_id' => $this->request->param('mch_id', null),
            'page_size' => $this->request->param('limit', 10),
        ];
        $this->model = $this->model->with([
            'mch' => function ($query) {
                $query->field('id,name');
            }
        ]);
        
        // 权限过滤
        if ($this->role === 'mch') {
            $this->model = $this->model->where('mch_id', '=', $this->mch_id);
        }
        if ($this->role === 'mch_child') {
            // 子账户只能看所属主商户的资金调整记录
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $this->model = $this->model->where('mch_id', '=', $mchChild->mch_id);
            } else {
                // 如果没有找到子账户或主商户ID，返回空结果
                $this->model = $this->model->where('mch_id', '=', -1);
            }
        }
        
        $eqKeyList = [
            'status',
            'mch_id'
        ];
        foreach ($eqKeyList as $key => $value) {
            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }
//
        $field = '*';
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;
        $orderList = $this->model->field($field)->order('id desc')->paginate([
            'page' => $page,
            'list_rows' => $limit
        ])->toArray();
        $orderList['data'] = $this->dealDataList($orderList['data']);
        return json(makeSuccessData($orderList));
    }

    public function action()
    {
//        后台的资金调整  增加 或 抵消
//        管理员操作
        $params = [
            'id' => $this->request->param('id', null),
            'money' => $this->request->param('money', ''),
            'remark' => $this->request->param('remark', null),
            'password' => $this->request->param('password', ''),
            'google_code' => $this->request->param('google_code', ''),
        ];
        $rule = [
            'id' => 'require',
            'password|管理员密码' => 'require',
            'google_code|谷歌验证' => 'require',
            'money|调整金额' => 'require|elt:150000000',
            'remark|备注' => 'require',
        ];
        $message = [
            'id.require' => '请选择要调整的商户',
            'password.require' => '请输入管理员密码',
            'google_code.require' => '请输入谷歌验证码',
            'money.require' => '请输入调整金额',
            'money.elt' => '调整金额不能超过1.5亿元，请检查输入金额',
            'remark.require' => '请输入调整备注说明'
        ];


//        基础数据验证
        $this->validate($params, $rule, $message);

//        验证管理员密码
        $resPassword = Admin::checkPassword($this->admin_id, $params['password']);
        if (!$resPassword) {
            return json(makeErrorData([], '管理员密码错误，请重新输入'));
        }

        $this->checkAdminGoogleCode($params['google_code']);
//        Action::sendMessage('管理员:' . $this->admin_id . "发起本金调整金额:" . $params['money'] . " 商户：" . $params['id'], Tgchat::getWarnChatId($this->admin_id, Tgchat::TYPE_YUJJIN));

        // $tgMessage = '管理员:' . $this->admin_id . "发起本金调整金额:" . $params['money'] . " 商户：" . $params['id'];
        // Action::sendYuJinMessage($tgMessage, $this->admin_id);

        Db::startTrans();
        try {
            $actionData = [];
            $actionData['admin_id'] = $this->admin_id;
            $actionData['mch_id'] = $params['id'];
            $actionData['remark'] = $params['remark'];
            $actionData['money'] = $params['money'];
            $id = FundAdjustment::addLog($actionData);
            $actionData['id'] = $id;

            AdminActionLog::addLog($params['id'], $this->admin_id, '添加本金调整单:' . $params['money'], json_encode($actionData));
            // 提交事务
            Db::commit();
            return json(makeSuccessData($actionData, '资金调整申请提交成功，等待审核'));
        } catch (Exception $e) {
            // 回滚事务
            Db::rollback();
            return json(makeErrorData([], '资金调整申请失败：' . $e->getMessage()));
//            return json(makeErrorData([],'操作错误'.$e->getMessage().$e->getLine().$e->getFile()));
        }
    }


    //    账户的资金操作

    public function check()
    {

        //        后台的资金调整  增加 或 抵消
//        管理员操作
        $params = [
            'id' => $this->request->param('id', null),
            'status' => $this->request->param('status', ''),

            'google_code' => $this->request->param('google_code', ''),
        ];
        $rule = [
            'id' => 'require',
            'status' => 'require',
            'google_code|谷歌验证' => 'require',
        ];
        $message = [

        ];
//        基础数据验证
        $this->validate($params, $rule, $message);
        $this->checkAdminGoogleCode($params['google_code']);
        $addAdminId = FundAdjustment::where('id', $params['id'])->value('admin_id');
        if ($params['status'] === FundAdjustment::STATUS_SUCCESS) {
            $this->checkSuperAdmin();
            if ($addAdminId == $this->admin_id) {
                return json(makeErrorData([], '请使用其他账号审核'));
            }
        }
        $info = FundAdjustment::where('id', $params['id'])->find();

        if ($info->money < 0) {
//            获取商户当前的余额
            $dbMoney = \app\model\Mch::where('id', $info->mch_id)->value('money');
            if ($dbMoney < abs($info->money)) {
                return json(makeErrorData([], '当前商户余额不足,无法完成扣款'));
            }
        }

        Db::startTrans();
        try {
            if ($params['status'] === FundAdjustment::STATUS_FAIL) {
                $saveData = [];
                $saveData['check_id'] = $this->admin_id;
                $saveData['status'] = FundAdjustment::STATUS_FAIL;
                $saveData['remark'] = FundAdjustment::where('id', $params['id'])->value('remark');
                FundAdjustment::where('id', $params['id'])->where('status', FundAdjustment::STATUS_DEFAULT)->update($saveData);
            }
            if ($params['status'] === FundAdjustment::STATUS_SUCCESS) {
                $saveData = [];
                $saveData['check_id'] = $this->admin_id;
                $saveData['status'] = FundAdjustment::STATUS_SUCCESS;
                $saveData['remark'] = FundAdjustment::where('id', $params['id'])->value('remark');
                $resNum = FundAdjustment::where('id', $params['id'])->where('status', FundAdjustment::STATUS_DEFAULT)->update($saveData);
                if ($resNum) {
                    \app\model\Mch::MoneyAction($info->mch_id, $info->money, $info->money > 0 ? \app\model\MoneyLog::TYPE_1 : \app\model\MoneyLog::TYPE_101, $info->remark);
                    AdminActionLog::addLog($params['id'], $this->admin_id, '调整单审核:' . $info->money, json_encode($info));
                } else {
                    Db::rollback();
                    return json(makeSuccessData([], '审核失败'));
                }
            }
            // 提交事务
            Db::commit();
            return json(makeSuccessData([], '操作成功'));
        } catch (Exception $e) {
            // 回滚事务
            Db::rollback();
            return json(makeErrorData([], $e->getMessage()));
//            return json(makeErrorData([],'操作错误'.$e->getMessage().$e->getLine().$e->getFile()));
        }

    }

    protected function initialize()
    {
        parent::initialize(); // TODO: Change the autogenerated stub

        $this->model = new FundAdjustment();
    }
}
