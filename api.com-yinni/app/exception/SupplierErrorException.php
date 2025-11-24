<?php

namespace app\exception;


use RuntimeException;

class SupplierErrorException extends RuntimeException
{
    protected $error;

    public function __construct($error, $data = [], $code = 400)
    {
        $this->error = $error;
        $this->message = is_array($error) ? implode(PHP_EOL, $error) : $error;
        $this->data = $data;
        $this->code = $code;
    }

    /**
     * 获取验证错误信息
     * @access public
     * @return array|string
     */
    public function getError()
    {
        return $this->error;
    }
}
