<?php

namespace app\model;

use app\exception\RunErrorException;
use app\factory\RedisFactory;
use app\job\PayNotice;
use app\supplier\factory\SupplierFactory;
use app\supplier\logic\TgWarning;
use Exception;
use GuzzleHttp\Client;
use think\facade\Db;
use think\facade\Log;
use think\facade\Queue;
use think\Model;
use Throwable;

class PayOrder extends Model
{

    //支付状态,-1-失败,0-待处理,1-支付中,2-处理成功,3-业务完成

    const STATUS_FAIL   = -1;
    const STATUS_PENDING = 0;  // 待处理
    const STATUS_PAYING = 1;
    const STATUS_PAYED  = 2;
    const STATUS_FINISH = 3;


//上游通知状态
    const SUPPLIER_NOTICE_STATUS_FAIL   = -1;
    const SUPPLIER_NOTICE_STATUS_PAYING = 1;
    const SUPPLIER_NOTICE_STATUS_PAYED  = 2;
    const SUPPLIER_NOTICE_STATUS_FINISH = 3;


    const ACTION_TYPE_AGREE  = 'agree';
    const ACTION_TYPE_REJECT = 'reject';

    //    迁移标记
    const MIGRATED_NO = 0;   // 未迁移
    const MIGRATED_YES = 1;  // 已迁移

    public static function getStatusName($status, $language = null)
    {
        switch ($status) {

            case self::STATUS_FAIL:
                $name = "支付失败";
                if ($language === 'en') {
                    $name = "Failed";
                }
                break;
            case self::STATUS_PENDING:
                $name = "待处理";
                if ($language === 'en') {
                    $name = "Pending";
                }
                break;
            case self::STATUS_PAYING:
                $name = "支付中";
                if ($language === 'en') {
                    $name = "In the payment";
                }
                break;
            case self::STATUS_PAYED:
                $name = "支付成功";
                if ($language === 'en') {
                    $name = "Success";
                }
                break;
            case self::STATUS_FINISH:
                $name = "业务完成";
                if ($language === 'en') {
                    $name = "Completion";
                }
                break;
        }


        return $name;
    }

