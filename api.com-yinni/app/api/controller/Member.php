<?php

namespace app\api\controller;

use app\model\Mch;

class Member extends MchBase
{


    public function blance()
    {

        $param = request()->param();
        $rule = [
            'version'   => 'require|same:1.0.0',
            'mch_id'    => 'require',
            'timestamp' => 'require',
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

        $mchRes = Mch::getMchInfoById($param['mch_id']);
        if ($mchRes->isEmpty()) {
            return json(makeErrorData([], 'Please check merchant ID#mb001'));
        }

        if (empty($param['debug'])) {
            try {
                $signValid = $this->verifySignLocal($param);
                if (!$signValid) {
                    return json(makeErrorData([], 'Signature error#mb003'));
                }
            } catch (\Exception $e) {
                return json(makeErrorData([], 'Signature verification failed: ' . $e->getMessage()));
            }
        } else {
            unset($param['debug']);
        }
        $resData = [];
        $mchMoney = Mch::where('id', $param['mch_id'])->value('money');
        $resData['money'] = (int)($mchMoney * 100);
        return json(makeSuccessData($resData));
    }

}
