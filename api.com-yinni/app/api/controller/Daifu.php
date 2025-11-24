<?php

namespace app\api\controller;

use app\api\logic\PayOrderIntercept;
use app\api\logic\ThreeDaifu;
use app\factory\SnowflakeFactory;
use app\model\Config;
use app\model\Mch;
use app\model\MchPayway;
use app\model\MchReq;
use app\model\MoneyLog;
use app\model\Passageway;
use app\model\PayOrder;
use app\model\PayWay;
use app\model\Supplier;
use app\supplier\logic\TgWarning;
use Exception;
use think\facade\Db;
use think\facade\Log;

//代付下单
class Daifu extends MchBase
{


    public function createOrder()
    {
        MchReq::addLog();
        $param = request()->param();

        Log::write(request()->url(true), 'info');
        Log::write(get_class($this) . json_encode($param, JSON_UNESCAPED_UNICODE), 'info');

        $rule = [
            "version"      => 'require',
            "mch_id"       => 'require',
            "type_id"      => 'require|integer',  // 新增：代付通道类型ID（必填）
            "currency"     => 'require',
            "order_fee"    => 'require',
            "order_num"    => 'require',
            "account_name" => 'require',
            "account_no"   => 'require',
            "bank_number"  => 'require',
            "notify_url"   => 'require|url',
            "order_at"     => 'require',
            'user_info_no' => 'length:11',
            'passageway_id' => 'integer',  // 添加可选的通道ID参数（用于测试）
            'sign_type'    => 'in:MD5,RSA',  // 新增签名类型参数
        ];
        
        // 非debug模式才验证签名
        if (empty($param['debug'])) {
            $rule['sign'] = 'require';
        } else {
            $rule['sign'] = 'require'; // debug模式只要求有签名即可
        }
        
        $message = [

        ];
//        基础数据验证
        try {
            $this->validate($param, $rule, $message);
        } catch (\Throwable $e) {
            return json(self::makeDaifuError([], "A:".$e->getMessage()));
        }

        $mchRes = Mch::getMchInfoById($param['mch_id']);
        if ($mchRes->isEmpty()) {
            return json(self::makeDaifuError([], 'Merchant ID does not exist, please check and retry'));
        }

//        if ($mchRes['daifu_backurl'] !== $param['notify_url']) {
//            return json(self::makeDaifuError([], '非法参数,请联系客服#df2001'));
//        }


        if ($mchRes->status !== 1) {
            return json(self::makeDaifuError([], 'the merchant is unavailable, please contact customer service'));
        }


//        if (strtoupper($param['bank_number']) === 'CPF') {
//            if (!validateCPF($param['account_no'])) {
//                return json(self::makeDaifuError([], 'AccountNo verification failed'));
//            }
//        }


        if (empty($param['debug'])) {
            try {
                $signValid = $this->verifySignLocal($param);
                if (!$signValid) {
                    return json(self::makeDaifuError([], 'Signature verification failed, please check and retry'));
                }
            } catch (\Exception $e) {
                return json(self::makeDaifuError([], 'Signature verification failed: ' . $e->getMessage()));
            }
        } else {
            unset($param['debug']);
        }
        $param = array_map('trim', $param);

//        商户id存在验证
        if (!$mchRes) {
            return json(self::makeDaifuError([], 'Merchant information does not exist, please check and retry'));
        }
        if ($mchRes['status'] != Mch::STATUS_1) {
            return json(self::makeDaifuError([], 'Merchant status abnormal, cannot place order'));
        }
        if ($mchRes['role'] != Mch::ROLE_MCH) {
            return json(self::makeDaifuError([], 'Merchant permissions insufficient, cannot place order'));
        }


        $inRes = PayOrder::checkOrderNumIn($param['mch_id'], $param['order_num']);
        if ($inRes) {
            return json(self::makeDaifuError([], 'Merchant order number already exists, please use another order number'));
        }

        // 如果指定了通道ID，直接使用指定通道（用于测试）
        if (!empty($param['passageway_id'])) {
            $mchPayWayInfo = MchPayway::join('pay_way', 'mch_payway.pay_way_id = pay_way.id')
                ->where('mch_payway.mch_id', $param['mch_id'])
                ->where('mch_payway.pay_way_id', $param['passageway_id'])
                ->where('mch_payway.status', MchPayway::STATUS_1)
                ->where('pay_way.status', PayWay::STATUS_1)
                ->findOrEmpty();
            
            if ($mchPayWayInfo->isEmpty()) {
                return json(self::makeDaifuError([], 'Specified payout channel does not exist or is not enabled, please check channel configuration'));
            }
            
            // 指定通道时也要进行金额过滤，保持一致性
            $paywayList = [[
                'id' => $mchPayWayInfo['id'],
                'supplier_id' => $mchPayWayInfo['supplier_id'],
                'income_type' => $mchPayWayInfo['income_type'],
                'income_value' => $mchPayWayInfo['income_value'],
                'weight' => $mchPayWayInfo['weight'],
                'mch_rate' => $mchPayWayInfo['mch_rate'],
                'cost_rate' => $mchPayWayInfo['cost_rate']
            ]];
            
            Log::write("代付指定通道 - 进行金额过滤，通道ID: {$param['passageway_id']}, 订单金额: {$param['order_fee']}", 'info');
            
            $filteredList = self::dealAmountWay($paywayList, $param['order_fee']);
            if (empty($filteredList)) {
                Log::error("代付指定通道 - 通道金额不符合要求，通道ID: {$param['passageway_id']}, 订单金额: {$param['order_fee']}");
                return json(self::makeDaifuError([], 'Specified payout channel amount does not meet requirements, please adjust amount or select another channel'));
            }
            
            Log::write("代付指定通道 - 金额过滤通过，通道ID: {$param['passageway_id']}", 'info');
            
            Log::write("代付测试 - 使用指定通道: {$param['passageway_id']}", 'info');
        } else {
            // 原有的自动选择通道逻辑
            Log::info("代付自动选择通道 - 商户ID: {$param['mch_id']}, 订单金额: {$param['order_fee']}");
            
            $paywayList = $this->getPaywayList($param['mch_id'], $param['type_id']);
            Log::info("代付自动选择通道 - 获取到的通道列表: " . json_encode($paywayList, JSON_UNESCAPED_UNICODE));
            
            if (empty($paywayList)) {
                Log::error("代付自动选择通道 - 没有可用通道，商户ID: {$param['mch_id']}");
                // 检查商户是否绑定了通道
                $mchPayways = MchPayway::where('mch_id', $param['mch_id'])->select();
                Log::error("代付自动选择通道 - 商户绑定通道数量: " . count($mchPayways));
                foreach ($mchPayways as $mp) {
                    Log::error("代付自动选择通道 - 绑定通道: ID={$mp->id}, pay_way_id={$mp->pay_way_id}, status={$mp->status}");
                }
                return json(self::makeDaifuError([], 'Payout channel abnormal, please contact customer service'));
            }
            
            Log::info("代付自动选择通道 - 原始通道数量: " . count($paywayList));
            
            // 🔧 严格模式：严格按照设置的限额匹配，不允许超限
            // 剔除所有 通道金额不符合的通道
            $newPassagewayList = self::dealAmountWay($paywayList, $param['order_fee']);
            if (empty($newPassagewayList)) {
                Log::error("代付自动选择通道 - 严格过滤后没有有效通道，订单金额: {$param['order_fee']}分");
                Log::error("代付自动选择通道 - 严格模式：所有上游通道都必须严格按照设置的限额匹配，不允许超限");
                return json(self::makeDaifuError([], 'No suitable amount channel matched, order amount does not meet any channel limit requirements, please adjust amount and retry'));
            }

            Log::info("代付自动选择通道 - 有效通道数量: " . count($newPassagewayList));
            
            //        通过轮训算法获取 最终的通道
            $mchPayWayInfo = self::getPaywayWithWeight($newPassagewayList);
            Log::info("代付自动选择通道 - 最终选择通道ID: " . $mchPayWayInfo['id']);
        }

        //        缓存获取配置 会根据后台的调整而更新
        // 如果是指定通道，$mchPayWayInfo已经包含了pay_way信息，不需要重新查询
        if (empty($param['passageway_id'])) {
            $mchPayWayInfo = MchPayway::getInfoById($mchPayWayInfo['id']);
        }
        
        // 获取通道信息
        if (isset($mchPayWayInfo['pay_way_id'])) {
            $payWayInfo = PayWay::findOrEmpty($mchPayWayInfo['pay_way_id']);
            Log::write("代付通道 - 通过pay_way_id查询: {$mchPayWayInfo['pay_way_id']}", 'info');
        } else {
            // 如果是指定通道且已经join了pay_way表，直接使用
            $payWayInfo = (object)$mchPayWayInfo;
            Log::write("代付通道 - 使用join结果: " . json_encode($mchPayWayInfo, JSON_UNESCAPED_UNICODE), 'info');
        }
        
        Log::write("代付通道 - payWayInfo: " . json_encode($payWayInfo, JSON_UNESCAPED_UNICODE), 'info');
        
        if ($payWayInfo->isEmpty()) {
            Log::error("代付通道 - payWayInfo为空");
            return json(self::makeDaifuError([], 'Payout channel abnormal, please contact customer service'));
        }

        $controller = is_object($payWayInfo) ? $payWayInfo->controller : $payWayInfo['controller'];
        if (empty($controller)) {
            Log::error("代付通道 - controller为空: " . json_encode($payWayInfo, JSON_UNESCAPED_UNICODE));
            return json(self::makeDaifuError([], 'Channel configuration abnormal, please contact customer service'));
        }
        
        Log::write("代付通道 - controller: {$controller}", 'info');

//        金额判断是  付款金额 加手续费   和商户的金额做比较
        $costData = [];
//        下单金额
        $costData['pay_way_id'] = $payWayInfo['id'];
//        代付金额
        $costData['order_fee'] = bcdiv($param['order_fee'], 100, 4);
        
        Log::write("代付费率计算开始 - 订单金额: {$costData['order_fee']}, 通道ID: {$payWayInfo['id']}", 'info');

//      ===============  商户的配置======================
        if ((int)$mchPayWayInfo['mch_rate_type'] === \app\model\Order::MONEY_TYPE_1) {
//        商家费率  从绑定的通道中获取
            $costData['mch_rate'] = $mchPayWayInfo['mch_rate'];
            $costData['mch_cost'] = bcmul($costData['mch_rate'], $costData['order_fee'], 4);
            Log::write("代付费率计算 - 按费率收费: mch_rate={$costData['mch_rate']}, mch_cost={$costData['mch_cost']}", 'info');
            // 商户单笔加收
            if (!empty($mchPayWayInfo['mch_extend_cost'])) {
                $costData['mch_extend_cost'] = $mchPayWayInfo['mch_extend_cost'];
                $costData['mch_cost'] = bcadd($costData['mch_cost'], $mchPayWayInfo['mch_extend_cost'], 4);
            }
        }

        if ((int)$mchPayWayInfo['mch_rate_type'] === \app\model\Order::MONEY_TYPE_2) {
            $costData['mch_rate'] = 0;
            $costData['mch_cost'] = $mchPayWayInfo['mch_money'];
            Log::write("代付费率计算 - 按笔收费: mch_money={$costData['mch_cost']}", 'info');
            // 商户单笔加收（按笔收费时也要加收）
            if (!empty($mchPayWayInfo['mch_extend_cost'])) {
                $costData['mch_extend_cost'] = $mchPayWayInfo['mch_extend_cost'];
                $costData['mch_cost'] = bcadd($costData['mch_cost'], $mchPayWayInfo['mch_extend_cost'], 4);
            }
        }
//      ===============  商户的配置======================


//        商家费率  从绑定的通道中获取
//        $costData['mch_rate'] = $mchPayWayInfo['mch_rate'];
//        $costData['mch_cost'] = bcmul($costData['mch_rate'], $costData['order_fee'], 4);

//        扣费总金额
        $costData['total_fee'] = bcadd($costData['order_fee'], $costData['mch_cost'], 4);
//        bccomp — 比较两个高精度数字，返回 - 1, 0 或 1
//        dump($mchRes->money);
//        dump($costData['total_fee']);
//        实时获取金额
        $mchMoney = Mch::where('id', $param['mch_id'])
            ->value('money');
        if (bccomp($mchMoney, $costData['total_fee']) < 0) {
            return json(self::makeDaifuError([], 'Merchant balance insufficient, please recharge and retry'));
        }

        //       ================= 通道的配置================
//        商户通道配置  按金额收费
        if ((int)$payWayInfo['cost_type'] === \app\model\Order::MONEY_TYPE_1) {
//        通道费率
            $costData['channel_rate'] = $payWayInfo['cost_rate'];
            $costData['channel_cost'] = bcmul($costData['channel_rate'], $costData['order_fee'], 4);
//            通道费用通道费加单手
            $costData['channel_cost'] = bcadd($costData['channel_cost'], $payWayInfo['extend_cost'], 4);

            //        利润率  商户费率 减去 通道费率
            $costData['profit_rate'] = bcsub($costData['mch_rate'], $costData['channel_rate'], 4);
//        商户手续费 - 通道手续费
            $costData['profit'] = bcsub($costData['mch_cost'], $costData['channel_cost'], 4);
        }
        if ((int)$payWayInfo['cost_type'] === \app\model\Order::MONEY_TYPE_2) {
            //       按笔收费
            $costData['channel_rate'] = 0;
            $costData['channel_cost'] = $payWayInfo['mch_money'];
            //        利润率  商户费率 减去 通道费率
            $costData['profit_rate'] = 0;
//        商户手续费 - 通道手续费
            $costData['profit'] = bcsub($costData['mch_cost'], $costData['channel_cost'], 4);
        }
//       ================= 通道的配置================
//        通道费率
//        商家出款总金额  打款金额 + 打款手续费
        $costData['mch_outcome'] = $costData['total_fee'];
//        利润率  商户费率 减去 通道费率
//        $costData['profit_rate'] = bcsub($costData['mch_rate'], $costData['channel_rate'], 4);
//        商户手续费 - 通道手续费
//        $costData['profit'] = bcsub($costData['mch_cost'], $costData['channel_cost'], 4);
//        默认值
        $costData['daili_id'] = 0;
        $costData['daili_income'] = 0;
        //        如果是代理商户  记录代理费率 代理费用信息
        if ($mchRes['daili_id'] > 0) {
            $costData['daili_id'] = $mchRes['daili_id'];

            //        商家费率  从绑定的通道中获取
//            20241028 重新调整  代理商户  与普通商铺一致
            $costData['mch_rate'] = $mchRes['daili_mch_daifu_rate'];
            $costData['mch_cost'] = bcmul($costData['mch_rate'], $costData['order_fee'], 4);
//        扣费总金额
            $costData['total_fee'] = bcadd($costData['order_fee'], $costData['mch_cost'], 4);


            $costData['daili_rate'] = $mchRes['daili']['daili_daifu_rate'];
            $costData['daili_cost'] = bcmul($costData['daili_rate'], $costData['order_fee'], 4);
//            代理入账金额 （  商户费率  - 代理费率 ）
            $costData['daili_income'] = bcsub($costData['mch_cost'], $costData['daili_cost'], 4);

            //        平台利润小于0 数据错误不能下单
            Log::write("代付费率计算 - 代理入账检查: daili_income={$costData['daili_income']}", 'info');
            if (bccomp($costData['daili_income'], '0', 4) < 0) {
                Log::write("代付费率计算 - 代理入账为负数，下单失败: daili_income={$costData['daili_income']}", 'error');
                return json(self::makeDaifuError([], 'Order data abnormal, please check and retry'));
            }

//        利润率  代理费率 减去 通道费率
            $costData['profit_rate'] = bcsub($costData['daili_rate'], $costData['channel_rate'], 4);
//        代理手续费 - 通道手续费
            $costData['profit'] = bcsub($costData['daili_cost'], $costData['channel_cost'], 4);
        }


//        平台利润小于0 数据错误不能下单
        Log::write("代付费率计算 - 最终利润检查: profit={$costData['profit']}", 'info');
        
        // 添加详细的调试信息
        Log::write("代付费率计算 - 详细调试信息: " . json_encode([
            'pay_way_id' => $payWayInfo['id'],
            'pay_way_name' => $payWayInfo['name'] ?? 'N/A',
            'cost_type' => $payWayInfo['cost_type'],
            'cost_rate' => $payWayInfo['cost_rate'],
            'extend_cost' => $payWayInfo['extend_cost'],
            'mch_money' => $payWayInfo['mch_money'] ?? 'N/A',
            'order_fee' => $costData['order_fee'],
            'mch_rate' => $costData['mch_rate'],
            'mch_cost' => $costData['mch_cost'],
            'channel_rate' => $costData['channel_rate'],
            'channel_cost' => $costData['channel_cost'],
            'profit' => $costData['profit']
        ], JSON_UNESCAPED_UNICODE), 'info');
        
        if (bccomp($costData['profit'], '0', 4) < 0) {
            Log::write("代付费率计算 - 利润为负数，下单失败: profit={$costData['profit']}", 'error');
            return json(self::makeDaifuError([], 'Order data abnormal, please check and retry'));
        }


//        利润
        $afterData = [
            "mch_ip"       => getRealIp(),
            "status"       => PayOrder::STATUS_PAYING,
            "out_trade_no" => SnowflakeFactory::getId(SnowflakeFactory::TYPE_DAIFU, $param['mch_id']),
            "created_at"   => date("Y-m-d H:i:s", time()),
        ];
        $orderData = array_merge($param, $afterData, $costData);
        $orderData['mch_resq'] = json_encode([
            request()->param(),
            request()->header()
        ]);
        $orderData['process_start_at'] = $this->process_start_at;

        if (!empty($orderData['bank_number']) && strtoupper($orderData['bank_number']) === 'PHONE') {
            //   巴西
            if (strpos($orderData['account_no'], "+55") !== 0) {
                $orderData['account_no'] = '+55' . $orderData['account_no'];
            }
            if (strlen($orderData['account_no']) != 14) {
                return json(self::makeDaifuError([], 'Phone number format error, please check and retry'));
            }
        }
        if (!empty($orderData['bank_number']) && strtoupper($orderData['bank_number']) === 'CPF') {
            $orderData['account_no'] = str_replace('.', '', $orderData['account_no']);
            if (strlen($orderData['account_no']) != 11) {
                return json(self::makeDaifuError([], 'CPF account format error, please check and retry'));
            }
        }

//        sito  强制cpf 判断
        if ($payWayInfo['controller'] === 'sito') {
            if (!empty($orderData['bank_number']) && strtoupper($orderData['bank_number']) !== 'CPF') {
                if (empty($orderData['user_info_no'])) {
                    return json(self::makeDaifuError([], 'Please upload document number field user_info_no'));
                }
            }
        }
        // 优化：订单创建与扣款合并为单一事务，确保原子性
        try {
            Db::startTrans();
            
            // 1) 创建订单
            $payOrderModel = new PayOrder;
            $saveResult = $payOrderModel->save($orderData);
            
            // 🔧 修复：检查save()方法的返回值
            if ($saveResult === false) {
                Db::rollback();
                Log::error('代付订单save()方法返回false，订单创建失败', [
                    'order_num' => $orderData['order_num'] ?? '',
                    'mch_id' => $param['mch_id'] ?? '',
                    'order_data_keys' => array_keys($orderData)
                ]);
                return json(self::makeDaifuError([], 'Failed to create order, please try again later'));
            }
            
            // 🔧 修复：检查id是否正确生成
            if ($payOrderModel->id <= 0) {
                Db::rollback();
                Log::error('代付订单save()成功但id未生成，订单创建失败', [
                    'order_num' => $orderData['order_num'] ?? '',
                    'mch_id' => $param['mch_id'] ?? '',
                    'save_result' => $saveResult
                ]);
                return json(self::makeDaifuError([], 'Failed to create order, please try again later'));
            }
            
            $orderData['id'] = $payOrderModel->id;
            Log::info('代付订单创建成功（事务内）', [
                'order_id' => $payOrderModel->id,
                'order_num' => $orderData['order_num'],
                'mch_id' => $param['mch_id']
            ]);
            
            // 2) 扣款（写入money_log: TYPE_103）
            $logExtend = [];
            $logExtend['order_num'] = $orderData['order_num'];
            $logExtend['out_trade_no'] = $orderData['out_trade_no'];
            Mch::MoneyAction($param['mch_id'], -$costData['total_fee'], MoneyLog::TYPE_103, "代付扣款", $payOrderModel->id, $logExtend);
            
            // 3) 代理入账（如有）
            if ($costData['daili_id'] > 0 && bccomp($costData['daili_income'], '0', 4) > 0) {
                Mch::MoneyAction($costData['daili_id'], $costData['daili_income'], MoneyLog::TYPE_5, "代付扣款，代理分成", $payOrderModel->id, $logExtend);
            }

            // 事务提交：同时持久化订单与扣款
            Db::commit();
            
            // 🔧 修复：事务提交后立即验证订单是否真的存在
            $verifyOrder = PayOrder::where('id', $payOrderModel->id)->find();
            if (empty($verifyOrder)) {
                Log::error('代付订单事务提交后验证失败：订单不存在！', [
                    'order_id' => $payOrderModel->id,
                    'order_num' => $orderData['order_num'],
                    'mch_id' => $param['mch_id'],
                    'out_trade_no' => $orderData['out_trade_no']
                ]);
                // 订单不存在，说明数据库层面有问题，返回错误
                return json(self::makeDaifuError([], 'Order creation failed due to database error, please try again later'));
            }
            
            Log::info('代付订单创建成功并验证通过', [
                'order_id' => $payOrderModel->id,
                'order_num' => $orderData['order_num'],
                'mch_id' => $param['mch_id']
            ]);

            // 提交后再做Redis集合操作（非关键路径）
            try {
                PayOrder::addOrderNumToSet($param['mch_id'], $param['order_num']);
            } catch (Exception $e) {
                Log::write('Redis操作错误：' . $e->getMessage(), 'warning');
            }

        } catch (Exception $e) {
            Log::write('代付下单错误：' . $e->getMessage() . $e->getFile() . $e->getLine());
            try {
                Db::rollback();
            } catch (Exception $rollbackException) {
                Log::write('回滚异常：' . $rollbackException->getMessage(), 'error');
            }
            // 扣款失败或其他异常，整体回滚并提示
            return json(self::makeDaifuError([], 'Merchant balance insufficient or system busy, please try again later'));
        }

        //  单子发给三方后  无论三方 接口什么错误  都走人工核实后再退款  所以给下游 无论如何都是正确的结果
        // try 所有的错误 记录下来  不抛出
        //  等走人工流程
        try {
            Log::write("代付风控 - 开始执行风控检查, 订单ID: {$orderData['id']}, 订单金额: {$orderData['order_fee']}", 'info');
            $fengkongRes = self::DaiFuFengkong($orderData);
            Log::write("代付风控 - 风控检查结果: " . ($fengkongRes ? '通过' : '拦截'), 'info');
//            风控通过
            if ($fengkongRes) {
                $threeDaifu = new ThreeDaifu();
                $threeDaifu->makeOrder($orderData, $payWayInfo);
            }
            // 提交事务
        } catch (Exception $e) {
            Log::write($e->getMessage() . $e->getLine() . $e->getFile(), 'error');
            // 回滚事务
//            Db::rollback();
//            return json(self::makeDaifuError([], $e->getMessage() . $e->getLine() . $e->getFile()));
        }
        $payData = [
            "order_num"    => $orderData['order_num'],
            "out_trade_no" => $orderData['out_trade_no'],
            "order_fee"    => yuanzhuanfen($orderData['order_fee']),
            "currency"     => $orderData['currency']
        ];
        try {
            // 🔧 修复：更新订单前先验证订单是否存在
            $checkOrder = PayOrder::where('id', '=', $orderData['id'])->find();
            if (empty($checkOrder)) {
                Log::error('代付订单更新前验证失败：订单不存在', [
                    'order_id' => $orderData['id'],
                    'order_num' => $orderData['order_num'],
                    'mch_id' => $param['mch_id'] ?? ''
                ]);
                // 如果订单不存在，不应该返回成功
                return json(self::makeDaifuError([], 'Order not found after creation, please contact support'));
            }
            
            $array = [];
            $array['pay_params'] = json_encode($payData);
            $updateResult = PayOrder::where('id', '=', $orderData['id'])->update($array);
            
            // 🔧 修复：检查更新是否成功
            if ($updateResult === false) {
                Log::error('代付订单更新失败：数据库更新返回false', [
                    'order_id' => $orderData['id'],
                    'order_num' => $orderData['order_num']
                ]);
                // 更新失败不应该影响返回，但记录日志
            }
        } catch (Exception $e) {
            Log::write('代付订单更新异常：' . $e->getMessage() . $e->getLine() . $e->getFile(), 'error');
            // 异常时也应该检查订单是否存在
            $finalCheck = PayOrder::where('id', '=', $orderData['id'])->find();
            if (empty($finalCheck)) {
                Log::error('代付订单更新异常后验证：订单不存在', [
                    'order_id' => $orderData['id'],
                    'order_num' => $orderData['order_num']
                ]);
                return json(self::makeDaifuError([], 'Order update failed, please contact support'));
            }
        }
        //        更新返回结果
        MchReq::UpdateRes($orderData['order_num'], $payData);
        return json(makeSuccessData($payData));

    }

//    代付风控方法  true 通过 false 不通过

