<?php

namespace app\model;

use app\exception\RunErrorException;
use app\exception\SupplierErrorException;
use app\factory\RedisFactory;
use app\job\OrderUpDate;
use app\supplier\logic\TgWarning;
use app\tgbot\logic\Action;
use Exception;
use GuzzleHttp\Client;
use think\facade\Db;
use think\facade\Log;
use think\facade\Queue;
use think\Model;
use think\response\Json;

class Order extends Model
{

    //支付状态,-2-订单过期,-1-支付失败,1-支付中,2-支付成功,3-业务处理完成

    const STATUS_OVERDUE = -2;
    const STATUS_FAIL = -1;
    const STATUS_PAYING = 1;
    const STATUS_PAYED = 2;
    const STATUS_FINISH = 3;
//    冻结状态
    const DONGJIE_STATUS_DEFAULT = -1;
    const DONGJIE_STATUS_1 = 1;
//    解冻状态
    const DONGJIE_STATUS_2 = 2;

//    按金额收费
    const MONEY_TYPE_1 = 1;
    //    按笔收费
    const MONEY_TYPE_2 = 2;

    //    迁移标记
    const MIGRATED_NO = 0;   // 未迁移
    const MIGRATED_YES = 1;  // 已迁移

    public static function getStatusName($status, $language = null)
    {
        $name = '其他';
        switch ($status) {
            case self::STATUS_OVERDUE:
                $name = "订单过期";
                if ($language === 'en') {
                    $name = "Expired";
                }
                break;
            case self::STATUS_FAIL:
                $name = "支付失败";
                if ($language === 'en') {
                    $name = "Failed";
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
                $name = "业务处理完成";
                if ($language === 'en') {
                    $name = "Completion";
                }
                break;
        }
        return $name;
    }


    public static function makeSignCheck($param, $key)
    {
//        $mchRes = Mch::find($param['mch_id']);

        $signArray = $param;
        unset($signArray['sign']);
        ksort($signArray, 4);
//        dump($signArray);
        $beforeString = urldecode(http_build_query($signArray)) . '&key=' . $key;
//        dump($beforeString);
//        $beforeString = 'callbackurl=https://admin.mx-pay.cn/nihao&datetime=1700653202123&memberCode=202310001&notifyurl=https://admin.mx-pay.cn/hello&orderAmount=1024&orderNo=20231026173012345699&passageInCode=TD01&productName=测试商品&key=b17f24ff026d40949c85a24f4f375d42';
        $sign = strtoupper(md5($beforeString));


        return [
            'key' => $key,
            'beforeString' => $beforeString,
            'afterString' => $sign,
        ];
    }


    /**
     *
     * 代收付款成功
     */
    public static function noticePaySuccess($orderNum)
    {
        try {
            Log::info('开始处理订单支付成功通知: orderNum=' . $orderNum);
            self::dealNoticePaySuccess($orderNum);
            Log::info('订单支付成功通知处理完成: orderNum=' . $orderNum);
        } catch (\Throwable $e) {
            $remark = $e->getMessage() . PHP_EOL . $e->getFile() . PHP_EOL . $e->getLine();
            Log::error('订单支付成功通知处理异常: orderNum=' . $orderNum . ', 错误: ' . $remark);
            Noticeerror::addLog($orderNum, Noticeerror::TYPE_DAISHOU, $remark);
        }
    }

    /**
     * 处理订单支付成功相关逻辑
     */
    public static function paySuccess($orderId, $userRemark = '', $adminRemark = '')
    {
        $info = self::where('id', $orderId)->findOrEmpty();
        if (empty($info)) {
            return json(makeErrorData([], '代收支付成功流程,未找到订单#ps001'));
        }

        $data = [];
        $data['status'] = self::STATUS_PAYED;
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
            $logExtend = [];
            $logExtend['order_num'] = $info->order_num;
            $logExtend['out_trade_no'] = $info->out_trade_no;
//            商户入账
            if ($info->mch_id && bccomp($info->mch_income, '0', 4) > 0) {
                //        用户金额调整
                Mch::MoneyAction($info->mch_id, $info->mch_income, MoneyLog::TYPE_3, $userRemark, $orderId, $logExtend);
            }
//            代理入账
            if ($info->daili_id > 0 && bccomp($info->daili_income, '0', 4) > 0) {
                //        代理入账
                Mch::MoneyAction($info->daili_id, $info->daili_income, MoneyLog::TYPE_3, $userRemark, $orderId, $logExtend);

            }
            return true;
        } else {
            throw new RunErrorException('请稍后重试');
        }

    }