    public static function doNotice($id)
    {

        $info = self::where('id', $id)->findOrEmpty();
        if ($info->isEmpty()) {
            throw new RunErrorException('未找到订单#pn001');
//            return json(makeErrorData([], '未找到订单'));
        }

        if ((int)$info->status === PayOrder::STATUS_PAYING) {
            throw new RunErrorException('当前订单状态无法执行手动通知#on002');
//            return json(makeErrorData([], '当前订单状态无法执行手动通知'));
        }

//        if ((int)$info->notice_res === OrderpayNotice::SUCCESS) {
//            throw new RunErrorException('商户已成功应答#pn003');
////            return json(makeErrorData([], '商户已成功应答'));
//        }

        $noticeData = [];
        $noticeData['order_num'] = $info->order_num;
        $noticeData['out_trade_no'] = $info->out_trade_no;


//        $noticeData['order_fee'] = (int)($info->order_fee * 100);
//        $noticeData['total_fee'] = (int)($info->total_fee * 100);

        $noticeData['order_fee'] = (int) bcmul($info->order_fee, '100',  $scale = 0);
        $noticeData['total_fee'] = (int) bcmul($info->total_fee, '100',  $scale = 0);


        $noticeData['currency'] = $info->currency;
        $noticeData['attach'] = $info->attach;
        $noticeData['status'] = $info->status;
        $noticeData['mch_id'] = $info->mch_id;
        $noticeData['created_at'] = $info->created_at;
        $noticeData['pay_at'] = $info->pay_at;
        $noticeData['mch_cost'] = $info->mch_cost;
        $noticeData['mch_rate'] = $info->mch_rate;
        $sign = Order::makeSign($noticeData);
        $noticeData['sign'] = $sign;

        $client = new Client();

        // 通知过程入库
        $noticeResData = [];
        $noticeResData['order_id'] = $info->id;
        $noticeResData['notice_res'] = OrderpayNotice::ERROR;
        $noticeResData['resq'] = json_encode($noticeData);
        $noticeResData['url'] = $info->notify_url;

        try {
            Log::info('代付下游通知开始: URL=' . $info->notify_url . ', 数据=' . json_encode($noticeData, JSON_UNESCAPED_UNICODE));
            
            $res = $client->request('POST', $info->notify_url, [
                'form_params'     => $noticeData,
                'headers'         => [
                    'content-type' => 'application/x-www-form-urlencoded',
                ],
                'verify' => false,
                'connect_timeout' => 10,
                'timeout'         => 30
            ]);
            $resString = $res->getBody()->getContents();
            $noticeResData['resp'] = $resString;
            
            Log::info('代付下游通知响应: ' . $resString);
            if (substr($resString, 0, 2) == 'OK') {
                $noticeResData['notice_res'] = OrderpayNotice::SUCCESS;
                $noticeId = OrderpayNotice::addLog($noticeResData);

                // $info->notify_id = $noticeId;  // 字段不存在，已注释
                $info->notice_type = OrderpayNotice::NOTICE_TYPE_2;
                $info->notice_res = OrderpayNotice::SUCCESS;
                
                // 添加详细日志
                Log::info('代付下游通知成功，准备更新订单状态: orderId=' . $info->id . ', 当前status=' . $info->status . ', noticeData[status]=' . $noticeData['status']);
                
//             代付成功的转业务完成
                if ((int)$noticeData['status'] === PayOrder::STATUS_PAYED) {
                    //                通知成功标记业务完成
                    Log::info('代付订单状态条件满足，更新为STATUS_FINISH: orderId=' . $info->id);
                    $info->status = PayOrder::STATUS_FINISH;
                } else {
                    Log::warning('代付订单状态条件不满足: noticeData[status]=' . $noticeData['status'] . ', STATUS_PAYED=' . PayOrder::STATUS_PAYED);
                }
//                代付失败的等手动通知在处理
//                代付完成的重新通知的不做任何处理


                $info->notice_at = date('Y-m-d H:i:s');
                $info->notice_times = Db::raw('notice_times + 1');
                
                Log::info('代付订单准备保存: orderId=' . $info->id . ', status=' . $info->status . ', notice_res=' . $info->notice_res);
                $saveResult = $info->save();
                Log::info('代付订单保存结果: orderId=' . $info->id . ', result=' . ($saveResult ? 'success' : 'failed'));
                
                return true;

            } else {
                $noticeId = OrderpayNotice::addLog($noticeResData);
            }

        } catch (Exception $e) {
            $noticeResData['resp'] = $e->getMessage();
            $noticeId = OrderpayNotice::addLog($noticeResData);
            
            Log::error('代付下游通知异常: URL=' . $info->notify_url . ', 错误=' . $e->getMessage());
        }
        $info->notice_id = $noticeId;
        $info->notice_type = OrderpayNotice::NOTICE_TYPE_2;
        $info->notice_res = OrderpayNotice::ERROR;
        $info->notice_at = date('Y-m-d H:i:s');
        $info->notice_times = Db::raw('notice_times + 1');
//        $info->notice_hand_times = Db::raw('notice_hand_times + 1');
        $info->save();
        return false;


    }

    /**
     *
     * 代付 付款成功
     */
    public static function noticePaySuccess($orderNum)
    {
        try {
            Log::info('PayOrder::noticePaySuccess开始处理: orderNum=' . $orderNum);
            self::dealNoticePaySuccess($orderNum);
            Log::info('PayOrder::noticePaySuccess处理成功: orderNum=' . $orderNum);
            return true; // 成功处理
        } catch (\Throwable $e) {
            $remark = $e->getMessage() . PHP_EOL . $e->getFile() . PHP_EOL . $e->getLine();
            Log::error('PayOrder::noticePaySuccess处理失败: orderNum=' . $orderNum . ', 错误: ' . $remark);
            Noticeerror::addLog($orderNum, Noticeerror::TYPE_DAIFU, "代付成功:".$remark);
            return false; // 处理失败
        }
    }