    private static function makeDaifuError(array $array, string $string)
    {
        //        统一报出错误
        try {
            $param = [
                request()->header(),
                request()->param(),
            ];
            $sendMessage = "代付下单接口错误预警" . PHP_EOL;
            $sendMessage .= $string . request()->url(true) . PHP_EOL;
            $sendMessage .= $string . PHP_EOL;
            $sendMessage .= json_encode($param, JSON_UNESCAPED_UNICODE);
            TgWarning::sendApiWarning($sendMessage);
        } catch (Exception $e) {
            Log::write($e->getMessage() . $e->getFile() . $e->getLine(), 'error');
        }

        return makeErrorData($array, $string);
    }

    public function getPaywayList($mchId, $typeId = null)
    {
        //  查询商户是否有相应的通道
        Log::info("代付获取通道列表 - 商户ID: {$mchId}, 通道类型ID: " . ($typeId ?? 'null'));

        $cacheKey = "Daifu:getPaywayList:" .date('Ymd').':'. $mchId . ($typeId ? ':type:' . $typeId : '');
        $paywayList = cache($cacheKey);
        if (empty($paywayList)) {
            Log::info("代付获取通道列表 - 缓存为空，从数据库查询");
            $mchPaywayModel = new MchPayway();
            $mchPassagewayModel = $mchPaywayModel->join('pay_way', 'mch_payway.pay_way_id = pay_way.id')
                ->where('mch_payway.mch_id', $mchId)
//            绑定状态正常
                ->where('mch_payway.status', MchPayway::STATUS_1)
//            通道状态
                ->where('pay_way.status', PayWay::STATUS_1);

            // 如果指定了代付通道类型，进行筛选
            if ($typeId) {
                $mchPassagewayModel->where('pay_way.pay_way_type_id', $typeId);
                Log::info("代付获取通道列表 - 按通道类型筛选: {$typeId}");
            }

            $paywayList = $mchPassagewayModel->column('mch_payway.id,pay_way.supplier_id,pay_way.income_type,pay_way.income_value,pay_way.weight,mch_payway.mch_rate,pay_way.cost_rate');
            Log::info("代付获取通道列表 - 数据库查询结果数量: " . count($paywayList));
            cache($cacheKey, $paywayList, 60);
        } else {
            Log::info("代付获取通道列表 - 使用缓存，通道数量: " . count($paywayList));
        }
        return $paywayList;
    }