    /**
     * 执行订单成功通知
     * @param $id
     */
    public static function doNotice($id)
    {


        $info = self::where('id', $id)->findOrEmpty();
        if ($info->isEmpty()) {
            throw new RunErrorException('未找到订单#on001');
//            return json(makeErrorData([], '未找到订单'));
        }

        if (!in_array((int)$info->status, [
            Order::STATUS_PAYED,
            Order::STATUS_FINISH
        ])) {
            throw new RunErrorException('当前订单状态无法执行手动通知#on002');
        }

//        if ((int)$info->notice_res === OrderpayNotice::SUCCESS) {
//            throw new RunErrorException('商户已成功应答#pn003');
////            return json(makeErrorData([], '商户已成功应答'));
//        }


        $noticeData = [];
        $noticeData['order_num'] = $info->order_num;
        $noticeData['out_trade_no'] = $info->out_trade_no;
//        $noticeData['total_fee'] = (int)($info->total_fee * 100);

        $noticeData['total_fee'] = (int)bcmul($info->total_fee, '100', $scale = 0);

        $noticeData['currency'] = $info->currency;
        $noticeData['attach'] = $info->attach;
        $noticeData['status'] = $info->status;
        $noticeData['mch_income'] = $info->mch_income;
        $noticeData['mch_id'] = $info->mch_id;
        $noticeData['created_at'] = $info->created_at;
        $noticeData['pay_at'] = $info->pay_at;
        $noticeData['mch_cost'] = $info->mch_cost;
        $noticeData['mch_rate'] = $info->mch_rate;
        $noticeData['mch_cost_type'] = $info->mch_cost_type;
        $sign = Order::makeSign($noticeData);
        $noticeData['sign'] = $sign;
        $client = new Client();
        $noticeResData = [];
        $noticeResData['order_id'] = $info->id;
        $noticeResData['notice_res'] = OrderNotice::ERROR;
        $noticeResData['resq'] = json_encode($noticeData);
        $noticeResData['url'] = $info->notify_url;
        try {
            $res = $client->request('POST', $info->notify_url, [
                'form_params' => $noticeData,
                'headers' => [
                    'content-type' => 'application/x-www-form-urlencoded',
                ],
                'verify' => false,
                'connect_timeout' => 2,
                'timeout' => 5
            ]);
            $resString = (string)$res->getBody()->getContents();
            $noticeResData['resp'] = $resString;
            if (substr($resString, 0, 2) == 'OK') {
                $noticeResData['notice_res'] = OrderNotice::SUCCESS;
                $noticeId = OrderNotice::addLog($noticeResData);

                $info->notify_id = $noticeId;
                $info->notice_type = OrderNotice::NOTICE_TYPE_2;
                $info->notice_res = OrderNotice::SUCCESS;
//                通知成功标记业务完成
                $info->status = Order::STATUS_FINISH;
                $info->notice_at = date('Y-m-d H:i:s');
                $info->notice_times = Db::raw('notice_times + 1');
                $info->save();
                return true;

            } else {
                $noticeId = OrderNotice::addLog($noticeResData);

            }

        } catch (Exception $e) {
            $noticeResData['resp'] = $e->getMessage();
            $noticeId = OrderNotice::addLog($noticeResData);
        }

        $info->notice_id = $noticeId;
        $info->notice_type = OrderNotice::NOTICE_TYPE_2;
        $info->notice_res = OrderNotice::ERROR;
        $info->notice_at = date('Y-m-d H:i:s');
        $info->notice_times = Db::raw('notice_times + 1');
        $info->notice_hand_times = Db::raw('notice_hand_times + 1');
        $info->save();
        return false;
    }

