<?php

namespace app\api\controller;

use app\service\BankCodeConverter;

class Bank extends ApiBase
{
    /**
     * 获取代付银行编码列表
     */
    public function getDaifuBankList()
    {
        try {
            // 直接从数据库获取所有印尼银行
            $banks = \think\facade\Db::name('bank_list')
                ->where('country_code', 'ID')
                ->field('bank_code as bank_number, bank_name')
                ->order('bank_code')
                ->select();
            
            return json(makeSuccessData($banks, 'Get bank list successfully'));
            
        } catch (\Exception $e) {
            return json(makeErrorData([], 'Failed to get bank list: ' . $e->getMessage()));
        }
    }
    
    /**
     * 验证银行编码是否支持
     */
    public function validateBankCode()
    {
        $param = request()->param();
        
        $rule = [
            'bank_code' => 'require',
            'supplier' => 'require'
        ];
        
        try {
            $this->validate($param, $rule);
        } catch (\Throwable $e) {
            return json(makeErrorData([], 'Parameter error: ' . $e->getMessage()));
        }
        
        try {
            $isSupported = BankCodeConverter::isSupportedBySupplier(
                $param['bank_code'], 
                $param['supplier']
            );
            
            if ($isSupported) {
                $supplierCode = BankCodeConverter::convert(
                    $param['bank_code'], 
                    $param['supplier']
                );
                
                return json(makeSuccessData([
                    'supported' => true,
                    'platform_code' => $param['bank_code'],
                    'supplier_code' => $supplierCode
                ], 'Bank code is supported'));
            } else {
                return json(makeErrorData([
                    'supported' => false,
                    'platform_code' => $param['bank_code']
                ], "Supplier {$param['supplier']} does not support bank: {$param['bank_code']}"));
            }
            
        } catch (\Exception $e) {
            return json(makeErrorData([], $e->getMessage()));
        }
    }
}