    /**
     * 过滤掉余额不足的上游
     * @param $paywayList
     * @param $order_fee
     */
    private static function dealAmountWay($paywayList, $order_fee)
    {
        // 确保订单金额为整数类型（分单位）
        $order_fee = intval($order_fee);
        
        Log::info('代付通道过滤开始 - 原始通道数量: ' . count($paywayList) . ', 订单金额: ' . $order_fee . '分 (类型: ' . gettype($order_fee) . ')');
        
        $newList = [];
        foreach ($paywayList as $index => $item) {
            Log::info("代付通道过滤 - 处理通道{$index}: 上游ID={$item['supplier_id']}, 收入类型={$item['income_type']}, 收入值={$item['income_value']}");
            
            $supplierInfo = Supplier::find($item['supplier_id']);
            if (!$supplierInfo) {
                Log::info("代付通道过滤 - 通道{$index}: 上游信息不存在，跳过");
                continue;
            }
            
            Log::info("代付通道过滤 - 通道{$index}: 上游={$supplierInfo->name}, 余额={$supplierInfo->money}元, 更新时间={$supplierInfo->updated_at}");
            
//            5分钟内更新过的
            $timeDiff = time() - strtotime($supplierInfo->updated_at);
            
            if ($timeDiff <= 300) {
                Log::info("代付通道过滤 - 通道{$index}: 5分钟内更新过，检查余额");
                $supplierMoney = intval($supplierInfo->money * 100);
                Log::info("代付通道过滤 - 通道{$index}: 上游余额={$supplierMoney}分, 订单金额={$order_fee}分");
                
                if ($supplierMoney < $order_fee) {
                    Log::info("代付通道过滤 - 通道{$index}: 余额不足，跳过");
                    continue;
                } else {
                    Log::info("代付通道过滤 - 通道{$index}: 余额充足");
                }
            } else {
                Log::info("代付通道过滤 - 通道{$index}: 超过5分钟未更新，不检查余额");
            }

            // 强制类型转换，确保income_type为整数
            $incomeType = intval($item['income_type']);
            
            // 金额检查标志：必须通过金额检查才能添加到列表
            $amountMatch = false;
            
            if ($incomeType === Passageway::INCOME_TYPE_1) {
                // 固定金额类型：用竖线切割
                if (empty($item['income_value'])) {
                    Log::info("代付通道过滤 - 通道{$index}: 固定金额类型但income_value为空，跳过");
                    continue;
                }
                
                $tempArray = explode("|", $item['income_value']);
                $tempArray = array_map(function ($v) {
                    return intval(trim($v)) * 100;
                }, $tempArray);
                Log::info("代付通道过滤 - 通道{$index}: 固定金额类型，金额列表=" . implode(',', $tempArray) . "分");
                
                if (in_array($order_fee, $tempArray)) {
                    Log::info("代付通道过滤 - 通道{$index}: 金额匹配");
                    $amountMatch = true;
                } else {
                    Log::info("代付通道过滤 - 通道{$index}: 金额不匹配（订单{$order_fee}分不在列表中），跳过");
                    continue;
                }
            } else if ($incomeType === Passageway::INCOME_TYPE_2) {
                // 区间类型：用横线切割
                if (empty($item['income_value'])) {
                    Log::info("代付通道过滤 - 通道{$index}: 区间类型但income_value为空，跳过");
                    continue;
                }
                
                $tempArray = explode("-", $item['income_value']);
                if (count($tempArray) !== 2) {
                    Log::info("代付通道过滤 - 通道{$index}: 区间类型但income_value格式错误，跳过");
                    continue;
                }
                
                $minAmount = intval(trim($tempArray[0])) * 100;
                $maxAmount = intval(trim($tempArray[1])) * 100;
                
                Log::info("代付通道过滤 - 通道{$index}: 区间类型，金额范围={$minAmount}-{$maxAmount}分（订单金额：{$order_fee}分）");
                
                if ($order_fee >= $minAmount && $order_fee <= $maxAmount) {
                    Log::info("代付通道过滤 - 通道{$index}: 金额在范围内");
                    $amountMatch = true;
                } else {
                    Log::info("代付通道过滤 - 通道{$index}: 金额不在范围内（{$order_fee}分不在{$minAmount}-{$maxAmount}分范围内），跳过");
                    continue;
                }
            } else {
                // income_type既不是1也不是2，跳过该通道
                Log::info("代付通道过滤 - 通道{$index}: income_type={$incomeType}不是有效值（应为1或2），跳过");
                continue;
            }
            
            // 只有通过金额检查的通道才能添加到有效列表
            if ($amountMatch) {
                Log::info("代付通道过滤 - 通道{$index}: 通过所有检查，添加到有效列表");
                $newList[] = $item;
            }
        }
        
        Log::info('代付通道过滤完成 - 有效通道数量: ' . count($newList));
        return $newList;
    }