    public static function makeSign($param)
    {
        $mchRes = Mch::find($param['mch_id']);
        
        // 检查商户是否配置了RSA签名
        if (!empty($mchRes['sign_type']) && strtoupper($mchRes['sign_type']) === 'RSA') {
            return self::makeRSASign($param, $mchRes);
        }
        
        // 默认使用MD5签名
        $signArray = $param;
        unset($signArray['sign']);
        ksort($signArray, 4);
        $beforeString = urldecode(http_build_query($signArray)) . '&key=' . $mchRes['key'];
        $sign = strtoupper(md5($beforeString));
        return $sign;
    }
    
    /**
     * 生成RSA签名（用于商户回调通知）
     */
    public static function makeRSASign($param, $mchRes)
    {
        // 获取平台私钥（用于签名）
        $platformPrivateKey = Config::getCacheValueByKey('platform_rsa_private_key');
        if (empty($platformPrivateKey)) {
            throw new \Exception('平台RSA私钥未配置');
        }
        
        $signArray = $param;
        unset($signArray['sign']);
        ksort($signArray, 4);
        $beforeString = urldecode(http_build_query($signArray));
        
        // 格式化私钥
        $privateKeyPem = "-----BEGIN PRIVATE KEY-----\n" . 
                        chunk_split($platformPrivateKey, 64, "\n") . 
                        "-----END PRIVATE KEY-----";
        
        // 生成RSA签名
        $signature = '';
        $res = openssl_sign($beforeString, $signature, $privateKeyPem, OPENSSL_ALGO_SHA256);
        
        if (!$res) {
            throw new \Exception('RSA签名生成失败: ' . openssl_error_string());
        }
        
        return base64_encode($signature);
    }



    /**
     * 生成RSA签名（用于测试）
     * @param array $param
     * @param string $privateKey
     * @return string
     */
    public static function makeRSASignForTest($param, $privateKey)
    {
        $signArray = $param;
        unset($signArray['sign'], $signArray['sign_type']);
        ksort($signArray, 4);
        $beforeString = urldecode(http_build_query($signArray));
        
        // 获取私钥
        $privateKeyPem = "-----BEGIN PRIVATE KEY-----\n" . 
                        chunk_split($privateKey, 64, "\n") . 
                        "-----END PRIVATE KEY-----";
        
        // RSA签名
        openssl_sign($beforeString, $signature, $privateKeyPem, OPENSSL_ALGO_SHA256);
        
        return base64_encode($signature);
    }

    //    记录上游响应时间
    /**
     * 代收失败处理
     * @param string $orderNum 订单号
     */
    public static function toToFail($orderNum)
    {
        try {
            self::dealToToFail($orderNum);
        } catch (\Throwable $e) {
            $remark = $e->getMessage() . PHP_EOL . $e->getFile() . PHP_EOL . $e->getLine();
            Noticeerror::addLog($orderNum, Noticeerror::TYPE_DAISHOU, "代收失败:".$remark);
        }
    }

