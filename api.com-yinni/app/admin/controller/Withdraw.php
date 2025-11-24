<?php

namespace app\admin\controller;

use app\exception\RunErrorException;
use app\model\Admin;
use app\model\AdminActionLog;
use app\model\Mch;
use app\model\MchActionLog;
use app\model\MoneyLog;
use Exception;
use think\facade\Db;
use think\facade\Log;
use think\response\Json;

class Withdraw extends AdminBase
{
//    提现状态

    public function index()
    {
        // 检查子账户权限
        $this->checkMchChildPermission('withdraw_view');

        $params = [
            // 页码
            'page' => $this->request->param('page', 1),
            'name' => $this->request->param('name', null),
            'page_size' => $this->request->param('limit', 10),
            'mch_id' => $this->request->param('mch_id', null),
            'status' => $this->request->param('status', null),
            'created_at' => $this->request->param('created_at', null),
        ];
        $params = array_filter($params);
        if (!empty($params['name'])) {
            $this->model = $this->model->where('name', 'like', '%' . $params['name'] . '%');
        }
        //        带商户ID条件
        if ($this->role === 'mch') {
            $this->model = $this->model->where('mch_id', '=', $this->mch_id);
        }
        if ($this->role === 'mch_child') {
            // 子账户只能看所属主商户的提现记录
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
        if (!empty($params['created_at'])) {
            $this->model = $this->model->whereBetweenTime('created_at', $params['created_at'][0], $params['created_at'][1]);
        }
        if ($this->role == 'daili') {
//            $mchIds = \app\model\Mch::where('daili_id', '=', $this->mch_id)->column('id');
            $this->model = $this->model->where('mch_id', '=', $this->mch_id);
        }
        $field = '*';
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;
        $domain = \app\model\Config::getValueByKey('admin_api_url');
        $orderList = $this->model->field($field)->order('id desc')->paginate([
            'page' => $page,
            'list_rows' => $limit
        ])->each(function ($item) use ($domain) {
            if ($item['pay_img']) {
                $item['pay_img'] = $domain . $item['pay_img'];
            }
        })->toArray();
        $orderList['data'] = array_values($this->dealDataList($orderList['data']));
        $countInfo = [];
        $countInfo['verify_total'] = $this->model->whereNotNull('verify_at')->count();
        $countInfo['pay_total'] = $this->model->whereNotNull('pay_at')->count();
        $countInfo['verify_money'] = $this->model->whereNotNull('verify_at')->sum('money');
        $countInfo['pay_money'] = $this->model->whereNotNull('pay_at')->sum('money');
        $orderList['count'] = $countInfo;
        
        // 获取实际商户ID（子账户需要获取主商户ID）
        $actualMchId = $this->mch_id;
        if ($this->role === 'mch_child') {
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $actualMchId = $mchChild->mch_id;
            }
        }
        $orderList['wallet_address'] = Mch::where('id', $actualMchId)->value('wallet_address');
        return json(makeSuccessData($orderList));
    }

    /**
     * 发起提现
     */
    public function add()
    {
        // 检查子账户权限
        $this->checkMchChildPermission('withdraw_apply');
        
        $params = [
            'money' => $this->request->param('money', null),
            'code' => $this->request->param('code', ''),
            'password' => $this->request->param('password', ''),
            'address' => $this->request->param('address', ''),
            'sign' => $this->request->param('sign', ''),
            'exchange_rate' => $this->request->param('exchange_rate', ''),
        ];
        $rule = [
            'money|提现金额' => 'require',
            'password' => 'require',
            'code|谷歌验证码' => 'require|length:6',
            'address|钱包地址' => 'require',
        ];
        $message = [

        ];

        if ($this->role !== 'mch' && $this->role !== 'mch_child') {
            throw new RunErrorException('您不能发起提现');
        }

        $params = array_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);
//        谷歌验证码验证码
        $this->checkMchGoogleCode($params['code']);

        // 获取实际商户ID（子账户需要获取主商户ID）
        $actualMchId = $this->mch_id;
        if ($this->role === 'mch_child') {
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $actualMchId = $mchChild->mch_id;
            }
        }

        $exchangeRate = \app\model\Config::getValueByKey('exchange_rate');
        $result = bccomp($exchangeRate, $params['exchange_rate'], 4);
        if ($result !== 0) {
            throw new RunErrorException('汇率已更新,点击刷新后重试');
        }

        // $dbAddress = Mch::where('id', $actualMchId)->value('wallet_address');
        // if (empty($dbAddress)) {
        //     throw new RunErrorException('请联系绑定您的下发地址');
        // }
        // if($dbAddress != $params['address']){
        //     throw new RunErrorException('您提交的下发地址,需要联系客服重新核实');
        // }