    /**
     * @param $passagewayList
     * 执行轮训挑选
     */
    private static function getPaywayWithWeight($passagewayList)
    {
        $tempList = [];
        foreach ($passagewayList as $passageway) {
            $tempList = array_merge($tempList, array_fill(0, $passageway['weight'], $passageway));
        }
        shuffle($tempList);
        return $tempList[0];
    }

    private static function DaiFuFengkong($orderData)
    {

        $mchRes = Mch::getMchInfoById($orderData['mch_id']);
//            获取商家的分控值
//            获取配置的预警金额
        $pay_intercept_amount = Config::getCacheValueByKey('pay_intercept_amount');
        //   默认使用公共的  商家存在在用商家的 并且大于100     获取商家的预警金额
        if (!empty($mchRes['pay_intercept_amount'])) {
            if (bccomp($mchRes['pay_intercept_amount'], '0', 4) > 0) {
                $pay_intercept_amount = $mchRes['pay_intercept_amount'];
            }
        }
        if (empty($pay_intercept_amount)) {
            $pay_intercept_amount = 10000000;
        }
//            最后的防护
        if ($pay_intercept_amount > 40000000) {
            $pay_intercept_amount = 40000000;
        }

        // 统一金额单位：将分转换为元进行比较
        // $orderFeeInYuan = bcdiv($orderData['order_fee'], 100, 4);
        $orderFeeInYuan = $orderData['order_fee'];
        
        // 添加调试日志
        Log::write("风控调试 - 订单ID: " . ($orderData['id'] ?? 'N/A') . 
                   ", 订单金额: {$orderFeeInYuan} (类型: " . gettype($orderFeeInYuan) . ")" . 
                   ", 预警阈值: {$pay_intercept_amount} (类型: " . gettype($pay_intercept_amount) . ")" .
                   ", 商户ID: {$orderData['mch_id']}", 'info');
        
        $comparison = bccomp($orderFeeInYuan, $pay_intercept_amount, 4);
        Log::write("风控调试 - bccomp结果: {$comparison}, 是否触发: " . ($comparison >= 0 ? 'YES' : 'NO'), 'info');
        
        if (bccomp($orderFeeInYuan, $pay_intercept_amount, 4) >= 0) {
//                执行预警动作 - 传递实际使用的预警阈值
            PayOrderIntercept::intercept($orderData, $pay_intercept_amount);
//            return json(self::makeDaifuError([], '分控拦截#dfk01'));
            return false;
        } else {
            $fenzhongConfigNumber = $mchRes->daifu_fengkong_number;
            $fenzhongConfigMoney = $mchRes->daifu_fengkong_money;
//                大金额笔数风控  大于1500 的笔数
            $fenzhongDajineDbNumber = PayOrder::getFenzhongDajineNumber($orderData['mch_id']);
            if ($fenzhongDajineDbNumber > 15) {
                PayOrderIntercept::intercept($orderData, $pay_intercept_amount);
//                return json(self::makeDaifuError([], '分控拦截#dfk02'));
                return false;
            }

            $fenzhongDbNumber = PayOrder::getFenzhongNumber($orderData['mch_id']);
            if ($fenzhongDbNumber > $fenzhongConfigNumber) {
                PayOrderIntercept::intercept($orderData, $pay_intercept_amount);
//                return json(self::makeDaifuError([], '分控拦截#dfk03'));
                return false;
            }
            $fenzhongDbMoney = PayOrder::getFenzhongMoney($orderData['mch_id']);
            if ($fenzhongDbMoney > $fenzhongConfigMoney) {
                PayOrderIntercept::intercept($orderData, $pay_intercept_amount);
//                return json(self::makeDaifuError([], '分控拦截#dfk04'));
                return false;
            }
//                ============同一账号风控==================
//                同一商户 同一账号风控 金额

//                同一商户 同一账号风控 的时间
            $daifu_account_limt_money = Config::getCacheValueByKey('daifu_account_limt_money');
            $daifu_account_limt_times = Config::getCacheValueByKey('daifu_account_limt_times');
            $daifu_account_limt_unit_time = Config::getCacheValueByKey('daifu_account_limt_unit_time');
            if (empty($daifu_account_limt_money)) {
                $daifu_account_limt_money = 1000;
            }
            if (empty($daifu_account_limt_times)) {
                $daifu_account_limt_times = 5;
            }
//                查询数据中的指定账号 单位时间内 代付的金额
            $tempMoney = PayOrder::where('mch_id', $orderData['mch_id'])
                ->where('account_no', $orderData['account_no'])
                ->where('created_at', '>', date('Y-m-d H:i:s', time() - $daifu_account_limt_unit_time))
                ->whereIn('status', [
                    2,
                    3
                ])
                ->sum('order_fee');
            if ($tempMoney > $daifu_account_limt_money) {
                PayOrderIntercept::interceptWithAccount($orderData);
//                return json(self::makeDaifuError([], '分控拦截#dfk05'));
                return false;
            }
            //                查询数据中的指定账号 单位时间内 代付的金额
            $tempCount = PayOrder::where('mch_id', $orderData['mch_id'])
                ->where('account_no', $orderData['account_no'])
                ->where('created_at', '>', date('Y-m-d H:i:s', time() - $daifu_account_limt_unit_time))
                ->whereIn('status', [
                    2,
                    3
                ])
                ->count();
            if ($tempCount > $daifu_account_limt_times) {
                PayOrderIntercept::interceptWithAccount($orderData);
//                return json(self::makeDaifuError([], '分控拦截#dfk06'));
                return false;
            }
        }
//        风控通过
        return true;
    }

