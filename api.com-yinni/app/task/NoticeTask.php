<?php

namespace app\task;

use think\facade\App;
use think\facade\Log;
use yunwuxin\cron\Task;

class NoticeTask extends Task
{

    public function configure()
    {
        $this->everyMinute(); //设置任务的周期，每天执行一次，更多的方法可以查看源代码，都有注释
    }

    /**
     * 执行任务
     * @return mixed
     */
    public function handle()
    {
        //...具体的任务执行
//       dump(date('Y-m-d H:i:s'));
       Log::write('NoticeTask 开始执行');
       
       // 调用拦截订单的自动处理
       try {
           $app = App::getInstance();
           $interceptController = $app->make(\app\api\controller\Intercept::class);
           $result = $app->invoke([$interceptController, 'autoAction']);
           Log::write('拦截订单自动处理完成', 'info');
       } catch (\Exception $e) {
           Log::write('拦截订单自动处理失败: ' . $e->getMessage(), 'error');
       }
    }
}