    /**
     * 处理代收失败
     * @param string $orderNum 订单号
     */
    private static function dealToToFail($orderNum)
    {
        // 查找订单
        $orderInfo = self::where('out_trade_no', $orderNum)->field('id,status')->findOrEmpty();
        if ($orderInfo->isEmpty()) {
            throw new RunErrorException('未找到代收订单#kgno003');
        }
        
        Db::startTrans();
        try {
            // 更新订单状态为失败
            self::where('id', $orderInfo->id)->update([
                'status' => self::STATUS_FAIL,
                'supplier_notice_status' => null,
                'updated_at' => date("Y-m-d H:i:s")
            ]);
            
            Db::commit();
            
            // 通知下游商户
            $resTemp = self::doNotice($orderInfo->id);
            if (!$resTemp) {
                // 如果直接通知失败，加入队列异步通知
                Queue::later(1, OrderNotice::class, ['id' => $orderInfo->id], 'OrderNotice');
            }
        } catch (Exception $e) {
            Db::rollback();
            throw new RunErrorException($e->getMessage() . $e->getFile() . $e->getLine());
        }
    }

    public static function updateResp($id, string $resString)
    {
        $respData = [
            'supplier_resp' => $resString,
            'supplier_resp_at' => date("Y-m-d H:i:s"),
        ];
        
        // 同时保存到Redis和数据库
        self::saveDataToRedis($id, $respData);
        
        // 保存到数据库，确保数据持久化
        self::where('id', '=', $id)->update($respData);
    }

//    记录上游请求时间

    public static function saveDataToRedis($id, array $array)
    {

        $redis = RedisFactory::getClient();
        $key = "daishou:" . date('Ymd') . ":" . $id;
        $array['id'] = $id;
        $redis->hmset($key, $array);
        RedisFactory::expireKey($key, 3600);
        
        // 同时保存到数据库，确保数据持久化
        self::where('id', '=', $id)->update($array);
    }

    public static function updateResq($id, array $array)
    {
        $array['supplier_resq_at'] = date("Y-m-d H:i:s");

        // 同时保存到Redis和数据库
        Order::saveDataToRedis($id, $array);
        
        // 保存到数据库，确保数据持久化
        self::where('id', '=', $id)->update($array);
    }

    /**
     * 结果数据保存
     * @param $id
     * @param array $array
     */
    public static function updatePayParams($id, array $array)
    {
        $array['process_end_at'] = getMicroDatetime();
        if (array_key_exists('pay_params', $array)) {
            $array['pay_params'] = json_encode($array['pay_params']);
        }
        
        // 同时保存到Redis和数据库
        Order::saveDataToRedis($id, $array);
        
        // 保存到数据库，确保数据持久化
        self::where('id', '=', $id)->update($array);
    }

    public static function stopNotice($id)
    {
        $info = self::where('id', $id)->findOrEmpty();
////        已经过去3小时的不再通知
//        if (time() > strtotime($info->created_at) + 3 * 3600) {
//            return true;
//        }

        if ((int)$info->notice_res === OrderpayNotice::SUCCESS) {
            return true;
            throw new RunErrorException('商户已成功应答#pn003');
//            return json(makeErrorData([], '商户已成功应答'));
        }
        return false;
    }

    /**
     * 检查付款金额是否正确  分比较
     * @param $mchOrderNo
     * @param $amount
     *
     */
    public static function checkOrderAmount($mchOrderNo, $amount)
    {
        // 回调中的OrderID对应的是out_trade_no字段，不是order_num
        $orderInfo = self::where('out_trade_no', $mchOrderNo)->field('id,total_fee')->findOrEmpty();
        if ($orderInfo->isEmpty()) {
            throw new RunErrorException('未找到通知订单#kgno001');
        }
        
        // 添加调试日志
        Log::info('订单金额验证调试: mchOrderNo=' . $mchOrderNo . ', 数据库total_fee=' . $orderInfo->total_fee . ', 回调amount=' . $amount);
        
        // 数据库中的total_fee是元，回调中的amount也是元，直接比较
        $dbAmount = (float)$orderInfo->total_fee;  // 数据库金额（元）
        $callbackAmount = (float)$amount;  // 回调金额（元）
        
        Log::info('订单金额验证: 数据库金额(元)=' . $dbAmount . ', 回调金额(元)=' . $callbackAmount . ', 匹配=' . ($dbAmount === $callbackAmount ? '是' : '否'));
        
        if (abs($dbAmount - $callbackAmount) > 0.01) {
            throw new RunErrorException('金额错误#kgno001');
        }
        return true;
    }