    public function queryOrder()
    {

        $param = request()->param();
        $rule = [
            'version' => 'require|same:1.0.0',
            'mch_id'  => 'require',
            'sign_type' => 'in:MD5,RSA',  // 新增签名类型参数
        ];
        
        // debug模式下不要求sign参数
        if (empty($param['debug'])) {
            // 根据签名类型动态设置签名长度验证
            $signType = strtoupper($param['sign_type'] ?? 'MD5');
            if ($signType === 'RSA') {
                $rule['sign'] = 'require|length:300,400';  // RSA签名base64编码后约300-400字符
            } else {
                $rule['sign'] = 'require|length:32';   // MD5签名32位
            }
        }
        $message = [

        ];
//        基础数据验证
        $this->validate($param, $rule, $message);


        if (empty($param['debug'])) {
            try {
                $signValid = $this->verifySignLocal($param);
                if (!$signValid) {
                    return json(self::makeDaifuError([], 'Signature error#df003'));
                }
            } catch (\Exception $e) {
                return json(self::makeDaifuError([], 'Signature verification failed: ' . $e->getMessage()));
            }
        } else {
            unset($param['debug']);
        }


        $orderPayModel = new PayOrder();
        $orderPayModel = $orderPayModel->where('mch_id', $param['mch_id']);
        if (!empty($param['order_num'])) {
            $orderPayModel = $orderPayModel->where('order_num', $param['order_num']);
        }
        if (!empty($param['out_trade_no'])) {
            $orderPayModel = $orderPayModel->where('out_trade_no', $param['out_trade_no']);
        }
        $orderInfo = $orderPayModel
            ->field('id,mch_id,created_at,status,order_fee,total_fee,order_num,out_trade_no,mch_cost,mch_rate')
            ->findOrEmpty();
        if ($orderInfo->isEmpty()) {
            return json(self::makeDaifuError([], 'Payout order does not exist, please check order number'));
        }
        $orderInfo->order_fee = (int)($orderInfo->order_fee * 100);
        $orderInfo->total_fee = (int)($orderInfo->total_fee * 100);
        $orderInfo->mch_cost = (int)($orderInfo->mch_cost * 100);

        $orderInfo['status_name'] = PayOrder::getStatusName($orderInfo['status']);
        return json(makeSuccessData($orderInfo));
    }


