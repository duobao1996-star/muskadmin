<?php
declare (strict_types = 1);

namespace app\api\controller;

class Index
{
    public function index()
    {
       echo   date('Y-m-d H:i:s');
        return '您好！这是一个[api]示例应用';
    }
}
