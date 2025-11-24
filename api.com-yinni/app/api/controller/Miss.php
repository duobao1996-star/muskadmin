<?php

namespace app\api\controller;

class Miss
{
    public function miss()
    {
        return json(makeErrorData([], 'Please check your request path#api'));
    }

}