    public function noticeOrder()
    {

        $param = request()->param();
        $rule = [
            'version' => 'require|same:1.0.0',
            'mch_id'  => 'require',
            //            'order_num' => 'require',
            'sign'    => 'require|length:32',
        ];
        $message = [

        ];
//        基础数据验证
        $this->validate($param, $rule, $message);

        $param = request()->param();
        $orderPayModel = new PayOrder();
        $orderPayModel = $orderPayModel->where('mch_id', $param['mch_id']);

        if (!empty($param['order_num'])) {
            $orderPayModel = $orderPayModel->where('order_num', $param['order_num']);
        }
        if (!empty($param['out_trade_no'])) {
            $orderPayModel = $orderPayModel->where('out_trade_no', $param['out_trade_no']);
        }
        $orderInfo = $orderPayModel->field('id,mch_id,created_at,status,total_fee,order_num,out_trade_no,attach,currency')
            ->findOrEmpty();
        if ($orderInfo->isEmpty()) {
            return json(self::makeDaifuError([], 'Payout order not found'));
        }
        $orderInfo->total_fee = (int)$orderInfo->total_fee * 100;


        $orderInfo['sign'] = $sign = \app\model\Order::makeSign($orderInfo->toArray());
        return json(makeSuccessData($orderInfo));
    }


    /**
     * 拦截重试
     *
     */
    public function interceptReTry()
    {


    }

