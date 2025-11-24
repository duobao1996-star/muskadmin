<?php

namespace app\admin\controller;

use app\admin\logic\GoogleCode;
use app\common\service\JwtAuth;
use app\exception\RunErrorException;
use app\factory\SnowflakeFactory;
use app\model\Config;
use app\model\Mch;
use app\model\MchActionLog;
use app\model\TgGroup;
use app\model\TransferLog;
use app\tgbot\logic\Action;
use Exception;
use think\facade\Db;
use think\facade\Log;

class Transfer extends AdminBase
{

    public function getMoneyIndex()
    {
        $params = [
            // 页码
            'page'        => $this->request->param('page', 1),
            'page_size'   => $this->request->param('limit', 10),
            'transfer_no' => $this->request->param('out_trade_no', null),
            'from_id'     => $this->request->param('from_id', null),
            'to_id'       => $this->request->param('to_id', null),
            'created_at'  => $this->request->param('created_at', null),
            'confirm_at'  => $this->request->param('pay_at', null),

        ];

        $params = array_filter($params);


        $eqKeyList = [
            'transfer_no',
            'to_id',
            'from_id',
        ];
        foreach ($eqKeyList as $key => $value) {
            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }


        if (!empty($params['created_at'])) {
            $this->model = $this->model->whereBetweenTime('created_at', $params['created_at'][0], $params['created_at'][1]);
        }
        if (!empty($params['confirm_at'])) {
            $this->model = $this->model->whereBetweenTime('confirm_at', $params['confirm_at'][0], $params['confirm_at'][1]);
        }
        $field = '*';
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;

        if ($this->role === 'mch') {
            $mchId = JwtAuth::getId();
            $this->model = $this->model->where(['to_id' => $mchId]);
        }
        if ($this->role === 'mch_child') {
            // 子账户只能看所属主商户的收款转账记录
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $this->model = $this->model->where(['to_id' => $mchChild->mch_id]);
            } else {
                // 如果没有找到子账户或主商户ID，返回空结果
                $this->model = $this->model->where(['to_id' => -1]);
            }
        }
//        接受的都是要完成的
        $orderList = $this->model->field($field)
            ->order('id desc')
            ->where('status', TransferLog::FINISH)
//            ->whereIn('id', $idList)
            ->paginate([
                'page'      => $page,
                'list_rows' => $limit
            ])
            ->toArray();
        return json(makeSuccessData($orderList));
    }

    public function index()
    {
        $params = [
            // 页码
            'page'        => $this->request->param('page', 1),
            'page_size'   => $this->request->param('limit', 10),
            'transfer_no' => $this->request->param('out_trade_no', null),
            'from_id'     => $this->request->param('from_id', null),
            'to_id'       => $this->request->param('to_id', null),
            'created_at'  => $this->request->param('created_at', null),
            'confirm_at'  => $this->request->param('pay_at', null),
            'status'      => $this->request->param('status', null),
        ];

        $params = array_filter($params);


        $eqKeyList = [
            'transfer_no',
            'status',
            'to_id',
            'from_id',
        ];
        foreach ($eqKeyList as $key => $value) {
            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }


        if (!empty($params['created_at'])) {
            $this->model = $this->model->whereBetweenTime('created_at', $params['created_at'][0], $params['created_at'][1]);
        }
        if (!empty($params['confirm_at'])) {
            $this->model = $this->model->whereBetweenTime('confirm_at', $params['confirm_at'][0], $params['confirm_at'][1]);
        }
        $field = '*';
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;

        if ($this->role === 'mch') {
            $mchId = JwtAuth::getId();
            $this->model = $this->model->where(['from_id' => $mchId]);
        }
        if ($this->role === 'mch_child') {
            // 子账户只能看所属主商户的发起转账记录
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $this->model = $this->model->where(['from_id' => $mchChild->mch_id]);
            } else {
                // 如果没有找到子账户或主商户ID，返回空结果
                $this->model = $this->model->where(['from_id' => -1]);
            }
        }

        $orderList = $this->model->field($field)
            ->order('id desc')
//            ->whereIn('id', $idList)
            ->paginate([
                'page'      => $page,
                'list_rows' => $limit
            ])
            ->toArray();
        return json(makeSuccessData($orderList));
    }

    public function add()
    {
        // 获取参数
        $params = [

            'to_id'       => $this->request->param('to_id', ''),
            'money'       => $this->request->param('money', ''),
            'remark'      => $this->request->param('remark', ''),
            'google_code' => $this->request->param('google_code', ''),
        ];
        $rule = [
            'to_id'                  => "require",
            'money'                  => "require|number",
            'remark|转账备注'        => "require",
            'google_code|谷歌验证码' => 'require',
        ];
        $message = [

        ];
        $params = sign_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);
        if ($this->role != 'mch' && $this->role != 'mch_child') {
            return json(makeErrorData([], '您的角色无法发起'));
        }

        // 获取实际商户ID（子账户需要获取主商户ID）
        $actualMchId = (int)$this->mch_id;
        if ($this->role === 'mch_child') {
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $actualMchId = (int)$mchChild->mch_id;
            } else {
                return json(makeErrorData([], '子账户信息异常'));
            }
        }

        if (empty($params['google_code'])) {
            return json(makeErrorData([], '请输入有效的谷歌验证码'));
        }
        $google = new GoogleCode();
        if (!$google->checkMchGoogleCode($actualMchId, $params['google_code'], 'mch')) {
            return json(makeErrorData([], '谷歌验证码错误'));
        }

        if (!empty($params['google_code'])) {
            unset($params['google_code']);
        }