    /**
     * 标记代付成功
     * @param $id
     * @param $remark
     */
    public static function paySuccess($orderId, $userRemark, $adminRemark = '')
    {
        $info = self::where('id', $orderId)->findOrEmpty();
        if (empty($info)) {
            return json(makeErrorData([], '代收支付成功流程,未找到订单#ps001'));
        }
        $data = [];
        $data['status'] = self::STATUS_PAYED;
        $data['supplier_notice_status'] = self::SUPPLIER_NOTICE_STATUS_PAYED;
        $data['pay_at'] = date('Y-m-d H:i:s');
        if ($userRemark) {
            $data['use_remark'] = $userRemark;
        }
        if ($adminRemark) {
            $data['admin_remark'] = $adminRemark;
            $userRemark = $userRemark . "+" . $adminRemark;
        }
        $updataRes = self::where('id', $orderId)->where('status', self::STATUS_PAYING)->update($data);
        if ($updataRes) {
            return true;
        } else {
            throw new RunErrorException('请稍后重试');
        }
    }

//    队列判断停止通知

    public static function stopNotice($id)
    {

        $info = self::where('id', $id)->findOrEmpty();
//        if (time() > strtotime($info->created_at) + 3 * 3600) {
//            return true;
//        }

        if ((int)$info->notice_res === OrderpayNotice::SUCCESS) {
            return true;
//            throw new RunErrorException('商户已成功应答#pn003');
//            return json(makeErrorData([], '商户已成功应答'));
        }
        return false;
    }

    /*
     * 订单改为失败
     */
    public static function toToFail($orderNum)
    {
        try {
            self::dealToToFail($orderNum);
        } catch (\Throwable $e) {
            $remark = $e->getMessage() . PHP_EOL . $e->getFile() . PHP_EOL . $e->getLine();
            Noticeerror::addLog($orderNum, Noticeerror::TYPE_DAIFU, "代付失败:".$remark);
        }
    }

    public static function ToFailWithMoney($id)
    {

        $info = self::where('id', $id)->findOrEmpty();

        if ($info->isEmpty()) {
            throw new RunErrorException('未找到代付订单#pf001');
        }
        
        // 记录当前状态
        $currentStatus = $info->status;
        Log::write("ToFailWithMoney开始 - 订单ID: {$id}, 当前状态: {$currentStatus}", 'info');

        $res = self::where('id', $id)->whereIn('status', [
            self::STATUS_PAYING,
            self::STATUS_PAYED,
            self::STATUS_FINISH
        ])->update([
            'status'                 => self::STATUS_FAIL,
            'supplier_notice_status' => null,
            'updated_at'             => date("Y-m-d H:i:s")
        ]);
        
        Log::write("ToFailWithMoney更新结果 - 订单ID: {$id}, 更新行数: {$res}, 更新前状态: {$currentStatus}", 'info');
        
//        $info->status = PayOrder::STATUS_FAIL;
//        $info->supplier_notice_status = null;
//        $info->updated_at = date("Y-m-d H:i:s");
//        $res = $info->save();
        if (!$res) {
            throw new RunErrorException('当前状态无法退回#pf002');
        }

        // 检查是否存在退回记录，并检查是否真正退款给商户（金额 > 0）
        $tuikuiRecord = MoneyLog::where('out_trade_no', $info->out_trade_no)
            ->where('type', MoneyLog::TYPE_4)
            ->where('action_money', '>', 0)
            ->find();
        
        if (empty($tuikuiRecord)) {
            // 尝试从历史表查找
            $tuikuiRecord = MoneyLogHistory::where('out_trade_no', $info->out_trade_no)
                ->where('type', MoneyLog::TYPE_4)
                ->where('action_money', '>', 0)
                ->find();
        }

        // 如果存在退回记录且已真正退款给商户
        if (!empty($tuikuiRecord)) {
            // 如果订单状态是支付中，允许继续执行以便发送下游通知（不抛出异常，跳过退款逻辑）
            if ((int)$currentStatus === self::STATUS_PAYING) {
                Log::write("订单ID: {$id} 存在退回记录且已退款给商户，状态为支付中，已更新为失败状态，跳过退款逻辑", 'info');
                return; // 直接返回，不抛出异常，订单状态已更新为失败，可以继续发送下游通知
            } else {
                // 其他状态（已支付、已完成）存在退回记录时，抛出异常
                throw new RunErrorException('存在退回记录请核实后重试#pf002');
            }
        }

        // 如果订单状态是支付中，且没有退款给商户，需要执行退款逻辑
        // （上面的检查已经确定没有退回记录或退回记录金额 <= 0）
        
        //      找扣款记录
        $koukuanInfo = MoneyLog::where('out_trade_no', $info->out_trade_no)
            ->where('type', MoneyLog::TYPE_103)
            ->findOrEmpty();
        if ($koukuanInfo->isEmpty()) {
            $koukuanInfo = MoneyLogHistory::where('out_trade_no', $info->out_trade_no)
                ->where('type', MoneyLog::TYPE_103)
                ->findOrEmpty();
        }

        if (!$koukuanInfo->isEmpty()) {
            $logExtend = [];
            $logExtend['order_num'] = $info->order_num;
            $logExtend['out_trade_no'] = $info->out_trade_no;
//            给用户账户加回金额
            Mch::MoneyAction($info->mch_id, $info->total_fee, MoneyLog::TYPE_4, "代付订单退回", $info->id, $logExtend);

//            如果有代理 扣回代理的钱
            //            代理入账
            if ($info->daili_id > 0 && bccomp($info->daili_income, '0', 4) > 0) {
                //        代理入账
                Mch::MoneyAction($info->daili_id, -$info->daili_income, MoneyLog::TYPE_105, "代付失败，代理分成退回", $info->id, $logExtend);
            }
        } else {
            // 未找到扣款记录：仅将订单置为失败并跳过资金回退
        }


    }

