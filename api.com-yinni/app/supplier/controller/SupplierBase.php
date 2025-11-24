<?php

namespace app\supplier\controller;

use app\BaseController;
use app\exception\NoticeErrorException;
use app\model\PassagewayDev;
use app\model\SupplierNotice;
use think\facade\Log;

class SupplierBase extends BaseController
{
    public $outTradeNoKey = null;
    protected $model = null;

    public function initialize()
    {
        $param = request()->param();
//        dd($param);
        $header = request()->header();
        Log::write(request()->url(true), 'notice');
        Log::write(get_class($this) . json_encode($header, JSON_UNESCAPED_UNICODE), 'notice');
        Log::write(get_class($this) . json_encode($param, JSON_UNESCAPED_UNICODE), 'notice');
        $outTradeNoKey = $this->outTradeNoKey;
        SupplierNotice::addLog($param, $header, $outTradeNoKey);
    }

    public function checkIp()
    {
        $debug = $this->request->header('devdebugip123', 0);
        Log::write($this->request->url(true) . '请求ip:' . getRealIp(), 'notice');
        
        // 只在开发环境允许调试头绕过
        $isDev = env('app.app_debug', false) && env('app.LOCAL_DEV', 0);
        
        if ($debug && $isDev) {
            Log::write('开发环境调试请求ip:' . getRealIp(), 'notice');
        } else {
            // 内部服务器IP白名单
            if(in_array(getRealIp(),['15.229.60.43','177.71.149.205'])){
                Log::write('内部服务器IP通过验证:' . getRealIp(), 'notice');
                return true;
            }
            
            // 正常的IP白名单验证
            $ipRes = $this->model->checkIp();
            if (!$ipRes) {
                $param = request()->param();
                Log::write('IP验证失败: ' . getRealIp() . ' 参数: ' . json_encode($param, JSON_UNESCAPED_UNICODE), 'notice');
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_ILLEGAL_IP, $this->outTradeNoKey);
                throw new NoticeErrorException('illegal ip' . json_encode($param, JSON_UNESCAPED_UNICODE));
            }
        }

    }
    public function checkIpV2($controller)
    {
        $debug = $this->request->header('devdebugip123', 0);
        Log::write($this->request->url(true) . '请求ip:' . getRealIp(), 'notice');
        if ($debug) {
            Log::write('开发请求ip:' . getRealIp(), 'notice');
        } else {
            //            内部服务器
            if(in_array(getRealIp(),['15.229.60.43','177.71.149.205'])){
                return true;
            }
            $ipRes = $this->dealCheckIp($controller);
            if (!$ipRes) {
                $param = request()->param();
                SupplierNotice::updateRes($param, SupplierNotice::NOTICE_RES_ILLEGAL_IP, $this->outTradeNoKey);
//                return('illegal ip');
                throw new NoticeErrorException('illegal ip' . json_encode($param, JSON_UNESCAPED_UNICODE));
            }
        }
    }
    public function dealCheckIp($controller=null)
    {
        if ($controller){
            $ip = getRealIp();
            $ipList = PassagewayDev::getPassagewayBackIp($controller);
            if ($ipList){
                if (in_array($ip, $ipList)) {
                    return true;
                } else {
                    return false;
                }
            }
        }
        return true;
    }

}