    public static function getNoticeName($status, $language = null)
    {
        if (($status) === self::STATUS_FINISH) {
            return "成功";
        } else {
            return "未通知";
        }
    }

    /**
     * 标记支付失败
     * @param $id
     * @return Json|void
     */
    public static function payFail($orderId)
    {

        $info = self::where('id', $orderId)->findOrEmpty();
        if (empty($info)) {
            return json(makeErrorData([], '代收支付失败流程,未找到订单#ps001'));
        }
        $data = [];
        $data['status'] = self::STATUS_FAIL;
        $data['updated_at'] = date('Y-m-d H:i:s');
        $updataRes = self::where('id', $orderId)->where('status', self::STATUS_PAYING)->update($data);
        if ($updataRes) {
//            通知失败
            Queue::push(\app\job\OrderNotice::class, ['id' => $orderId], 'OrderNotice');
        }
    }

    /**
     * @param $id
     * @param string $resString
     * 标记上游错误单
     */
    public static function markSupplierRespError($id, string $resString)
    {
//        1正常2错误
        self::where('id', '=', $id)->update([
            'supplier_resp' => $resString,
            'supplier_resp_error' => 2,
            'supplier_resp_at' => date("Y-m-d H:i:s"),
        ]);
//        报错验证是否需要关闭通道
        self::checkForClosePassageway($id);

//        统一报出错误
        try {
            $redisOrderData = self::getDataFromRedis($id);
            if (!empty($redisOrderData)) {
                Queue::push(OrderUpDate::class, $redisOrderData, 'OrderUpDate');
            }
            TgWarning::sendWarning($id, TgWarning::TYPE_DAISHOU);
        } catch (Exception $e) {
            Log::write($e->getMessage() . $e->getFile() . $e->getLine(), 'error');
        }

        throw new SupplierErrorException($id . ":" . $resString);
    }

    /**
     * @param $id
     * 检验释放预警关闭通道
     */
    private static function checkForClosePassageway($id)
    {
        $orderInfo = self::where(['id' => $id])->field('id,passageway_id')->findOrEmpty();
        //        统计一分钟内的报错次数

        $tempNum = Order::where(['passageway_id' => $orderInfo['passageway_id']])->whereTime('created_at', '>=', date("Y-m-d H:i:s", time() - 1 * 60))->count();
        $closePassagewayNumber = Config::getCacheValueByKey('close_passageway_number');
        if ($tempNum > $closePassagewayNumber) {
            $afterInfo = Passageway::toClose($orderInfo['passageway_id']);
            $beforeInfo = Passageway::getInfoById($orderInfo['passageway_id']);
            if ($afterInfo['status'] != $beforeInfo['status']) {
                $tgMessage = "代收通道:" . $orderInfo['passageway_id'] . "持续报错,系统关闭通道";
                Action::sendYuJinMessage($tgMessage, 0);
            }
        }
    }

//    订单冻结操作

    public static function getDataFromRedis($id)
    {
        $redis = RedisFactory::getClient();
        $key = "daishou:" . date('Ymd') . ":" . $id;
        return $redis->hgetall($key);
    }

//    订单解冻

    public static function queryPayed($out_trade_no)
    {
        $status = self::where('out_trade_no', $out_trade_no)->value('status');
        if (in_array($status, [
            self::STATUS_PAYED,
            self::STATUS_FINISH
        ])) {
            return true;
        } else {
            return false;
        }
    }

