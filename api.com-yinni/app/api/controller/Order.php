<?php

namespace app\api\controller;

use app\api\logic\ThreeOrder;
use app\factory\SnowflakeFactory;
use app\job\OrderUpDate;
use app\model\AdminActionLog;
use app\model\Mch;
use app\model\MchPassageway;
use app\model\OrderNotice;
use app\model\Passageway;
use app\model\PassagewayDev;
use app\model\PassagewayType;
use app\supplier\logic\TgWarning;
use Cassandra\Exception\ValidationException;
use Exception;
use Godruoyi\Snowflake\Snowflake;
use GuzzleHttp\Client;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Cache;
use think\facade\Db;
use think\facade\Log;
use think\facade\Queue;
use think\response\Json;

class Order extends MchBase
{
    /**
     * 后台模拟下单
     * @return Json
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function createPayOrderForDemo()
    {


        $orderModel = new \app\model\Order();

        $snowflake = new Snowflake;
        $header = request()->header();
        $param = request()->param();
        if (empty($header['admindebugkey'])) {
            return json(self::makeDaifuError([], 'Invalid request#odg001'));
        }

        Log::write(request()->url(true), 'info');
        Log::write(get_class($this) . json_encode($param, JSON_UNESCAPED_UNICODE), 'info');

        $rule = [
            'version'          => 'require|same:1.0.0',
            'mch_id'           => 'require',
            //            'app_id'  =>  'require',
            //        通道类型id
            'type_id'          => 'require',
            'currency'         => 'require|same:RMB',  // 当前系统只支持人民币
            'order_num'        => 'require',
            'total_fee'        => 'require|integer|egt:1',
            'spbill_create_ip' => 'ip',
            'notify_url'       => 'require|url',
            'return_url'       => 'require|url',
            'subject'          => 'require',
            'order_at'         => 'require',
            //            后台测试下单 必须制定通道
            'passageway_id'    => 'require',
        ];
        
        // debug模式下不要求sign参数
        if (empty($param['debug'])) {
            $rule['sign'] = 'require|length:32';
        }
        
        // 临时调试 - 检查货币验证
        Log::write('Currency validation debug: ' . json_encode([
            'currency' => $param['currency'],
            'rule' => $rule['currency'],
            'param' => $param
        ]), 'debug');
        $message = [];
        $param['user_info_type'] = 'CPF';
        $param['user_info_no'] = '09141062957';
        $param['user_info_name'] = 'Kim zhang';
//        基础数据验证
        $this->validate($param, $rule, $message);

        $passagewayInfo = (new Passageway())->where('id', '=', $param['passageway_id'])
            ->find();

        // 测试接口不检查通道状态，允许测试未开启的通道
        if (!$passagewayInfo) {
            return json(self::makeDaifuError([], 'Channel does not exist#od012'));
        }

//        获取开发配置 - 使用缓存
        $passageWayDevConfig = Cache::get("PassagewayDev:" . $param['passageway_id']);
        if (!$passageWayDevConfig) {
            $passageWayDevConfig = PassagewayDev::where('passageway_id', '=', $param['passageway_id'])
                ->findOrEmpty();
            Cache::set("PassagewayDev:" . $param['passageway_id'], $passageWayDevConfig, 300);
        }

        if ($passageWayDevConfig->isEmpty()) {
            return json(self::makeDaifuError([], 'Channel configuration error, please contact customer service#od007'));
        }

        if (empty($passageWayDevConfig['controller'])) {
            return json(self::makeDaifuError([], 'Channel configuration error, please contact customer service#od0011'));
        }

        if ($passagewayInfo['cost_rate'] <= 0) {
            return json(self::makeDaifuError([], 'Channel configuration error, please contact customer service#od008'));
        }

        if ($passagewayInfo['income_type'] === Passageway::INCOME_TYPE_1) {
//            用竖线切割
            $tempArray = explode("|", $passagewayInfo['income_value']);
            $tempArray = array_map(function ($v) {
                return intval($v) * 100;
            }, $tempArray);
            if (!in_array($param['total_fee'], $tempArray)) {
                return json(self::makeDaifuError([], 'Order amount does not match channel amount#od009'));
            }
        }
        if ($passagewayInfo['income_type'] === Passageway::INCOME_TYPE_2) {
            $tempArray = explode("-", $passagewayInfo['income_value']);
            $tempArray = array_map(function ($v) {
                return intval($v) * 100;
            }, $tempArray);
            if (!($param['total_fee'] >= $tempArray[0]) && ($param['total_fee'] <= $tempArray[1])) {
                return json(self::makeDaifuError([], 'Order amount does not match channel amount#od0091'));
            }
        }
        //        单号重复验证
        $orderInfo = $orderModel->where('mch_id', $param['mch_id'])
            ->where('order_num', $param['order_num'])
            ->findOrEmpty();
        if (!$orderInfo->isEmpty()) {
            return json(self::makeDaifuError([], 'Merchant order number already exists#od010'));
        }
        $costData = [];
        $costData['passageway_id'] = $passagewayInfo['id'];
        $costData['passageway_type_id'] = $passagewayInfo['type_id'];
        $costData['total_fee'] = bcdiv($param['total_fee'], 100, 4);

//        通道费率
        $costData['channel_rate'] = $passagewayInfo['cost_rate'];
        $costData['channel_cost'] = bcmul($passagewayInfo['cost_rate'], $costData['total_fee'], 4);


//        获取商户通道绑定配置
        $mchPassagewayInfo = MchPassageway::where('mch_id', $param['mch_id'])
            ->where('passageway_id', $passagewayInfo['id'])
            ->findOrEmpty();
        
        if (!$mchPassagewayInfo->isEmpty()) {
            $mchPassagewayInfo = $mchPassagewayInfo->toArray();
        } else {
            $mchPassagewayInfo = null;
        }
        
        // 添加费率配置调试日志
        Log::info('测试接口费率配置调试 - 通道ID: ' . $passagewayInfo['id'] . ', 商户ID: ' . $param['mch_id']);
        Log::info('测试接口费率配置调试 - 完整配置: ' . json_encode($mchPassagewayInfo, JSON_UNESCAPED_UNICODE));
        
        // 检查商户通道绑定配置是否存在
        if (!$mchPassagewayInfo) {
            Log::error('测试接口费率配置错误 - 未找到商户通道绑定配置，通道ID: ' . $passagewayInfo['id'] . ', 商户ID: ' . $param['mch_id']);
            return json(self::makeDaifuError([], 'Merchant channel configuration error, please contact customer service#od013'));
        }
        
        Log::info('测试接口费率配置调试 - 费率类型: ' . ($mchPassagewayInfo['mch_rate_type'] ?? 'null'));
        Log::info('测试接口费率配置调试 - 商户费率: ' . ($mchPassagewayInfo['mch_rate'] ?? 'null'));
        
        // 根据费率类型计算费用
        if ((int)$mchPassagewayInfo['mch_rate_type'] === \app\model\Order::MONEY_TYPE_1) {
            // 按金额收费
            $costData['mch_rate'] = $mchPassagewayInfo['mch_rate'];
            $costData['mch_cost'] = bcmul($costData['mch_rate'], $costData['total_fee'], 4);
            Log::info('测试接口费率计算 - 按金额收费: 费率=' . $costData['mch_rate'] . ', 费用=' . $costData['mch_cost']);
        } else {
            // 按笔收费
            $costData['mch_rate'] = 0;
            $costData['mch_cost'] = $mchPassagewayInfo['mch_money'] ?? 0;
            Log::info('测试接口费率计算 - 按笔收费: 费用=' . $costData['mch_cost']);
        }
        
//        商家入账金额 总金额  减去商户费用
        $costData['mch_income'] = bcsub($costData['total_fee'], $costData['mch_cost'], 4);

//        利润率  商户费率 减去 通道费率
        $costData['profit_rate'] = bcsub($costData['mch_rate'], $passagewayInfo['cost_rate'], 4);
//        商户手续费 - 通道手续费
        $costData['profit'] = bcsub($costData['mch_cost'], $costData['channel_cost'], 4);
//        利润
        $afterData = [
            "mch_ip"       => getRealIp(),
            "status"       => \app\model\Order::STATUS_PAYING,
            "out_trade_no" => SnowflakeFactory::getId(SnowflakeFactory::TYPE_DAISHOU, $param['mch_id']),
            "created_at"   => date("Y-m-d H:i:s", time()),
        ];


        $orderData = array_merge($param, $afterData, $costData);
        
        // 记录商户请求数据
        $orderData['mch_resq'] = json_encode([
            request()->param(),
            request()->header()
        ]);
        
        $orderModel->save($orderData);
        try {
            $orderData['id'] = $orderModel->id;
            $threeOrderL = new ThreeOrder();
            $payData = $threeOrderL->makeOrder($orderData, $passageWayDevConfig);

            \app\model\Order::updatePayParams($orderData['id'], $payData);

            $redisOrderData = \app\model\Order::getDataFromRedis($orderData['id']);
            if (!empty($redisOrderData)) {
                Queue::push(OrderUpDate::class, $redisOrderData, 'OrderUpDate');
            }
            return json(makeSuccessData($payData));
            // 提交事务
        } catch (Exception $e) {
            // 回滚事务
//            Db::rollback();
            return json(self::makeDaifuError([], $e->getMessage() . $e->getLine() . $e->getFile()));
        }


    }

    private static function makeDaifuError(array $array, string $string)
    {
        //        统一报出错误
        try {
            $param = [
                request()->header(),
                request()->param(),
            ];
            $sendMessage = "代收下单接口错误预警" . PHP_EOL;
            $sendMessage .= $string . request()->url(true) . PHP_EOL;
            $sendMessage .= $string . PHP_EOL;
            $sendMessage .= json_encode($param, JSON_UNESCAPED_UNICODE);
            // TgWarning::sendApiWarning($sendMessage); // 临时禁用Telegram通知
        } catch (Exception $e) {
            Log::write($e->getMessage() . $e->getFile() . $e->getLine(), 'error');
        }

        return makeErrorData($array, $string);
    }

    public function createPayOrder()
    {
        // 强制设置响应编码为UTF-8
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, must-revalidate');
        
        $param = request()->param();

        Log::write(request()->url(true), 'info');
        Log::write(get_class($this) . json_encode($param, JSON_UNESCAPED_UNICODE), 'info');

        $rule = [
            'version'      => 'require|same:1.0.0',
            'mch_id'       => 'require',
            //            'app_id'  =>  'require',
            //        通道类型id
            'type_id'      => 'require',
            'currency'     => 'require|same:RMB',  // 当前系统只支持人民币
            'order_num'    => 'require',
            'total_fee'    => 'require|integer|egt:1',
            //            'spbill_create_ip' => 'ip',
            'notify_url'   => 'require|url',
            'return_url'   => 'require|url',
            'subject'      => 'require',
            'order_at'     => 'require',
            'user_info_no' => 'length:11',
            'sign_type'    => 'in:MD5,RSA',  // 新增签名类型参数
        ];
        
        // debug模式下不要求sign参数
        if (empty($param['debug'])) {
            $rule['sign'] = 'require';
        }
        
        // 添加调试日志
        Log::write('验证规则调试 - debug模式: ' . (empty($param['debug']) ? '否' : '是'), 'debug');
        Log::write('验证规则调试 - 规则: ' . json_encode($rule, JSON_UNESCAPED_UNICODE), 'debug');
        Log::write('验证规则调试 - 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE), 'debug');
        
        $message = [
            'user_info_no.length' => 'user_info_no请上传11位的数字',
            'notify_url.url' => 'notify_url is not a valid URL address',
            'return_url.url' => 'return_url is not a valid URL address'
        ];
//        基础数据验证
        try {
            $this->validate($param, $rule, $message);
        } catch (\Throwable $e) {
            Log::write('验证失败 - 错误: ' . $e->getMessage(), 'error');
            $response = json(self::makeDaifuError($param, $e->getMessage()));
            $response->header(['Content-Type' => 'application/json; charset=utf-8']);
            return $response;
        }

        $mchRes = Mch::getMchInfoById($param['mch_id']);

        if ($mchRes->isEmpty()) {
            return json(self::makeDaifuError([], 'Please check merchant ID#od001'));
        }
        if ($mchRes->status !== 1) {
            return json(self::makeDaifuError([], 'the merchant is unavailable, please contact customer service'));
        }

        $tempIds = Cache::get("PassagewayTypeList");
        if (!$tempIds) {
            $tempIds = PassagewayType::column('id');
            Cache::set("PassagewayTypeList", $tempIds, 300);
        }

        if (!in_array($param['type_id'], $tempIds)) {
            return json(self::makeDaifuError([], 'Please check channel type error code#od002'));
        }

        if (empty($param['debug'])) {
            try {
                Log::write('开始RSA签名验证 - 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE), 'debug');
                $signValid = $this->verifySignLocal($param);
                Log::write('RSA签名验证结果: ' . ($signValid ? '通过' : '失败'), 'debug');
                if (!$signValid) {
                    return json(makeErrorData([], 'Signature error#od003'));
                }
            } catch (\Exception $e) {
                Log::write('RSA签名验证异常: ' . $e->getMessage(), 'error');
                return json(makeErrorData([], 'Signature verification failed: ' . $e->getMessage()));
            }
        } else {
            unset($param['debug']);
        }
        // 加强参数清理，去除所有不可见字符和特殊字符
        $param = array_map(function($value) {
            if (is_string($value)) {
                // 去除制表符、换行符等不可见字符
                $value = preg_replace('/[\x00-\x1F\x7F]/', '', $value);
                // 去除非ASCII字符（保留基本的URL字符）
                $value = preg_replace('/[^\x20-\x7E]/', '', $value);
                return trim($value);
            }
            return $value;
        }, $param);
//        商户id存在验证
        if (!$mchRes) {
            return json(self::makeDaifuError([], 'Merchant not found#od004'));
        }
        if ($mchRes['status'] != Mch::STATUS_1) {
            return json(self::makeDaifuError([], 'Current merchant status cannot place order#od005'));
        }
        if ($mchRes['role'] != Mch::ROLE_MCH) {
            return json(self::makeDaifuError([], 'Current role cannot place order#od0011'));
        }

//        true  存在  false 不存在
        $inRes = \app\model\Order::checkOrderNumIn($param['mch_id'], $param['order_num']);
        if ($inRes) {
            return json(self::makeDaifuError([], 'Merchant order number already exists#od010'));
        }

//        //        单号重复验证
//        $orderIdTemp = $orderModel
//            ->where('mch_id', $param['mch_id'])
//            ->where('order_num', $param['order_num'])
//            ->value('id');
////            ->findOrEmpty();
//        if ($orderIdTemp > 0) {
//            return json(self::makeDaifuError([], 'Merchant order number already exists#od010'));
//        }


        //  查询商户是否有相应的通道

        $passagewayList = $this->getPassagewayList($param);
//        dump($passagewayList);
//        dd($mchPassagewayModel->getLastSql());
        if (empty($passagewayList)) {
            return json(self::makeDaifuError([], 'Please contact customer service to bind channel#od006'));
        }
        // 剔除所有 通道金额不符合的通道
        $newPassagewayList = self::dealAmountWay($passagewayList, $param['total_fee']);
        if (empty($newPassagewayList)) {
            return json(self::makeDaifuError([], 'No suitable amount channel matched#od009'));
        }
//        通过轮训算法获取 最终的通道
        $passagewayInfo = self::getPassagewayWithWeight($newPassagewayList);


//        获取开发配置
        $passageWayDevConfig = Cache::get("PassagewayDev:" . $passagewayInfo['passageway_id']);
        if (!$passageWayDevConfig) {
            $passageWayDevConfig = PassagewayDev::where('passageway_id', '=', $passagewayInfo['passageway_id'])
                ->findOrEmpty();
            Cache::set("PassagewayDev:" . $passagewayInfo['passageway_id'], $passageWayDevConfig, 300);
        }


        if ($passageWayDevConfig->isEmpty()) {
            return json(self::makeDaifuError([], 'Channel configuration error, please contact customer service#od007'));
        }

        if (empty($passageWayDevConfig['controller'])) {
            return json(self::makeDaifuError([], 'Channel configuration error, please contact customer service#od0011'));
        }

        if ($passagewayInfo['cost_rate'] <= 0) {
            return json(self::makeDaifuError([], 'Channel configuration error, please contact customer service#od008'));
        }


        $costData = [];
        $costData['passageway_id'] = $passagewayInfo['passageway_id'];
        $costData['passageway_type_id'] = $passagewayInfo['type_id'];
        $costData['total_fee'] = bcdiv($param['total_fee'], 100, 4);


        if ((int)$passagewayInfo['cost_type'] === \app\model\Order::MONEY_TYPE_1) {
            //        通道费率
            $costData['channel_rate'] = $passagewayInfo['cost_rate'];
            $costData['channel_cost'] = bcmul($passagewayInfo['cost_rate'], $costData['total_fee'], 4);
        }

        if ((int)$passagewayInfo['cost_type'] === \app\model\Order::MONEY_TYPE_2) {
            //       按笔收费
            $costData['channel_rate'] = 0;
            $costData['channel_cost'] = $passagewayInfo['cost_money'];
        }
        //        通道收费形式
        $costData['supplier_cost_type'] = $passagewayInfo['cost_type'];
        //       商家收费形式
        $costData['mch_cost_type'] = $passagewayInfo['mch_rate_type'];

        //        缓存获取配置 会根据后台的调整而更新
        $mchPassagewayInfo = MchPassageway::getInfoById($passagewayInfo['id']);

        // 添加费率配置调试日志
        Log::info('费率配置调试 - 通道ID: ' . $passagewayInfo['id'] . ', 商户ID: ' . $param['mch_id']);
        Log::info('费率配置调试 - 完整配置: ' . json_encode($mchPassagewayInfo, JSON_UNESCAPED_UNICODE));
        Log::info('费率配置调试 - 费率类型: ' . ($mchPassagewayInfo['mch_rate_type'] ?? 'null'));
        Log::info('费率配置调试 - 商户费率: ' . ($mchPassagewayInfo['mch_rate'] ?? 'null'));
        Log::info('费率配置调试 - 商户固定费用: ' . ($mchPassagewayInfo['mch_money'] ?? 'null'));

//        看商家的收费形式
        if ((int)$mchPassagewayInfo['mch_rate_type'] === \app\model\Order::MONEY_TYPE_1) {
            //        商家费率  从绑定的通道中获取
            $costData['mch_rate'] = $mchPassagewayInfo['mch_rate'];
            $costData['mch_cost'] = bcmul($costData['mch_rate'], $costData['total_fee'], 4);
            
            // 商户单笔加收
            if (!empty($mchPassagewayInfo['mch_extend_cost'])) {
                $costData['mch_extend_cost'] = $mchPassagewayInfo['mch_extend_cost'];
                $costData['mch_cost'] = bcadd($costData['mch_cost'], $mchPassagewayInfo['mch_extend_cost'], 4);
            }

//        商家入账金额 总金额  减去商户费用
            $costData['mch_income'] = bcsub($costData['total_fee'], $costData['mch_cost'], 4);
//        利润率  商户费率 减去 通道费率
            $costData['profit_rate'] = bcsub($costData['mch_rate'], $passagewayInfo['cost_rate'], 4);
            
            Log::info('费率计算调试 - 按金额收费: 费率=' . $costData['mch_rate'] . ', 费用=' . $costData['mch_cost'] . ', 入账=' . $costData['mch_income'] . ', 加收=' . ($costData['mch_extend_cost'] ?? 0));
        } else {
            Log::info('费率计算调试 - 不是按金额收费，费率类型: ' . $mchPassagewayInfo['mch_rate_type']);
        }


        if ((int)$mchPassagewayInfo['mch_rate_type'] === \app\model\Order::MONEY_TYPE_2) {

            if (empty($mchPassagewayInfo['mch_money'])) {
                return json(self::makeDaifuError([], 'Channel configuration error, please contact customer service#od009'));
            }

            //       按笔收费
            $costData['mch_rate'] = 0;
            $costData['mch_cost'] = $mchPassagewayInfo['mch_money'];
            
            // 商户单笔加收（按笔收费时也要加收）
            if (!empty($mchPassagewayInfo['mch_extend_cost'])) {
                $costData['mch_extend_cost'] = $mchPassagewayInfo['mch_extend_cost'];
                $costData['mch_cost'] = bcadd($costData['mch_cost'], $mchPassagewayInfo['mch_extend_cost'], 4);
            }

//        商家入账金额 总金额  减去商户费用
            $costData['mch_income'] = bcsub($costData['total_fee'], $costData['mch_cost'], 4);
//        利润率  商户费率 减去 通道费率
            $costData['profit_rate'] = 0;
        }


//        商户手续费 - 通道手续费
        $costData['profit'] = bcsub($costData['mch_cost'], $costData['channel_cost'], 4);

        $costData['process_start_at'] = $this->process_start_at;

//        如果是代理商户  记录代理费率 代理费用信息
        if ($mchRes['daili_id'] > 0) {
            $costData['daili_id'] = $mchRes['daili_id'];

//            //        商家费率    20241028 重新调整  代理商户  与普通商铺一致
            $costData['mch_rate'] = $mchRes['daili_mch_daishou_rate'];
            $costData['mch_cost'] = bcmul($costData['mch_rate'], $costData['total_fee'], 4);
//            //        商家入账金额 总金额  减去商户费用
            $costData['mch_income'] = bcsub($costData['total_fee'], $costData['mch_cost'], 4);
//
//
            $costData['daili_rate'] = $mchRes['daili']['daili_daishou_rate'];
            $costData['daili_cost'] = bcmul($costData['daili_rate'], $costData['total_fee'], 4);
////            代理入账金额 （  商户费率  - 代理费率 ）
            $costData['daili_income'] = bcsub($costData['mch_cost'], $costData['daili_cost'], 4);
//
//            //        代理利润小于0 数据错误不能下单
            if (bccomp($costData['daili_income'], '0', 4) < 0) {
                return json(self::makeDaifuError([], 'Order data abnormal, please check and retry#od033'));
            }
//
            //        利润率  代理费率 减去 通道费率
            $costData['profit_rate'] = bcsub($costData['daili_rate'], $passagewayInfo['cost_rate'], 4);
            //        代理手续费 - 通道手续费
            $costData['profit'] = bcsub($costData['daili_cost'], $costData['channel_cost'], 4);
        }

//        利润
        $afterData = [
            "mch_ip"       => getRealIp(),
            "status"       => \app\model\Order::STATUS_PAYING,
            "out_trade_no" => SnowflakeFactory::getId(SnowflakeFactory::TYPE_DAISHOU, $param['mch_id']),
            "created_at"   => date("Y-m-d H:i:s", time()),
        ];
        $orderData = array_merge($param, $afterData, $costData);
        //        记录商户请求数据

        $orderData['mch_resq'] = json_encode([
            request()->param(),
            request()->header()
        ]);
        $orderData['process_start_at'] = $this->process_start_at;


//        验算数据 是否能下单
//        商户入账小于0 数据错误不能下单
        if (bccomp($orderData['mch_income'], '0', 4) < 0) {
            return json(self::makeDaifuError([], 'Order data abnormal, please check and retry#od030'));
        }
//        平台利润小于0 数据错误不能下单
//        if (bccomp($orderData['profit'], '0', 4) < 0) {
//            return json(self::makeDaifuError([], '下单数据异常请核对后重试#od031'));
//        }

        $orderModel = new \app\model\Order();
        $orderModel->save($orderData);
        if ($orderModel->id > 0) {
            $orderData['id'] = $orderModel->id;
            \app\model\Order::addOrderNumToSet($param['mch_id'], $param['order_num']);
        } else {
            return json(self::makeDaifuError([], 'The network is currently busy, please try again！！'));
        }

//        Db::startTrans();
        try {
            $threeOrderL = new ThreeOrder();
            $payData = $threeOrderL->makeOrder($orderData, $passageWayDevConfig);

            \app\model\Order::updatePayParams($orderData['id'], $payData);
            $redisOrderData = \app\model\Order::getDataFromRedis($orderData['id']);
            if (!empty($redisOrderData)) {
                Queue::push(OrderUpDate::class, $redisOrderData, 'OrderUpDate');
            }
            return json(makeSuccessData($payData));
            // 提交事务
        } catch (Exception $e) {
            Log::write($e->getMessage() . $e->getLine() . $e->getFile(), 'error');
            return json(self::makeDaifuError([], "The network is currently busy, please try again!"));
            // 回滚事务
//            Db::rollback();
//            return json(self::makeDaifuError([], $e->getMessage() . $e->getLine() . $e->getFile()));
        }


    }

    private function getPassagewayList(array $param)
    {

        $cacheKey = 'order:getPassagewayList:' . date('Ymd') . $param['mch_id'] . ":" . $param['type_id'];

        if (!empty($param['passageway_id'])) {
            $cacheKey = $cacheKey . ':' . $param['passageway_id'];
        }

        $passagewayList = cache($cacheKey);
        if (empty($passagewayList)) {
            $mchPassageway = new MchPassageway();
            $mchPassagewayModel = $mchPassageway->join('passageway', 'mch_passageway.passageway_id = passageway.id')
                ->join('passageway_type', 'passageway_type.id = passageway.type_id')
                ->where('passageway.type_id', $param['type_id'])
                ->where('mch_passageway.mch_id', $param['mch_id'])
//            绑定状态正常
                ->where('mch_passageway.status', MchPassageway::STATUS_1)
//            通道状态
                ->where('passageway.status', Passageway::STATUS_1)
//            通道类型状态
                ->where('passageway_type.status', PassagewayType::STATUS_1);

//        存在指定通道的参数
            if (!empty($param['passageway_id'])) {
                $mchPassagewayModel = $mchPassagewayModel->where('mch_passageway.passageway_id', '=', $param['passageway_id']);
            }
            //   获取帮的所有通道
            $passagewayList = $mchPassagewayModel->column('mch_passageway.id,mch_passageway.mch_id,mch_passageway.passageway_id,passageway.type_id,
            passageway.income_type,
            passageway.cost_type,
            passageway.cost_money,
            
            passageway.income_value,passageway.cost_rate,mch_passageway.mch_rate,mch_passageway.mch_rate_type,mch_passageway.mch_money,passageway.weight');
            cache($cacheKey, $passagewayList, 60);
        }
        return $passagewayList;
    }

    /**
     * 过滤金额不符合的通道
     */
    private static function dealAmountWay($passagewayList, $totolFee)
    {
        $newPassagewayList = [];
        foreach ($passagewayList as $passagewayItem) {
            if ($passagewayItem['income_type'] === Passageway::INCOME_TYPE_1) {
//            用竖线切割
                $tempArray = explode("|", $passagewayItem['income_value']);
                $tempArray = array_map(function ($v) {
                    return intval($v * 100);
                }, $tempArray);
                if (!in_array($totolFee, $tempArray)) {
                    continue;
//                    return json(self::makeDaifuError([], 'Order amount does not match channel amount#od009'));
                }
            }
            if ($passagewayItem['income_type'] === Passageway::INCOME_TYPE_2) {
                $tempArray = explode("-", $passagewayItem['income_value']);
                $tempArray = array_map(function ($v) {
                    return intval($v) * 100;
                }, $tempArray);
                if (!($totolFee >= $tempArray[0] && $totolFee <= $tempArray[1])) {
                    continue;
//                    return json(self::makeDaifuError([], 'Order amount does not match channel amount#od0091'));
                }
            }
            $newPassagewayList[] = $passagewayItem;
        }
        return $newPassagewayList;
    }