    public static function checkOrderAmount($mchOrderNo, float $amount)
    {
        Log::info('PayOrder::checkOrderAmount开始处理: mchOrderNo=' . $mchOrderNo . ', amount=' . $amount);

        // 先尝试通过order_num查找，如果找不到再通过out_trade_no查找
        $orderInfo = self::where('order_num', $mchOrderNo)->field('id,order_fee,total_fee')->findOrEmpty();
        Log::info('PayOrder通过order_num查找结果: isEmpty=' . ($orderInfo->isEmpty() ? 'true' : 'false'));
        
        if ($orderInfo->isEmpty()) {
            $orderInfo = self::where('out_trade_no', $mchOrderNo)->field('id,order_fee,total_fee')->findOrEmpty();
            Log::info('PayOrder通过out_trade_no查找结果: isEmpty=' . ($orderInfo->isEmpty() ? 'true' : 'false'));
        }
        
        if ($orderInfo->isEmpty()) {
            Log::error('PayOrder未找到通知订单: mchOrderNo=' . $mchOrderNo);
            throw new RunErrorException('未找到通知订单#kgno003');
        }
        
        Log::info('PayOrder找到订单信息: id=' . $orderInfo->id . ', order_fee=' . $orderInfo->order_fee . ', total_fee=' . $orderInfo->total_fee);

        // 代付订单：优先使用order_fee（订单金额）进行比较，如果order_fee为空则使用total_fee
        $orderAmount = 0;
        if (!empty($orderInfo->order_fee)) {
            $orderAmount = yuanzhuanfen($orderInfo->order_fee); // 使用统一的元转分函数
            Log::info('PayOrder使用order_fee计算金额: order_fee=' . $orderInfo->order_fee . ', 转换后=' . $orderAmount);
        } elseif (!empty($orderInfo->total_fee)) {
            $orderAmount = yuanzhuanfen($orderInfo->total_fee); // 使用统一的元转分函数
            Log::info('PayOrder使用total_fee计算金额: total_fee=' . $orderInfo->total_fee . ', 转换后=' . $orderAmount);
        }
        
        Log::info('PayOrder金额验证: 数据库金额(分)=' . $orderAmount . ', 回调金额(分)=' . (int)$amount . ', 匹配=' . ($orderAmount === (int)$amount ? '是' : '否'));
        
        if ($orderAmount !== (int)$amount) {
            Log::error('PayOrder金额验证失败: 数据库=' . $orderAmount . ', 回调=' . (int)$amount);
            throw new RunErrorException('金额错误#kgno001');
        }
        
        Log::info('PayOrder金额验证通过');
        return true;
    }