    public static function handToDongjie($orderId, $userRemark, string $adminRemark)
    {
        $info = self::where('id', $orderId)->findOrEmpty();
        if (empty($info)) {
            return json(makeErrorData([], '代收冻结流程,未找到订单#ps001'));
        }

//        新增一条冻结记录
        $updataRes = OrderDongjie::insertGetId($info->toArray());
        if ($updataRes) {
            $data = [];
            $data['dongjie_status'] = self::DONGJIE_STATUS_1;
            $data['dongjie_at'] = date('Y-m-d H:i:s');
            if ($userRemark) {
                $data['dongjie_mark'] = $userRemark;
            }
            if ($adminRemark) {
                $userRemark = $userRemark . "+" . $adminRemark;
            }
            Order::where('id', $orderId)->where('dongjie_status', self::DONGJIE_STATUS_DEFAULT)->update($data);
            OrderDongjie::where('id', $orderId)->where('dongjie_status', self::DONGJIE_STATUS_DEFAULT)->update($data);
            $logExtend = [];
            $logExtend['order_num'] = $info->order_num;
            $logExtend['out_trade_no'] = $info->out_trade_no;
//            代收订单冻结  预先扣除
            if ($info->mch_id && bccomp($info->mch_income, '0', 4) > 0) {
                Mch::MoneyAction($info->mch_id, -$info->total_fee, MoneyLog::TYPE_106, $userRemark, $orderId, $logExtend);
                Mch::FreezeMoneyAction($info->mch_id, $info->total_fee, MoneyLog::TYPE_106, $userRemark, $orderId);
            }
            return true;
        } else {
            throw new RunErrorException('请稍后重试');
        }

    }

    public static function handToJiedong($orderId, $userRemark, string $adminRemark)
    {
        $info = OrderDongjie::where('id', $orderId)->findOrEmpty();
        if (empty($info)) {
            return json(makeErrorData([], '代收解冻流程,未找到订单#ps001'));
        }

        $data = [];
        $data['dongjie_status'] = self::DONGJIE_STATUS_2;
        $data['jiedong_at'] = date('Y-m-d H:i:s');
        if ($userRemark) {
            $data['jiedong_mark'] = $userRemark;
        }
        if ($adminRemark) {
            $userRemark = $userRemark . "+" . $adminRemark;
        }

        Order::where('id', $orderId)->where('dongjie_status', self::DONGJIE_STATUS_1)->update($data);
        $updataRes = OrderDongjie::where('id', $orderId)->where('dongjie_status', self::DONGJIE_STATUS_1)->update($data);
        if ($updataRes) {
            $logExtend = [];
            $logExtend['order_num'] = $info->order_num;
            $logExtend['out_trade_no'] = $info->out_trade_no;
            //            代收订单解冻  恢复金额
            if ($info->mch_id && bccomp($info->mch_income, '0', 4) > 0) {
                Mch::MoneyAction($info->mch_id, $info->total_fee, MoneyLog::TYPE_6, $userRemark, $orderId, $logExtend);
            }
            if ($info->mch_id && bccomp($info->mch_income, '0', 4) > 0) {
                Mch::FreezeMoneyAction($info->mch_id, -$info->total_fee, MoneyLog::TYPE_6, $userRemark, $orderId);
            }
            return true;
        } else {
            throw new RunErrorException('请稍后重试');
        }
    }

    /**
     * @param $mchId
     * @param $orderNum
     * @return bool
     */
    public static function checkOrderNumIn($mchId, $orderNum)
    {
        $redis = RedisFactory::getClient();
        $key = "daishou:orderNumSet:" . date('Ymd') . ":" . $mchId;
        //   判断Key 是否存在

        if (!$redis->exists($key)) {
            // 获取最近的2000  进行判断
            $orderNums = self::where('mch_id', $mchId)->order('id', 'desc')->limit(2000)->column('order_num');
            if (!empty($orderNums)) {
                $redis->sadd($key, $orderNums);
                RedisFactory::expireKey($key, 86400);
                return $redis->sismember($key, $orderNum) > 0 ? true : false;
            }

        } else {
            return $redis->sismember($key, $orderNum) > 0 ? true : false;
        }
        RedisFactory::expireKey($key, 86400);
        return false;
    }