    /**
     * @param $passagewayList
     * 执行轮训挑选
     */
    private static function getPassagewayWithWeight($passagewayList)
    {
        $tempList = [];
        foreach ($passagewayList as $passageway) {
            $tempList = array_merge($tempList, array_fill(0, $passageway['weight'], $passageway));
        }
        shuffle($tempList);
        return $tempList[0];
    }

    public function queryPayOrder()
    {

        $param = request()->param();
        $rule = [
            'version'   => 'require|same:1.0.0',
            'mch_id'    => 'require',
            'order_num' => 'require',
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
//印度卢比:INR
//菲律宾比索:PHP
//巴西:BRL
//印度尼西亚:IDR
//越南:VND
//中国: RMB (当前系统使用)
//孟加拉:BDT
        $message = [

        ];
//        基础数据验证
        $this->validate($param, $rule, $message);
//        $mchRes = Mch::findOrEmpty($param['mch_id']);

        $mchRes = Mch::getMchInfoById($param['mch_id']);
        if ($mchRes->isEmpty()) {
            return json(self::makeDaifuError([], 'Please check merchant ID#qr001'));
        }

        if (empty($param['debug'])) {
            try {
                $signValid = $this->verifySignLocal($param);
                if (!$signValid) {
                    return json(self::makeDaifuError([], 'Signature error#qr002'));
                }
            } catch (\Exception $e) {
                return json(self::makeDaifuError([], 'Signature verification failed: ' . $e->getMessage()));
            }
        } else {
            unset($param['debug']);
        }

        $orderModel = new \app\model\Order();
        $orderInfo = $orderModel->where('mch_id', $param['mch_id'])
            ->where('order_num', $param['order_num'])
            ->field('id,mch_id,created_at,status,passageway_type_id,currency,total_fee,order_num,out_trade_no,pay_at,mch_cost,mch_rate,notice_times,notice_at')
            ->findOrEmpty();

        if ($orderInfo->isEmpty()) {
            return json(self::makeDaifuError([], 'Order not found#qr003'));
        }
        $orderInfo->total_fee = (int)($orderInfo->total_fee * 100);
        $orderInfo['status_name'] = \app\model\Order::getStatusName($orderInfo['status']);
        return json(makeSuccessData($orderInfo));
    }

    public function noticeOrder()
    {

        $params = [
            'mch_id'    => $this->request->param('mch_id', null),
            'order_num' => $this->request->param('order_num', null),
        ];
        $rule = [//            'id' => 'require',
        ];
        $message = [

        ];
        $params = array_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);

        $orderModel = new \app\model\Order();


        $info = $orderModel->where('mch_id', $params['mch_id'])
            ->where('order_num', $params['order_num'])
            ->findOrEmpty();
        if (empty($info)) {
            return json(self::makeDaifuError([], 'Order not found'));
        }

        if ((int)$info->status !== \app\model\Order::STATUS_PAYED) {
            return json(self::makeDaifuError([], 'Current order status cannot execute manual notification'));
        }

        if ($info->notice_res === OrderNotice::SUCCESS) {
            return json(self::makeDaifuError([], 'Merchant has successfully responded'));
        }

        $noticeData = [];
        $noticeData['order_num'] = $info->order_num;
        $noticeData['out_trade_no'] = $info->out_trade_no;
        $noticeData['total_fee'] = (int)($info->total_fee * 100);
        $noticeData['currency'] = $info->currency;
        $noticeData['attach'] = $info->attach;
        $noticeData['status'] = $info->status;
        $noticeData['mch_income'] = $info->mch_income;
        $noticeData['mch_id'] = $info->mch_id;
        $noticeData['created_at'] = $info->created_at;
        $noticeData['pay_at'] = $info->pay_at;
        $noticeData['mch_cost'] = $info->mch_cost;
        $noticeData['mch_rate'] = $info->mch_rate;
        $sign = \app\model\Order::makeSign($noticeData);

        $noticeData['sign'] = $sign;

        $client = new Client();
        $noticeResData = [];
        $noticeResData['order_id'] = $info->id;
        $noticeResData['notice_res'] = OrderNotice::ERROR;
        try {
            $res = $client->request('POST', $info->notify_url, [
                'form_params'     => $noticeData,
                'headers'         => [
                    'content-type' => 'application/x-www-form-urlencoded',
                ],
                'connect_timeout' => 5,
            ]);
            $resString = (string)$res->getBody()
                ->getContents();
            $noticeResData['data'] = $resString;
            if (substr($resString, 0, 2) == 'OK') {
                $noticeResData['notice_res'] = OrderNotice::SUCCESS;
                $noticeId = OrderNotice::addLog($noticeResData);

                $info->notify_id = $noticeId;
                $info->notice_type = OrderNotice::NOTICE_TYPE_2;
                $info->notice_res = OrderNotice::SUCCESS;
//                通知成功标记业务完成
                $info->status = \app\model\Order::STATUS_FINISH;
                $info->notice_at = date('Y-m-d H:i:s');
                $info->notice_times = Db::raw('notice_times + 1');
                $info->save();
                AdminActionLog::addLog($info->mch_id, '', '手动模拟通知回调notice_id:' . $noticeId);
                return json(makeSuccessData([
                    'res' => $res->getBody()
                        ->getContents()
                ], 'Notification successful'));
            } else {
                $noticeId = OrderNotice::addLog($noticeResData);

            }

        } catch (Exception $e) {
            $noticeResData['data'] = $e->getMessage();
            $noticeId = OrderNotice::addLog($noticeResData);
        }

        $info->notice_id = $noticeId;
        $info->notice_type = OrderNotice::NOTICE_TYPE_2;
        $info->notice_res = OrderNotice::ERROR;
        $info->notice_at = date('Y-m-d H:i:s');
        $info->notice_times = Db::raw('notice_times + 1');
        $info->notice_hand_times = Db::raw('notice_hand_times + 1');
        $info->save();

        $resData = [];
        $resData['notice_res'] = $info;
        $resData['notice_data'] = $noticeResData;
        return json(self::makeDaifuError($resData, 'Notification successful'));
    }

}
