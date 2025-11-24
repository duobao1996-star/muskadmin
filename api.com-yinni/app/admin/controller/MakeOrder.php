<?php

namespace app\admin\controller;

use Exception;
use Godruoyi\Snowflake\Snowflake;
use GuzzleHttp\Client;
use app\BaseController;

class MakeOrder
{
    /**
     *
     * 自己对接下单
     */
    public function addOrder()
    {
        $mch_id = '20000'; // 请确保这个商户存在且绑定了对应的通道
        $type_id = request()->param('type_id', null);
        $passageway_id = request()->param('passageway_id', null);
        $total_fee = request()->param('total_fee', 100);
        $p_name = request()->param('p_name', "油画");
        $currency = request()->param('currency', 'IDR'); // 支持动态货币

        // 根据环境自动选择域名
        $domain = $this->getApiDomain();

        $snowflake = new Snowflake;
        $data = [
            "version"          => "1.0.0",
            "mch_id"           => $mch_id,
            "type_id"          => $type_id,
            "passageway_id"    => $passageway_id,
            "currency"         => $currency,
            "order_num"        => 'abt' . $snowflake->id(),
            "total_fee"        => $total_fee,
            "device"           => 'mobile',
            "attach"           => '123456',
            "spbill_create_ip" => request()->ip(),
            "notify_url"       => $domain . '/api/moni/notice',
            "return_url"       => $domain . '/api/moni/pageNotice',
            "subject"          => $p_name,
            "body"             => "email:520155@gmail.com",
            "order_at"         => date("Y-m-d H:i:s"),
        ];
        // 强制使用MD5签名，避免RSA私钥未配置的问题
        $mchRes = \app\model\Mch::find($mch_id);
        $signArray = $data;
        unset($signArray['sign']);
        ksort($signArray, 4);
        $beforeString = urldecode(http_build_query($signArray)) . '&key=' . $mchRes['key'];
        $data['sign'] = strtoupper(md5($beforeString));
        
        // 添加商户和通道检查
        $mchInfo = \app\model\Mch::find($mch_id);
        if (!$mchInfo) {
            return json(makeErrorData([], "商户 {$mch_id} 不存在，请检查商户ID"));
        }
        
        $passagewayInfo = \app\model\Passageway::find($passageway_id);
        if (!$passagewayInfo) {
            return json(makeErrorData([], "通道 {$passageway_id} 不存在，请检查通道ID"));
        }
        
        $mchPassageway = \app\model\MchPassageway::where('mch_id', $mch_id)
            ->where('passageway_id', $passageway_id)
            ->where('status', 1)
            ->find();
        if (!$mchPassageway) {
            return json(makeErrorData([], "商户 {$mch_id} 未绑定通道 {$passageway_id}，请在后台管理系统中为商户绑定此通道"));
        }
        
        $client = new Client([
            'timeout' => 30, // 设置30秒超时
            'connect_timeout' => 10, // 设置10秒连接超时
        ]);
        $url = $domain . "/api/Order/createPayOrderForDemo";
        
        try {
            $res = $client->request('POST', $url, [
                'form_params' => $data,
                'headers'     => [
                    'admindebugkey' => '1',
                    'content-type'  => 'application/x-www-form-urlencoded',
                ],
            ]);
            $resString = $res->getBody()->getContents();
            $resData = json_decode($resString, true);
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            // 处理HTTP请求异常
            $errorMessage = $e->getMessage();
            $errorCode = $e->getCode();
            
            // 检查是否是超时错误
            if (strpos($errorMessage, 'timeout') !== false || strpos($errorMessage, 'timed out') !== false) {
                $errorMessage = "第三方支付接口响应超时，请稍后重试或联系技术支持";
            } elseif (strpos($errorMessage, 'Connection refused') !== false) {
                $errorMessage = "无法连接到支付服务器，请检查网络连接";
            } elseif (strpos($errorMessage, 'cURL error') !== false) {
                $errorMessage = "网络请求失败，请稍后重试";
            }
            
            return json([
                'code' => 500,
                'msg' => $errorMessage,
                'data' => [
                    'error_code' => $errorCode,
                    'error_message' => $e->getMessage(),
                    'request_url' => $url,
                    'request_data' => $data
                ]
            ]);
        } catch (\Exception $e) {
            // 处理其他异常
            return json([
                'code' => 500,
                'msg' => '系统错误：' . $e->getMessage(),
                'data' => [
                    'error_code' => $e->getCode(),
                    'error_message' => $e->getMessage(),
                    'request_url' => $url,
                    'request_data' => $data
                ]
            ]);
        }
        
        // 提取支付链接和二维码
        $payUrl = '';
        $qrcode = '';
        $orderId = '';
        
        if (!empty($resData['data'])) {
            $responseData = $resData['data'];
            
            // 提取支付链接 - 支持多种格式
            if (!empty($responseData['pay_url'])) {
                $payUrl = $responseData['pay_url'];
            } elseif (!empty($responseData['payData'])) {
                $payUrl = $responseData['payData'];
            } elseif (!empty($responseData['cashier_url'])) {
                $payUrl = $responseData['cashier_url'];
            }
            
            // 提取二维码 - 支持多种格式
            if (!empty($responseData['qrcode'])) {
                $qrcode = $responseData['qrcode'];
            } elseif (!empty($responseData['payDataRaw'])) {
                $qrcode = $responseData['payDataRaw'];
            } elseif (!empty($responseData['isvPayDataType'])) {
                $qrcode = $responseData['isvPayDataType'];
            }
            
            // 提取订单号
            if (!empty($responseData['out_trade_no'])) {
                $orderId = $responseData['out_trade_no'];
            } elseif (!empty($responseData['orderNo'])) {
                $orderId = $responseData['orderNo'];
            } elseif (!empty($responseData['platform_id'])) {
                $orderId = $responseData['platform_id'];
            }
        }
        
        // 添加调试信息
        $debugInfo = [
            'request_url' => $url,
            'request_data' => $data,
            'response_status' => $res->getStatusCode(),
            'response_body' => $resString,
            'parsed_data' => $resData,
            'pay_url' => $payUrl,
            'qrcode' => $qrcode,
            'order_id' => $orderId
        ];
        
        return json([
            'code' => 200,
            'msg' => '模拟下单结果获取成功',
            'data' => $debugInfo
        ]);
    }

