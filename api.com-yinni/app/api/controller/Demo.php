<?php

namespace app\api\controller;

use think\facade\Log;
use think\facade\Queue;
use think\console\Command;
use think\console\Input;
use think\console\Output;

class Demo extends ApiBase
{


    public function index()
    {
        Log::write(request()->url(true), 'warning');
        return json(makeSuccessData($this->request->param(), 'Request successful'));
    }


}