    /**
     * @param $mch_id
     * @param $order_num
     * @return bool
     */
    public static function addOrderNumToSet($mchId, $orderNum)
    {
        $redis = RedisFactory::getClient();
        $key = "daishou:orderNumSet:" . date('Ymd') . ":" . $mchId;
        //   判断Key 是否存在

        if (!$redis->exists($key)) {
            // 获取最近的2000  进行判断
            $orderNums = self::where('mch_id', $mchId)->order('id', 'desc')->limit(2000)->column('order_num');
            if (!empty($orderNums)) {
                $redis->sadd($key, $orderNums);
                RedisFactory::expireKey($key, 86400);
            }

        }
        $redis->sadd($key, [$orderNum]);
    }

    /**
     * redis持久化
     * @param $id
     * @param $data
     *
     */
    public static function updateRedisToDb($id, $data)
    {
        $res = self::where('id', '=', $id)->update($data);
        if ($res) {
            return true;
        }
    }

    /**
     * 通过三方订单号查找平台订单号
     * @param $supplierNumber
     * @return mixed|string
     */
    public static function getOutTradeNoFormSupplierNumber($supplierNumber)
    {

        $redis = RedisFactory::getClient();
        $key = "OutTradeNo:" . date('Ymd') . ":" . $supplierNumber;
        $outTradeNo = $redis->get($key);
        if (!empty($outTradeNo)) {
            return $outTradeNo;
        } else {
            $outTradeNo = self::where('supplier_number', $supplierNumber)->value('out_trade_no');
            self::setOutTradeNoFormSupplierNumber($supplierNumber, $outTradeNo);
        }
        return $outTradeNo;

    }

    public static function setOutTradeNoFormSupplierNumber($supplierNumber, $outTradeNo)
    {
        $redis = RedisFactory::getClient();
        $key = "OutTradeNo:" . date('Ymd') . ":" . $supplierNumber;
        $redis->set($key, $outTradeNo);
        $redis->expire($key, 7200);
    }

    /**
     * 收费方式1 按金额 2 按笔
     * @param $supplier_cost_type
     * @return string
     */
    public static function getMoneyTypeName($supplier_cost_type)
    {
        if (self::MONEY_TYPE_1 === $supplier_cost_type) {
            return '按金额';
        }
        if (self::MONEY_TYPE_2 === $supplier_cost_type) {
            return '按笔';
        }
    }