//        验证 转账人是否在预定义的人员中
        $preIds = \app\model\MchTransferMember::getOkIds($actualMchId);
        if (!in_array($params['to_id'], $preIds)) {
            return json(makeErrorData([], '被转账人未定义'));
        }

//        被转账id 人员状态 判断
        $mchRes = Mch::findOrEmpty($params['to_id']);
        if ($mchRes->isEmpty()) {
            return json(makeErrorData([], '被转账人不存在'));
        }
        if ($mchRes->status !== Mch::STATUS_1) {
            return json(makeErrorData([], '被转账人状态异常'));
        }


        //   金额判断
        $mchMoney = Mch::getMchMoney($actualMchId);
        $transferSafeMoney = Config::getValueByKey('transfer_safe_money');

        if (($mchMoney - $params['money']) < $transferSafeMoney) {
            return json(makeErrorData([], '请确保转账后余额大于' . $transferSafeMoney));
        }
        // 启动事务
        Db::startTrans();
        try {
            //创建转账单
            $transferData = [];
            $transferData['before_money'] = $mchMoney;
            $transferData['action_money'] = $params['money'];
            $transferData['created_at'] = date('Y-m-d H:i:s');
            $transferData['from_id'] = $actualMchId;
            $transferData['to_id'] = $params['to_id'];
            $transferData['remark'] = $params['remark'];
            $transferData['transfer_no'] = SnowflakeFactory::getId(SnowflakeFactory::TYPE_TRANSFER, $actualMchId);
            $id = TransferLog::insertGetId($transferData);

            $logExtend = [];
            $logExtend['order_num'] = $transferData['transfer_no'];
            $logExtend['out_trade_no'] = $transferData['transfer_no'];
//            发起转账金额减小
            Mch::MoneyAction($actualMchId, -$params['money'], \app\model\MoneyLog::TYPE_107, "发起转账", $id, $logExtend);
            TransferLog::where('id', $id)->update(['after_money' => Mch::getMchMoney($actualMchId)]);
            $transferData['id'] = $id;

            MchActionLog::addLog($actualMchId, "发起转账", json_encode([
                $params,
                $transferData
            ]));
            // 提交事务
            Db::commit();
            self::sendMessageV2($transferData);

            return json(makeSuccessData($transferData, '操作成功'));


        } catch (Exception $e) {
            // 回滚事务
            Db::rollback();
            throw new RunErrorException($e->getMessage());
        }
    }

    private static function sendMessageV2($orderData)
    {
        $keyboard = [
            'inline_keyboard' => [
                [
                    [
                        'text'          => '通过(pass)',
                        'callback_data' => TransferLog::ACTION_TYPE_AGREE . "_" . $orderData['id'] . "_" . $orderData['from_id'],
                    ],
                    [
                        'text'          => '驳回(reject)',
                        'callback_data' => TransferLog::ACTION_TYPE_REJECT . "_" . $orderData['id'] . "_" . $orderData['from_id'],
                    ]
                ]
            ]
        ];
        $encodedKeyboard = json_encode($keyboard);
        $sendMessage = <<<DOC
转账确认通知(Payment Interception Notification)
-----------------------------------
平台单号(Sys Order): {$orderData['transfer_no']}
对方ID(Account Number):{$orderData['to_id']}
转账金额(Transfer amount):{$orderData['action_money']}
DOC;
        $chatIds = TgGroup::where('mch_id', $orderData['from_id'])->column('chat_id');
        foreach ($chatIds as $chatId) {
            $replyToMessageId = null;
            try {
                Action::sendMessage($sendMessage, $chatId, $replyToMessageId, $encodedKeyboard);
            } catch (Exception $e) {
                Log::write($e->getMessage() . $e->getFile() . $e->getCode(), 'error');
            }

        }
    }

    public function cancel()
    {        // 获取参数
        $params = [
            'id'          => $this->request->param('id', null),
            'google_code' => $this->request->param('google_code', ''),
        ];
        $rule = [
            'id'          => 'require',
            'google_code' => 'require',
        ];
        $message = [

        ];
        $params = sign_filter($params);
        $this->validate($params, $rule, $message);
        if ($this->role != 'mch' && $this->role != 'mch_child') {
            return json(makeErrorData([], '您的角色错误'));
        }
        
        // 获取实际商户ID（子账户需要获取主商户ID）
        $actualMchId = (int)$this->mch_id;
        if ($this->role === 'mch_child') {
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $actualMchId = (int)$mchChild->mch_id;
            } else {
                return json(makeErrorData([], '子账户信息异常'));
            }
        }
        
        $transferLog = TransferLog::where('id', $params['id'])->findOrEmpty();
        if ($transferLog->isEmpty()) {
            return json(makeErrorData([], '未找到操作订单,请联系客服'));
        }
        
        // 检查权限：只能取消自己发起的转账
        if ($transferLog->from_id != $actualMchId) {
            return json(makeErrorData([], '无权限操作此转账订单'));
        }

        //TODO