    private function getApiDomain()
    {
        // 检查是否为本地环境
        $isLocal = $this->isLocalEnvironment();
        
        if ($isLocal) {
            // 本地环境：使用本地API
            return 'http://localhost:9090';
        } else {
          
            return 'https://demoapi.idn.musk.shop';
        }
    }

    private function isLocalEnvironment()
    {
        // 方法1：检查域名
        $host = request()->host();
        if (in_array($host, ['localhost', '127.0.0.1', 'local'])) {
            return true;
        }
        
        // 方法2：检查IP
        $ip = request()->ip();
        if (in_array($ip, ['127.0.0.1', '::1'])) {
            return true;
        }
        
        // 方法3：检查环境变量
        if (env('app.LOCAL_DEV', 0) == 1) {
            return true;
        }
        
        // 方法4：检查域名是否包含本地标识
        if (strpos($host, 'local') !== false || strpos($host, 'test') !== false) {
            return true;
        }
        
        return false;
    }

    public function queryOrder()
    {
        $mch_id = request()->param('mch_id', '20000');
        $order_num = request()->param('order_num', null);
        
        if (empty($order_num)) {
            return json(makeErrorData([], "订单号不能为空"));
        }
        
        $snowflake = new Snowflake;
        $data = [
            "version"   => "1.0.0",
            "mch_id"    => $mch_id,
            "order_num" => $order_num,
        ];
        // 强制使用MD5签名，避免RSA私钥未配置的问题
        $mchRes = \app\model\Mch::find($mch_id);
        $signArray = $data;
        unset($signArray['sign']);
        ksort($signArray, 4);
        $beforeString = urldecode(http_build_query($signArray)) . '&key=' . $mchRes['key'];
        $data['sign'] = strtoupper(md5($beforeString));

        // 根据环境自动选择域名
        $domain = $this->getApiDomain();

        $client = new Client([
            'timeout' => 30, // 设置30秒超时
            'connect_timeout' => 10, // 设置10秒连接超时
        ]);
        $url = $domain . "/api/Order/queryPayOrder";
        
        try {
            $res = $client->request('POST', $url, [
                'form_params' => $data,
                'headers'     => [
                    'content-type' => 'application/x-www-form-urlencoded',
                ],
            ]);
            $resString = $res->getBody()->getContents();
            $resData = json_decode($resString, true);
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            // 处理HTTP请求异常
            $errorMessage = $e->getMessage();
            $errorCode = $e->getCode();
            
            // 检查是否是超时错误
            if (strpos($errorMessage, 'timeout') !== false || strpos($errorMessage, 'timed out') !== false) {
                $errorMessage = "查询接口响应超时，请稍后重试";
            } elseif (strpos($errorMessage, 'Connection refused') !== false) {
                $errorMessage = "无法连接到服务器，请检查网络连接";
            } elseif (strpos($errorMessage, 'cURL error') !== false) {
                $errorMessage = "网络请求失败，请稍后重试";
            }
            
            return json([
                'code' => 500,
                'msg' => $errorMessage,
                'data' => [
                    'error_code' => $errorCode,
                    'error_message' => $e->getMessage(),
                    'request_url' => $url,
                    'request_data' => $data
                ]
            ]);
        } catch (\Exception $e) {
            // 处理其他异常
            return json([
                'code' => 500,
                'msg' => '系统错误：' . $e->getMessage(),
                'data' => [
                    'error_code' => $e->getCode(),
                    'error_message' => $e->getMessage(),
                    'request_url' => $url,
                    'request_data' => $data
                ]
            ]);
        }
        
        // 添加调试信息
        $debugInfo = [
            'request_url' => $url,
            'request_data' => $data,
            'response_status' => $res->getStatusCode(),
            'response_body' => $resString,
            'parsed_data' => $resData
        ];
        
        return json([
            'code' => 200,
            'msg' => '查询订单结果获取成功',
            'data' => $debugInfo
        ]);
    }
}