    /**
     * @param $orderNum
     * 执行代付成功后续动作
     */
    private static function dealNoticePaySuccess($orderNum)
    {
        $isHistory = false;
        Log::info('dealNoticePaySuccess开始处理: orderNum=' . $orderNum);
        
        // 🔧 添加订单级别的Redis锁，防止重复处理
        $lockKey = "Order:NoticePaySuccess:" . $orderNum;
        $lockAcquired = RedisFactory::getLockKey($lockKey, 30); // 30秒超时
        
        if (!$lockAcquired) {
            Log::warning('订单支付成功处理锁获取失败，可能正在处理中: ' . $orderNum);
            return; // 不抛出异常，直接返回
        }
        
        try {
        
        // 先尝试通过order_num查找，如果找不到再通过out_trade_no查找
        $orderInfo = self::where('order_num', $orderNum)->field('id,status')->findOrEmpty();
        if ($orderInfo->isEmpty()) {
            Log::info('通过order_num未找到订单，尝试通过out_trade_no查找: ' . $orderNum);
            // 如果order_num找不到，尝试通过out_trade_no查找
            $orderInfo = self::where('out_trade_no', $orderNum)->field('id,status')->findOrEmpty();
        }
        if ($orderInfo->isEmpty()) {
            Log::info('当前订单表未找到，尝试历史订单表: ' . $orderNum);
            $orderInfo = OrderHistory::where('order_num', $orderNum)->field('id,status')->findOrEmpty();
            if ($orderInfo->isEmpty()) {
                $orderInfo = OrderHistory::where('out_trade_no', $orderNum)->field('id,status')->findOrEmpty();
            }
            $isHistory = true;
        }
        if ($orderInfo->isEmpty()) {
            Log::error('未找到通知订单: ' . $orderNum);
            throw new RunErrorException('未找到通知订单#kgno001: ' . $orderNum);
        }
        
        Log::info('找到订单信息: id=' . $orderInfo->id . ', status=' . $orderInfo->status . ', isHistory=' . ($isHistory ? 'true' : 'false'));

        if ((int)$orderInfo->status === self::STATUS_PAYING) {
            Log::info('订单状态为支付中，开始处理支付成功逻辑: orderId=' . $orderInfo->id);

            Db::startTrans();
            try {
                if ($isHistory) {
                    Log::info('处理历史订单支付成功: orderId=' . $orderInfo->id);
                    OrderHistory::paySuccess($orderInfo->id, "付款成功");
                    // 提交事务
                    Db::commit();
                    Log::info('历史订单支付成功处理完成，开始下游通知: orderId=' . $orderInfo->id);
                    $resTemp = OrderHistory::doNotice($orderInfo->id);
                } else {
                    Log::info('处理当前订单支付成功: orderId=' . $orderInfo->id);
                    Order::paySuccess($orderInfo->id, "付款成功");
                    // 提交事务
                    Db::commit();
                    Log::info('当前订单支付成功处理完成，开始下游通知: orderId=' . $orderInfo->id);
                    $resTemp = self::doNotice($orderInfo->id);
                }

                Log::info('下游通知结果: orderId=' . $orderInfo->id . ', result=' . ($resTemp ? 'success' : 'failed'));
                if (!$resTemp) {
                    Log::info('下游通知失败，加入队列重试: orderId=' . $orderInfo->id);
                    Queue::later(1, \app\job\OrderNotice::class, ['id' => $orderInfo->id], 'OrderNotice');
                }
            } catch (Exception $e) {
                // 回滚事务
                Db::rollback();
                Log::error('订单支付成功处理异常: ' . $e->getMessage());
                throw new RunErrorException($e->getMessage() . $e->getFile() . $e->getLine());
            }
        } else if ((int)$orderInfo->status === self::STATUS_PAYED) {
            // 🔧 订单状态已经是支付成功，只需要发送下游通知
            Log::info('代收订单状态已是支付成功，直接发送下游通知: orderNum=' . $orderNum);
            try {
                if ($isHistory) {
                    $resTemp = OrderHistory::doNotice($orderInfo->id);
                } else {
                    $resTemp = self::doNotice($orderInfo->id);
                }

                Log::info('下游通知结果: orderId=' . $orderInfo->id . ', result=' . ($resTemp ? 'success' : 'failed'));
                if (!$resTemp) {
                    Log::info('下游通知失败，加入队列重试: orderId=' . $orderInfo->id);
                    Queue::later(1, \app\job\OrderNotice::class, ['id' => $orderInfo->id], 'OrderNotice');
                }
            } catch (Exception $e) {
                Log::error('代收订单发送下游通知异常: ' . $e->getMessage());
                throw new RunErrorException($e->getMessage() . $e->getFile() . $e->getLine());
            }
        } else {
            Log::warning('订单状态不可处理: status=' . $orderInfo->status . ', orderNum=' . $orderNum);
            return; // 不抛出异常，直接返回
        }
        } finally {
            // 释放订单级别的Redis锁
            RedisFactory::delLock($lockKey);
            Log::info('订单支付成功处理锁已释放: ' . $orderNum);
        }
    }

    public function passageway()
    {
        return $this->hasOne(Passageway::class, 'id', 'passageway_id');
    }

    public function passagewayType()
    {
        return $this->hasOne(PassagewayType::class, 'id', 'passageway_type_id');
    }

    public function mch()
    {
        return $this->hasOne(Mch::class, 'id', 'mch_id');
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