//        支付密码验证
        $passwordRes = Mch::checkPayPassword($actualMchId, $params['password']);
        if (!$passwordRes) {
            throw new RunErrorException('支付密码错误');
        }

        $minWithdrawNumber = Mch::where('id', $actualMchId)->value('min_withdraw_number');
        if ($params['money'] < $minWithdrawNumber) {
            throw new RunErrorException('当前提现金额不满足最小提现金额的要求');
        }

//        $res = \app\model\Withdraw::where('status', \app\model\Withdraw::STATUS_1)->findOrEmpty();
//        if (!$res->isEmpty()) {
//            throw new RunErrorException('当前结算申请尚未审核,请稍后重试');
//        }

        $mchInfo = Mch::find($actualMchId);
//        账户金额比较
        $result = bccomp($mchInfo->money, $params['money'], 4);
        if ($result < 0) {
            throw new RunErrorException('账户金额不足');
        }

//        获取当前汇率
        $exchangeRate = \app\model\Config::getValueByKey('exchange_rate');

        $data = [];
        $data['exchange_rate'] = $exchangeRate;
        $data['money'] = $params['money'];
        $data['usdt'] = bcdiv($data['money'], $data['exchange_rate'], 4);
        $data['address'] = $params['address'];
        // 暂时不用手续费
        $data['charge'] = 0;
        $data['mch_id'] = $actualMchId;
        $data['created_at'] = date('Y-m-d H:i:s');
// 启动事务
        Db::startTrans();
        try {
            $workId = \app\model\Withdraw::insertGetId($data);
//        提现记录
//        本金账户减少
            Mch::MoneyAction($actualMchId, -$params['money'], MoneyLog::TYPE_102, "提现减少", $workId);
//        冻结账户增加
//            Mch::FreezeMoneyAction($actualMchId, $params['money'], \app\model\FreezeMoneyLog::TYPE_201, "提现冻结增加", $workId);

            MchActionLog::addLog($actualMchId, "发起提现" . json_encode($data));

            // 提交事务
            Db::commit();
            // 判断是否有银行卡
            return json(makeSuccessData([], '申请成功'));
        } catch (Exception $e) {
            Log::write($e->getMessage() . $e->getFile() . $e->getCode(), 'error');
            // 回滚事务
            Db::rollback();
            return json(makeErrorData([], $e->getMessage() . $e->getFile() . $e->getCode()));
//            return json(makeErrorData([], '申请错误,请稍后重试'));
        }
    }

    /**
     * 提现审核
     * @return Json
     */
    public function withdrawVerify()
    {
        $params = [
            'id' => $this->request->param('id', null),
            'status' => $this->request->param('status', null),
            'verify_text' => $this->request->param('verify_text', null),
            'password' => $this->request->param('password', ''),
        ];
        $rule = [
            'id' => 'require',
            'status|状态' => 'require|in:-1,2',
            'password' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);
        $logInfo = \app\model\Withdraw::where('id', $params['id'])->where('status', \app\model\Withdraw::STATUS_1)->findOrEmpty();
        if ($logInfo->isEmpty()) {
            throw new RunErrorException('未找到审核记录');
        }
        $passwordRes = Admin::checkPassword($this->admin_id, $params['password']);
        if (!$passwordRes) {
            throw new RunErrorException('密码错误');
        }
        // 启动事务
        Db::startTrans();
        try {

//        通过审核 扣除冻结就好了
            if ((int)$params['status'] === \app\model\Withdraw::STATUS_2) {
//        冻结账户减少
//                Mch::FreezeMoneyAction($logInfo->mch_id, -$logInfo->money, \app\model\FreezeMoneyLog::TYPE_301, "提现审核通过冻结减少");
                AdminActionLog::addLog($logInfo->mch_id, $this->admin_id, '提现审核通过');
            }
//        驳回审核
            if ((int)$params['status'] === \app\model\Withdraw::STATUS_FAILE) {
                if (empty($params['verify_text'])) {
                    throw new RunErrorException('审核驳回是必须有审核意见');
                }
                $logInfo->verify_text = $params['verify_text'];
//  冻结增加
//                Mch::FreezeMoneyAction($logInfo->mch_id, -$logInfo->money, \app\model\FreezeMoneyLog::TYPE_301, "提现驳回冻结减少");
//        本金账户增加
                Mch::MoneyAction($logInfo->mch_id, $logInfo->money, MoneyLog::TYPE_2, "提现驳回本金增加");
                AdminActionLog::addLog($logInfo->mch_id, $this->admin_id, '提现审核驳回');
            }
            $update = [];
            if (!empty($params['verify_text'])) {
                $update['verify_text'] = $params['verify_text'];
            }
            $update['verify_at'] = date('Y-m-d H:i:s');
            $update['status'] = $params['status'];
            $resVerify = \app\model\Withdraw::where('id', $params['id'])
                ->where('status', \app\model\Withdraw::STATUS_1)
                ->update($update);
            if ($resVerify) {
                // 提交事务
                Db::commit();
                return json(makeSuccessData([], '处理成功'));
            } else {
                throw new RunErrorException('处理错误');
            }
            // 判断是否有银行卡
        } catch (Exception $e) {
            // 回滚事务
            Db::rollback();
            return json(makeErrorData([], $e->getFile() . $e->getLine() . $e->getMessage()));
        }
    }

    public function withdrawPay()
    {
        $params = [
            'id' => $this->request->param('id', null),
            'password' => $this->request->param('password', ''),
            'pay_remark' => $this->request->param('pay_remark', ''),
            'pay_img' => $this->request->param('pay_img', ''),
            'edit' => $this->request->param('edit', null),
        ];
        $rule = [
            'id' => 'require',
            'password' => 'require',
            'pay_img' => 'require',
        ];
        $message = [
            'pay_img.require' => "请上传支付凭证"
        ];
        $params = array_filter($params);
//        基础数据验证
        $this->validate($params, $rule, $message);
        $passwordRes = Admin::checkPassword($this->admin_id, $params['password']);
        if (!$passwordRes) {
            throw new RunErrorException('密码错误');
        } else {
            unset($params['password']);
        }
        $logMessage = '提现审核打款';
        if (empty($params['edit'])) {
            $logInfo = \app\model\Withdraw::where('id', $params['id'])->where('status', \app\model\Withdraw::STATUS_2)->findOrEmpty();
            if ($logInfo->isEmpty()) {
                throw new RunErrorException('未找到打款记录');
            }
            $logInfo->status = \app\model\Withdraw::STATUS_3;

        } else {
            $logInfo = \app\model\Withdraw::where('id', $params['id'])->where('status', \app\model\Withdraw::STATUS_3)->findOrEmpty();
            if ($logInfo->isEmpty()) {
                throw new RunErrorException('未找到打款记录');
            }
            $logMessage = "修改打款记录";
        }


        if (!empty($params['pay_remark'])) {
            $logInfo->pay_remark = $params['pay_remark'];
        }
        if (!empty($params['pay_img'])) {
            $logInfo->pay_img = $params['pay_img'];
        }
        $logInfo->pay_at = date('Y-m-d H:i:s');
        // 启动事务
        Db::startTrans();
        try {
            $resVerify = $logInfo->save();
            AdminActionLog::addLog($logInfo->mch_id, $this->admin_id, $logMessage, json_encode($params, JSON_UNESCAPED_UNICODE));
            if ($resVerify) {
                // 提交事务
                Db::commit();
                return json(makeSuccessData([], '处理成功'));
            } else {
                throw new RunErrorException('处理错误');
            }
        } catch (Exception $e) {
            // 回滚事务
            Db::rollback();
            return json(makeErrorData([], $e->getFile() . $e->getLine() . $e->getMessage()));
        }

    }

    public function mchSubAddress()
    {
        $params = [
            'code' => $this->request->param('code', ''),
            'password' => $this->request->param('password', ''),
            'address' => $this->request->param('address', ''),
            'sign' => $this->request->param('sign', ''),
            'exchange_rate' => $this->request->param('exchange_rate', ''),
        ];
        $rule = [
            'password' => 'require',
            'code|谷歌验证码' => 'require|length:6',
            'address|钱包地址' => 'require',
        ];
        $message = [

        ];
        if ($this->role !== 'mch' && $this->role !== 'mch_child') {
            throw new RunErrorException('您不能执行绑定地址');
        }
        $params = array_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);