//        if (empty($params['google_code'])) {
//            return json(makeErrorData([], '请输入有效的谷歌验证码'));
//        }
//        $google = new GoogleCode();
//        if (!$google->checkMchGoogleCode($actualMchId, $params['google_code'], 'mch')) {
//            return json(makeErrorData([], '谷歌验证码错误'));
//        }

        if (!empty($params['google_code'])) {
            unset($params['google_code']);
        }
        MchActionLog::addLog($actualMchId, '取消转账', json_encode($transferLog->toArray()));
        $updateRes = TransferLog::cancelWithMoney($transferLog->id);
        if ($updateRes) {
            return json(makeSuccessData([], '操作成功'));
//            return "转账单号: " . $orderData['out_trade_no'] . ":执行取消";
        } else {
            return json(makeErrorData([], '操作失败'));
//            return "转账单号: " . $orderData['out_trade_no'] . ":执行操作失败,请联系客服";
        }
    }

    public function outMoney()
    {
        // 获取参数
        $params = [
            'id'          => $this->request->param('id', null),
            'google_code' => $this->request->param('google_code', ''),
        ];
        $rule = [
            'id'          => 'require',
            'google_code' => 'require',
        ];
        $message = [

        ];
        $params = sign_filter($params);
        $this->validate($params, $rule, $message);
        if ($this->role != 'mch' && $this->role != 'mch_child') {
            return json(makeErrorData([], '您的角色错误'));
        }

        // 获取实际商户ID（子账户需要获取主商户ID）
        $actualMchId = (int)$this->mch_id;
        if ($this->role === 'mch_child') {
            $mchChild = \app\model\MchChild::find($this->mch_id);
            if ($mchChild && !empty($mchChild->mch_id)) {
                $actualMchId = (int)$mchChild->mch_id;
            } else {
                return json(makeErrorData([], '子账户信息异常'));
            }
        }

        if (empty($params['google_code'])) {
            return json(makeErrorData([], '请输入有效的谷歌验证码'));
        }
        $google = new GoogleCode();
        if (!$google->checkMchGoogleCode($actualMchId, $params['google_code'], 'mch')) {
            return json(makeErrorData([], '谷歌验证码错误'));
        }

        if (!empty($params['google_code'])) {
            unset($params['google_code']);
        }

        $transferLog = TransferLog::where('id', $params['id'])->findOrEmpty();
        if ($transferLog->isEmpty()) {
            return json(makeErrorData([], '未找到操作订单,有疑问请联系客服'));

        }
        if ($transferLog->status !== TransferLog::CONFIRMED) {
            return json(makeErrorData([], '当前状态不能出款,有疑问请联系客服'));
        }
        
        // 检查权限：只能审核自己发起的转账
        if ($transferLog->from_id != $actualMchId) {
            return json(makeErrorData([], '无权限操作此转账订单'));
        }
        
        //        被转账id 人员状态 判断
        $mchRes = Mch::findOrEmpty($transferLog->to_id);
        if ($mchRes->isEmpty()) {
            return json(makeErrorData([], '被转账人不存在'));
        }
        if ($mchRes->status !== Mch::STATUS_1) {
            return json(makeErrorData([], '被转账人状态异常'));
        }

        // 启动事务
        Db::startTrans();
        try {
            $changeData = [];
            $changeData['pay_at'] = date('Y-m-d H:i:s');
            $changeData['status'] = TransferLog::FINISH;
            $updateRes = TransferLog::where('id', $transferLog->id)
                ->where('status', TransferLog::CONFIRMED)
                ->update($changeData);
            MchActionLog::addLog($actualMchId, '审核转账出款', json_encode($transferLog->toArray()));
            if ($updateRes > 0) {
                //            发起转账金额减小
                Mch::MoneyAction((int)$transferLog->to_id, (float)$transferLog->action_money, \app\model\MoneyLog::TYPE_8, "平台用户转账", (int)$transferLog->id);
                // 提交事务
                Db::commit();
                return json(makeSuccessData([], '操作成功'));
            } else {
                // 回滚事务
                Db::rollback();
                return json(makeErrorData([], '操作失败'));
            }

        } catch (Exception $e) {
            // 回滚事务
            Db::rollback();
            return json(makeErrorData([], $e->getMessage()));
        }


    }

    //    确认打款

    protected function initialize()
    {
        parent::initialize(); // TODO: Change the autogenerated stub

        $this->model = new TransferLog();
    }

}
