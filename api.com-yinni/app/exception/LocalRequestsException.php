<?php


namespace app\exception;


class LocalRequestsException extends \RuntimeException
{

    protected $error;

    public function __construct($error)
    {
        $this->error   = $error;
        $this->message = is_array($error) ? implode(PHP_EOL,$error) : $error;
    }
    /**
     * 获取验证错误信息
     */
    public function getError()
    {
        return $this->error;
    }
}