//        谷歌验证码验证码
        $this->checkMchGoogleCode($params['code']);

        // 获取实际商户ID（子账户需要获取主商户ID）
        $actualMchId = $this->mch_id;
        if ($this->role === 'mch_child') {
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $actualMchId = $mchChild->mch_id;
            }
        }

//        支付密码验证
        $passwordRes = Mch::checkPayPassword($actualMchId, $params['password']);
        if (!$passwordRes) {
            throw new RunErrorException('支付密码错误');
        }
        Db::startTrans();
        try {

            $update = [];
            $update['wallet_address'] = $params['address'];
            $update['updated_at'] = date('Y-m-d H:i:s');
            Mch::where('id', $actualMchId)->update($update);
            MchActionLog::addLog($actualMchId, "修改下发地址为" . $update['wallet_address']);
            // 提交事务
            Db::commit();
            // 判断是否有银行卡
            return json(makeSuccessData([], '修改成功'));
        } catch (Exception $e) {
            Log::write($e->getMessage() . $e->getFile() . $e->getCode(), 'error');
            // 回滚事务
            Db::rollback();
            return json(makeErrorData([], $e->getMessage() . $e->getFile() . $e->getCode()));
//            return json(makeErrorData([], '申请错误,请稍后重试'));
        }
    }


//    提现打款

    protected function initialize()
    {
        parent::initialize(); // TODO: Change the autogenerated stub

        $this->model = new \app\model\Withdraw();
    } 
}