    /**
     * 代付订单失败处理
     */
    public static function ToFail()
    {
    }

//    记录上游响应时间
    public static function updateResp($id, string $resString)
    {

        self::where('id', '=', $id)->update([
            'supplier_resp'    => $resString,
            'supplier_resp_at' => date("Y-m-d H:i:s"),
        ]);
    }

//    记录上游请求时间
    public static function updateResq($id, array $array)
    {
        $array['supplier_resq_at'] = date("Y-m-d H:i:s");
        self::where('id', '=', $id)->update($array);
    }

    /*
     * 更新凭证
     */
    public static function UpDataEvidence($id, $evidence)
    {
        $array = [];
        $array['updated_at'] = date("Y-m-d H:i:s");
        $array['evidence'] = $evidence;
        self::where('id', '=', $id)->update($array);
    }

    public static function markSupplierRespError($id, string $resString)
    {
        $before = self::where('id', '=', $id)->value('supplier_resp');
        //        1正常2错误
        self::where('id', '=', $id)->update([
            'supplier_resp'       => $before . PHP_EOL . $resString,
            'supplier_resp_error' => 2,
            'supplier_resp_at'    => date("Y-m-d H:i:s"),
        ]);
        try {
            TgWarning::sendWarning($id, TgWarning::TYPE_DAIFU);
        } catch (Exception $e) {
            Log::write($e->getMessage() . $e->getFile() . $e->getLine(), 'error');
        }

//      代付 只记录 不抛出错误  统一报出错误
//        throw new SupplierErrorException($id . ":" . $resString);
    }

    /**
     * @param $id
     *
     * 获取支付凭证
     */
    public static function getEvidenceUrlById($id)
    {
        $baseUrl = 'https://www.musk.org/#/evidence?out_trade_no=';
        $orderData = self::where('id', $id)->field('id,out_trade_no,pay_way_id,evidence,supplier_number,created_at')->findOrEmpty();
        $evidence = $orderData->evidence;
        if (empty($evidence)) {
            $payWayInfo = PayWay::where('id', $orderData['pay_way_id'])->findOrEmpty();
            $orderPayImpl = SupplierFactory::getImpl(SupplierFactory::DAIFU, $payWayInfo['controller']);
            if (!empty($orderPayImpl)) {
                try {
                    $orderPayImpl->query($orderData, $payWayInfo);
                    $orderData = self::where('id', $id)->field('id,out_trade_no,pay_way_id,evidence,supplier_number,created_at')->findOrEmpty();
                    $evidence = $orderData->evidence;
                } catch (Throwable  $e) {
                    Log::write($e->getMessage() . $e->getFile() . $e->getLine(), 'error');
                }

            }
        }
        if (!empty($evidence)) {
            return $baseUrl . $orderData->out_trade_no;
        } else {
            return '';
        }
    }