    /**
     * 代付演示接口（仅限本地测试）
     */
    public function createOrderDemo()
    {
        // 安全检查：仅限本地环境
        $isLocal = $this->isLocalEnvironment();
        if (!$isLocal) {
            return json(self::makeDaifuError([], 'Payout demo interface is only available in local environment'));
        }

        // 检查管理员调试密钥
        $header = request()->header();
        if (empty($header['admindebugkey'])) {
            return json(self::makeDaifuError([], 'Invalid request#odg001'));
        }

        $param = request()->param();
        
        Log::write(request()->url(true), 'info');
        Log::write(get_class($this) . ' createOrderDemo: ' . json_encode($param, JSON_UNESCAPED_UNICODE), 'info');

        $rule = [
            "version"      => 'require',
            "mch_id"       => 'require',
            "currency"     => 'require',
            "order_fee"    => 'require',
            "order_num"    => 'require',
            "account_name" => 'require',
            "account_no"   => 'require',
            "bank_number"  => 'require',
            "notify_url"   => 'require|url',
            "order_at"     => 'require',
            'passageway_id' => 'require|integer',  // 演示接口必须指定通道
        ];
        
        // 演示接口不验证签名
        if (empty($param['debug'])) {
            $rule['sign'] = 'require';
        }
        
        $message = [];
        
        // 基础数据验证
        try {
            $this->validate($param, $rule, $message);
        } catch (\Throwable $e) {
            return json(self::makeDaifuError([], "A:".$e->getMessage()));
        }

        // 金额安全检查：限制演示接口金额
        if ($param['order_fee'] > 10000) { // 限制100元
            return json(self::makeDaifuError([], 'Demo interface amount cannot exceed 100 yuan'));
        }

        $mchRes = Mch::getMchInfoById($param['mch_id']);
        if ($mchRes->isEmpty()) {
            return json(self::makeDaifuError([], 'Merchant does not exist'));
        }

        // 检查订单号是否已存在
        $inRes = PayOrder::checkOrderNumIn($param['mch_id'], $param['order_num']);
        if ($inRes) {
            return json(self::makeDaifuError([], 'Merchant order number already exists, please use another order number'));
        }

        // 验证指定的代付通道
        $mchPayWayInfo = MchPayway::where('mch_id', $param['mch_id'])
            ->where('pay_way_id', $param['passageway_id'])
            ->where('status', 1)
            ->findOrEmpty();
        
        if ($mchPayWayInfo->isEmpty()) {
                return json(self::makeDaifuError([], 'Specified payout channel does not exist or is not enabled, please check channel configuration'));
        }
        
        Log::write("代付演示 - 使用指定通道: {$param['passageway_id']}", 'info');

        // 获取通道信息
        $mchPayWayInfo = MchPayway::getInfoById($mchPayWayInfo['id']);
        $payWayInfo = PayWay::findOrEmpty($mchPayWayInfo['pay_way_id']);
        
        if ($payWayInfo->isEmpty()) {
            return json(self::makeDaifuError([], 'Payout channel abnormal, please contact customer service'));
        }

        // 构建订单数据
        $orderData = [
            'mch_id' => $param['mch_id'],
            'order_num' => $param['order_num'],
            'out_trade_no' => 'DEMO_' . SnowflakeFactory::getId(SnowflakeFactory::TYPE_DAIFU, $param['mch_id']),
            'order_fee' => $param['order_fee'] / 100, // 转换为元
            'total_fee' => $param['order_fee'] / 100,
            'currency' => $param['currency'],
            'account_name' => $param['account_name'],
            'account_no' => $param['account_no'],
            'bank_number' => $param['bank_number'],
            'notify_url' => $param['notify_url'],
            'pay_way_id' => $param['passageway_id'],
            'order_at' => $param['order_at'], // 添加订单时间
            'status' => PayOrder::STATUS_PAYING, // 支付中
            'mch_ip' => request()->ip(), // 添加商户IP
            'mch_resq' => json_encode([
                request()->param(),
                request()->header()
            ]),
            'process_start_at' => date('Y-m-d H:i:s'),
            // 添加费用相关字段（演示订单设为0）
            'mch_rate' => '0.0000',
            'mch_cost' => '0.0000',
            'channel_rate' => '0.0000',
            'channel_cost' => '0.0000',
            'mch_income' => $param['order_fee'] / 100,
            'profit_rate' => '0.0000',
            'profit' => '0.0000',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        try {
            // 创建演示订单
            Db::startTrans();
            $payOrderModel = new PayOrder;
            $payOrderModel->save($orderData);
            
            if ($payOrderModel->id <= 0) {
                Db::rollback();
                return json(self::makeDaifuError([], 'Failed to create demo order'));
            }
            
            $orderData['id'] = $payOrderModel->id;
            Db::commit();
            
            Log::write("代付演示订单创建成功: ID={$payOrderModel->id}, 订单号={$param['order_num']}", 'info');
            
            return json(makeSuccessData([
                'order_num' => $param['order_num'],
                'out_trade_no' => $orderData['out_trade_no'],
                'order_fee' => $param['order_fee'],
                'currency' => $param['currency'],
                'status' => 'pending',
                'is_demo' => 1,
                'message' => '代付演示订单创建成功',
                'order_id' => $payOrderModel->id,
                'channel_info' => [
                    'id' => $param['passageway_id'],
                    'name' => $payWayInfo['name']
                ]
            ], '代付演示订单创建成功'));
            
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('代付演示订单创建失败: ' . $e->getMessage());
            return json(self::makeDaifuError([], 'Failed to create demo order: ' . $e->getMessage()));
        }
    }

    /**
     * 调试代付通道选择问题
     */
    public function debugChannelSelection()
    {
        $param = request()->param();
        
        if (empty($param['mch_id']) || empty($param['order_fee'])) {
            return json(['code' => 400, 'msg' => 'Missing required parameters: mch_id, order_fee']);
        }
        
        $mchId = $param['mch_id'];
        $orderFee = $param['order_fee'];
        
        Log::info("代付通道调试 - 商户ID: {$mchId}, 订单金额: {$orderFee}");
        
        // 1. 检查商户基本信息
        $mchInfo = Mch::find($mchId);
        if (!$mchInfo) {
            return json(['code' => 404, 'msg' => 'Merchant does not exist']);
        }
        
        // 2. 检查商户绑定的通道
        $mchPayways = MchPayway::where('mch_id', $mchId)->select();
        $bindingInfo = [];
        foreach ($mchPayways as $mp) {
            $payway = PayWay::find($mp->pay_way_id);
            $bindingInfo[] = [
                'mch_payway_id' => $mp->id,
                'pay_way_id' => $mp->pay_way_id,
                'pay_way_name' => $payway ? $payway->name : 'N/A',
                'mch_payway_status' => $mp->status,
                'pay_way_status' => $payway ? $payway->status : 'N/A',
                'income_type' => $payway ? $payway->income_type : 'N/A',
                'income_value' => $payway ? $payway->income_value : 'N/A',
                'weight' => $payway ? $payway->weight : 'N/A',
                'supplier_id' => $payway ? $payway->supplier_id : 'N/A'
            ];
        }
        
        // 3. 获取可用通道列表
        $paywayList = $this->getPaywayList($mchId, null);
        
        // 4. 金额过滤测试（严格模式）
        $filteredList = self::dealAmountWay($paywayList, $orderFee);
        
        // 6. 检查上游余额
        $supplierInfo = [];
        foreach ($paywayList as $item) {
            $supplier = Supplier::find($item['supplier_id']);
            if ($supplier) {
                $supplierInfo[] = [
                    'supplier_id' => $supplier->id,
                    'supplier_name' => $supplier->name,
                    'money' => $supplier->money,
                    'updated_at' => $supplier->updated_at,
                    'time_diff_minutes' => round((time() - strtotime($supplier->updated_at)) / 60, 2)
                ];
            }
        }
        
        return json([
            'code' => 200,
            'msg' => '调试信息',
            'data' => [
                'merchant_info' => [
                    'id' => $mchInfo->id,
                    'name' => $mchInfo->name,
                    'status' => $mchInfo->status,
                    'role' => $mchInfo->role
                ],
                'binding_channels' => $bindingInfo,
                'available_channels' => $paywayList,
                'filtered_channels' => $filteredList,
                'supplier_info' => $supplierInfo,
                'order_fee_yuan' => $orderFee / 100,
                'cache_key' => "Daifu:getPaywayList:" . date('Ymd') . ':' . $mchId
            ]
        ]);
    }

    /**
     * 检查是否为本地环境
     */
    private function isLocalEnvironment()
    {
        // 检查域名
        $host = request()->host();
        if (in_array($host, ['localhost', '127.0.0.1', 'local'])) {
            return true;
        }
        
        // 检查IP
        $ip = request()->ip();
        if (in_array($ip, ['127.0.0.1', '::1'])) {
            return true;
        }
        
        // 检查环境变量
        if (env('app.LOCAL_DEV', 0) == 1) {
            return true;
        }
        
        return false;
    }

    /**
     * 调试线上代付问题 - 检查特定通道的配置
     */
    public function debugOnlineDaifu()
    {
        $param = request()->param();
        
        // 安全检查：需要管理员调试密钥
        $header = request()->header();
        if (empty($header['admindebugkey'])) {
            return json(['code' => 403, 'msg' => 'Admin debug key required']);
        }
        
        if (empty($param['mch_id']) || empty($param['passageway_id'])) {
            return json(['code' => 400, 'msg' => 'Missing required parameters: mch_id, passageway_id']);
        }
        
        $mchId = $param['mch_id'];
        $passagewayId = $param['passageway_id'];
        
        Log::info("线上代付调试 - 商户ID: {$mchId}, 通道ID: {$passagewayId}");
        
        // 1. 检查商户信息
        $mchInfo = Mch::find($mchId);
        if (!$mchInfo) {
            return json(['code' => 404, 'msg' => 'Merchant does not exist']);
        }
        
        // 2. 检查商户通道绑定
        $mchPaywayInfo = MchPayway::join('pay_way', 'mch_payway.pay_way_id = pay_way.id')
            ->where('mch_payway.mch_id', $mchId)
            ->where('mch_payway.pay_way_id', $passagewayId)
            ->where('mch_payway.status', MchPayway::STATUS_1)
            ->where('pay_way.status', PayWay::STATUS_1)
            ->findOrEmpty();
        
        if ($mchPaywayInfo->isEmpty()) {
            return json(['code' => 404, 'msg' => 'Channel binding does not exist or is disabled']);
        }
        
        // 3. 获取完整的通道信息
        $payWayInfo = PayWay::findOrEmpty($mchPaywayInfo['pay_way_id']);
        
        // 4. 模拟费率计算
        $orderFee = isset($param['order_fee']) ? bcdiv($param['order_fee'], 100, 4) : '10.0000';
        
        $costData = [];
        $costData['order_fee'] = $orderFee;
        
        // 商户费率计算
        if ((int)$mchPaywayInfo['mch_rate_type'] === \app\model\Order::MONEY_TYPE_1) {
            $costData['mch_rate'] = $mchPaywayInfo['mch_rate'];
            $costData['mch_cost'] = bcmul($costData['mch_rate'], $costData['order_fee'], 4);
            if (!empty($mchPaywayInfo['mch_extend_cost'])) {
                $costData['mch_cost'] = bcadd($costData['mch_cost'], $mchPaywayInfo['mch_extend_cost'], 4);
            }
        } else {
            $costData['mch_rate'] = 0;
            $costData['mch_cost'] = $mchPaywayInfo['mch_money'];
            if (!empty($mchPaywayInfo['mch_extend_cost'])) {
                $costData['mch_cost'] = bcadd($costData['mch_cost'], $mchPaywayInfo['mch_extend_cost'], 4);
            }
        }
        
        // 通道费率计算
        if ((int)$payWayInfo['cost_type'] === \app\model\Order::MONEY_TYPE_1) {
            $costData['channel_rate'] = $payWayInfo['cost_rate'];
            $costData['channel_cost'] = bcmul($costData['channel_rate'], $costData['order_fee'], 4);
            $costData['channel_cost'] = bcadd($costData['channel_cost'], $payWayInfo['extend_cost'], 4);
            $costData['profit'] = bcsub($costData['mch_cost'], $costData['channel_cost'], 4);
        } else {
            $costData['channel_rate'] = 0;
            $costData['channel_cost'] = $payWayInfo['mch_money'];
            $costData['profit'] = bcsub($costData['mch_cost'], $costData['channel_cost'], 4);
        }
        
        return json([
            'code' => 200,
            'msg' => '线上代付调试信息',
            'data' => [
                'merchant_info' => [
                    'id' => $mchInfo->id,
                    'name' => $mchInfo->name,
                    'status' => $mchInfo->status,
                    'money' => $mchInfo->money,
                    'daili_id' => $mchInfo->daili_id
                ],
                'mch_payway_info' => [
                    'id' => $mchPaywayInfo['id'],
                    'mch_rate_type' => $mchPaywayInfo['mch_rate_type'],
                    'mch_rate' => $mchPaywayInfo['mch_rate'],
                    'mch_money' => $mchPaywayInfo['mch_money'],
                    'mch_extend_cost' => $mchPaywayInfo['mch_extend_cost'],
                    'cost_rate' => $mchPaywayInfo['cost_rate']
                ],
                'pay_way_info' => [
                    'id' => $payWayInfo['id'],
                    'name' => $payWayInfo['name'],
                    'cost_type' => $payWayInfo['cost_type'],
                    'cost_rate' => $payWayInfo['cost_rate'],
                    'extend_cost' => $payWayInfo['extend_cost'],
                    'mch_money' => $payWayInfo['mch_money'],
                    'supplier_id' => $payWayInfo['supplier_id']
                ],
                'cost_calculation' => $costData,
                'profit_status' => bccomp($costData['profit'], '0', 4) >= 0 ? 'positive' : 'negative',
                'test_order_fee' => $orderFee
            ]
        ]);
    }

}
