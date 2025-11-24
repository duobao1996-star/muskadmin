<?php

namespace app\admin\controller;

class Miss
{
    public function miss()
    {
        return json(makeErrorData([], '请核对您的请求路径#admin'));
    }

}