    /**
     *
     * 订单是否已经支付
     * @param $out_trade_no
     * @return boolean
     */
    public static function queryPayed($out_trade_no)
    {
        $status = self::where('out_trade_no', $out_trade_no)->value('status');
        if (in_array($status, [
            self::STATUS_FAIL,
            self::STATUS_PAYED,
            self::STATUS_FINISH
        ])) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * 更新失败原因
     * @param $id
     * @param $result_msg
     * @return void
     */
    public static function UpDataResMsg($id, $result_msg)
    {
        $array = [];
        $array['updated_at'] = date("Y-m-d H:i:s");
        $array['res_msg'] = $result_msg;
        self::where('id', '=', $id)->update($array);
    }

    public static function getErrorMsgById($id)
    {
        $orderData = self::where('id', $id)->field('id,status,pay_way_id,res_msg,supplier_number,out_trade_no')->findOrEmpty();
        $resMsg = $orderData->res_msg;
        if (empty($resMsg)) {
            $payWayInfo = PayWay::where('id', $orderData['pay_way_id'])->findOrEmpty();
            $orderPayImpl = SupplierFactory::getImpl(SupplierFactory::DAIFU, $payWayInfo['controller']);
            if (!empty($orderPayImpl)) {
                try {
                    $orderPayImpl->query($orderData, $payWayInfo);
                    $orderData = self::where('id', $id)->field('id,status,res_msg')->findOrEmpty();
                    $resMsg = $orderData->res_msg;
                } catch (Throwable  $e) {
                    Log::write($e->getMessage() . $e->getFile() . $e->getLine(), 'error');
                }
            }
        }
        
        // 获取错误信息并去除供应商名称前缀
        $errorMsg = self::where('id', '=', $id)->value('res_msg');
        
        // 去除上游供应商名称前缀（如：Cashy代付失败:, Transafe代付失败:, Cashy代付明确失败: 等）
        // 确保所有上游通道名称都不显示在失败原因中
        if (!empty($errorMsg)) {
            // 1. 匹配并完全移除 "供应商名+代付明确失败:" 这样的前缀（不留任何前缀）
            $errorMsg = preg_replace('/^[A-Za-z]+代付明确失败:\s*/u', '', $errorMsg);
            // 2. 匹配并移除 "供应商名+代付失败:"，替换为通用的 "代付失败: "
            $errorMsg = preg_replace('/^[A-Za-z]+代付失败:\s*/u', '', $errorMsg);
            // 3. 匹配并移除其他可能的 "供应商名+失败:" 格式
            $errorMsg = preg_replace('/^[A-Za-z]+失败:\s*/u', '', $errorMsg);
            // 4. 匹配并移除 "供应商名+代收失败:"（虽然这是代付订单，但为保险起见）
            $errorMsg = preg_replace('/^[A-Za-z]+代收失败:\s*/u', '', $errorMsg);
        }
        
        return $errorMsg;
    }

    public static function checkOrderNumIn($mchId, $orderNum)
    {
        $redis = RedisFactory::getClient();
        $key = "daifu:orderNumSet:" . date('Ymd') . ":" . $mchId;
        //   判断Key 是否存在
        if (!$redis->exists($key)) {
            // 获取最近的2000  进行判断
            $orderNums = self::where('mch_id', $mchId)
                ->order('id', 'desc')
                ->limit(2000)
                ->column('order_num');
            if (!empty($orderNums)) {
                $redis->sadd($key, $orderNums);
                RedisFactory::expireKey($key, 86400);
                return $redis->sismember($key, $orderNum) > 0 ? true : false;
            }

        } else {
            return $redis->sismember($key, $orderNum) > 0 ? true : false;
        }
        return false;
    }

    public static function addOrderNumToSet($mchId, $orderNum)
    {
        $redis = RedisFactory::getClient();
        $key = "daifu:orderNumSet:" . date('Ymd') . ":" . $mchId;
        //   判断Key 是否存在

        if (!$redis->exists($key)) {
            // 获取最近的2000  进行判断
            $orderNums = self::where('mch_id', $mchId)
                ->order('id', 'desc')
                ->limit(2000)
                ->column('order_num');
            if (!empty($orderNums)) {
                $redis->sadd($key, $orderNums);
                RedisFactory::expireKey($key, 86400);
            }

        }
        $redis->sadd($key, [$orderNum]);
    }

    public static function getOutTradeNoFormSupplierNumber($supplierNumber)
    {

        $redis = RedisFactory::getClient();
        $key = "OutTradeNo:" . date('Ymd') . ":" . $supplierNumber;
        $outTradeNo = $redis->get($key);
        if (!empty($outTradeNo)) {
            return $outTradeNo;
        } else {
            $outTradeNo = self::where('supplier_number', $supplierNumber)
                ->value('out_trade_no');
            self::setOutTradeNoFormSupplierNumber($supplierNumber, $outTradeNo);
        }
        return $outTradeNo;

    }

    private static function setOutTradeNoFormSupplierNumber($supplierNumber, $outTradeNo)
    {
        $redis = RedisFactory::getClient();
        $key = "OutTradeNo:" . date('Ymd') . ":" . $supplierNumber;
        $redis->set($key, $outTradeNo);
        $redis->expire($key, 7200);
    }

    public static function getFenzhongNumber($mchId)
    {
        return self::where('mch_id', $mchId)->where('created_at', '>', date('Y-m-d H:i:s', time() - 60))->whereIn('status', [
            1,
            2,
            3
        ])->count();
    }

    public static function getFenzhongMoney($mchId)
    {
        return self::where('mch_id', $mchId)->where('created_at', '>', date('Y-m-d H:i:s', time() - 60))->whereIn('status', [
            1,
            2,
            3
        ])->sum('order_fee');
    }

    public static function getFenzhongDajineNumber($mchId)
    {
        return self::where('mch_id', $mchId)
            ->where('created_at', '>', date('Y-m-d H:i:s', time() - 60))
            ->where('order_fee', '>', 8500000)
            ->whereIn('status', [
                1,
                2,
                3
            ])->count();
    }

    /**
     * 处理代付执行
     * @param $orderNum
     *
     */
    private static function dealNoticePaySuccess($orderNum)
    {
        $isHistory = false;
        Log::info('PayOrder::dealNoticePaySuccess开始处理: orderNum=' . $orderNum);
        
        // 🔧 添加订单级别的Redis锁，防止重复处理
        $lockKey = "PayOrder:NoticePaySuccess:" . $orderNum;
        $lockAcquired = RedisFactory::getLockKey($lockKey, 30); // 30秒超时
        
        if (!$lockAcquired) {
            Log::warning('代付订单支付成功处理锁获取失败，可能正在处理中: ' . $orderNum);
            return; // 不抛出异常，直接返回
        }
        
        try {
        
        // 回调中的orderNum对应的是order_num字段，不是out_trade_no
        $orderInfo = self::where('order_num', $orderNum)->field('id,status')->findOrEmpty();
        Log::info('PayOrder通过order_num查找结果: isEmpty=' . ($orderInfo->isEmpty() ? 'true' : 'false'));
        
        if ($orderInfo->isEmpty()) {
            // 如果通过order_num找不到，尝试通过out_trade_no查找
            $orderInfo = self::where('out_trade_no', $orderNum)->field('id,status')->findOrEmpty();
            Log::info('PayOrder通过out_trade_no查找结果: isEmpty=' . ($orderInfo->isEmpty() ? 'true' : 'false'));
        }
        
        if ($orderInfo->isEmpty()) {
            // 如果当前表找不到，尝试历史表
            $orderInfo = PayOrderHistory::where('order_num', $orderNum)->field('id,status')->findOrEmpty();
            if ($orderInfo->isEmpty()) {
                $orderInfo = PayOrderHistory::where('out_trade_no', $orderNum)->field('id,status')->findOrEmpty();
            }
            $isHistory = true;
            Log::info('PayOrder通过历史表查找结果: isEmpty=' . ($orderInfo->isEmpty() ? 'true' : 'false') . ', isHistory=' . ($isHistory ? 'true' : 'false'));
        }

        if ($orderInfo->isEmpty()) {
            Log::error('PayOrder未找到通知订单: orderNum=' . $orderNum);
            throw new RunErrorException('未找到通知订单#kgno001');
        }
        
        Log::info('PayOrder找到订单信息: id=' . $orderInfo->id . ', status=' . $orderInfo->status . ', isHistory=' . ($isHistory ? 'true' : 'false'));

        if ((int)$orderInfo->status === self::STATUS_PAYING) {
            // 订单状态是支付中，需要更新为支付成功并发送通知
            Db::startTrans();
            try {
                if ($isHistory){
                    PayOrderHistory::paySuccess($orderInfo->id, "通知代付成功");
                    Db::commit();
                    $resTemp = PayOrderHistory::doNotice($orderInfo->id);
                }else{
                    PayOrder::paySuccess($orderInfo->id, "通知代付成功");
                    Db::commit();
                    $resTemp = self::doNotice($orderInfo->id);
                }
            } catch (Exception $e) {
                // 回滚事务
                Db::rollback();
                throw new RunErrorException($e->getMessage() . $e->getFile() . $e->getLine());
            }
        } else if ((int)$orderInfo->status === self::STATUS_PAYED) {
            // 订单状态已经是支付成功，只需要发送下游通知
            Log::info('代付订单状态已是支付成功，直接发送下游通知: orderNum=' . $orderNum);
            try {
                if ($isHistory){
                    $resTemp = PayOrderHistory::doNotice($orderInfo->id);
                }else{
                    $resTemp = self::doNotice($orderInfo->id);
                }


                if (!$resTemp) {
                    Queue::later(1,PayNotice::class, ['id' => $orderInfo->id], 'PayNotice');
                }
            } catch (Exception $e) {
                Log::error('代付订单发送下游通知异常: ' . $e->getMessage());
                throw new RunErrorException($e->getMessage() . $e->getFile() . $e->getLine());
            }
        } else {
            // 其他状态，不需要处理
            Log::info('代付订单状态不是支付中或支付成功，跳过处理: orderNum=' . $orderNum . ', status=' . $orderInfo->status);
            return; // 不抛出异常，直接返回
        }
        } finally {
            // 释放订单级别的Redis锁
            RedisFactory::delLock($lockKey);
            Log::info('代付订单支付成功处理锁已释放: ' . $orderNum);
        }
    }

    private static function dealToToFail($orderNum)
    {
        //        标记上游代付失败 然后商务区上游确认 再手动退回
        //  TODO  订单通知
        $isHistory = false;
        $orderInfo = self::where('out_trade_no', $orderNum)->field('id,status')->findOrEmpty();
        if ($orderInfo->isEmpty()) {
            PayOrderHistory::where('out_trade_no', $orderNum)->field('id,status')->findOrEmpty();
            $isHistory = true;
        }
        if ($orderInfo->isEmpty()) {
            throw new RunErrorException('未找到通知订单#kgno002');
        }
        Db::startTrans();
        try {
//            $orderInfo->supplier_notice_status = self::SUPPLIER_NOTICE_STATUS_FAIL;
//            $orderInfo->save();
            //  2024年 11 年 1 日
            if ($isHistory){
                PayOrderHistory::ToFailWithMoney($orderInfo->id);
            }else{
                self::ToFailWithMoney($orderInfo->id);
            }

            Db::commit();
            if ($isHistory){
                $resTemp = PayOrderHistory::doNotice($orderInfo->id);
            }else {
                $resTemp = self::doNotice($orderInfo->id);
            }
            if (!$resTemp) {
                Queue::later(1,PayNotice::class, ['id' => $orderInfo->id], 'PayNotice');
            }
        } catch (Exception $e) {
            // 回滚事务
            Db::rollback();
            throw new RunErrorException($e->getMessage() . $e->getFile() . $e->getLine());
        }
    }

    public function mch()
    {
        return $this->hasOne(Mch::class, 'id', 'mch_id');
    }

    public function payway()
    {
        return $this->hasOne(PayWay::class, 'id', 'pay_way_id');
    }

    public function mchReq()
    {
        return $this->hasOne(MchReq::class, 'order_num', 'order_num');
    }

    /**
     * 标记订单为已迁移
     */
    public function markAsMigrated()
    {
        $this->migrated = self::MIGRATED_YES;
        $this->save();
    }
    
    /**
     * 检查订单是否已迁移
     */
    public function isMigrated()
    {
        return $this->migrated == self::MIGRATED_YES;
    }

}
