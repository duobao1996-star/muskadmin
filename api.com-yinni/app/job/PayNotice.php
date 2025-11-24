<?php


namespace app\job;

use app\model\PayOrder;
use Exception;
use think\facade\Log;
use think\queue\Job;

/**
 * 代付通知
 * 消费者类
 * 用于处理队列中的任务
 */
class PayNotice
{


// /usr/bin/php think queue:work --queue  PayNotice
//
//php think queue:listen --daemon --queue helloJobQueue
//
//# linux上以守护进程方式运行
//nohup php think queue:work  --daemon --queue cron_job_queue &


    /**
     * fire是消息队列默认调用的方法
     * @param Job $job 当前的任务对象
     * @param array|mixed $data 发布任务时自定义的数据
     */
    public function fire(Job $job, $data)
    {
        //检查任务重试次数
        if ($job->attempts() >= 10) {
            Log::channel('job')->record("job has been retried more that 10 times");
            $job->delete(); // 删除任务
            return;
        }

        Log::channel('job')->info('一条测试日志' . json_encode($data));
        if (empty($data)) {
            Log::channel('job')->error(sprintf('[%s][%s] 队列无消息', __CLASS__, __FUNCTION__));
            return;
        }

        //有效消息到达消费者时可能已经不再需要执行了
        if ($this->checkJob($data)) {
            $job->delete();
            Log::channel('job')->record("Job does not need to be executed");
            return;
        }
        //执行业务处理
        if ($this->doJob($data)) {
            $job->delete();//任务执行成功后删除
            Log::channel('job')->record("job has been down and deleted");
        } else {
            Log::channel('job')->record("job has been" . $job->attempts());
            Log::channel('job')->record("job has been release");
            // 优化重试间隔：前3次快速重试，后面逐渐延长
            $delay = $this->calculateRetryDelay($job->attempts());
            $job->release($delay);
        }
    }

    /**
     * 消息在到达消费者时可能已经不需要执行了
     * @param array|mixed $data 发布任务时自定义的数据
     * @return boolean 任务执行的结果
     */
    private function checkJob($data)
    {
        Log::channel('job')->record('验证任务是否需要执行');
        return PayOrder::stopNotice($data['id']);
        return true;
    }

    /**
     * 根据消息中的数据进行实际的业务处理
     */
    private function doJob($data)
    {
        // 实际业务流程处理
        print_r($data['msg'] ?? '实际业务流程处理');
        Log::channel('job')->record('实际业务流程处理doJobdoJobdoJobdoJob');
        try {
            return PayOrder::doNotice($data['id']);
        } catch (Exception $exception) {
            return false;
        }


    }

    function task1()
    {
        print_r("task 1");
    }


    /**
     * 计算重试延迟时间（秒）
     * 优化策略：前3次快速重试，后面逐渐延长
     */
    private function calculateRetryDelay($attempts)
    {
        $delays = [
            1 => 30,   // 第1次重试：30秒后
            2 => 60,   // 第2次重试：1分钟后
            3 => 120,  // 第3次重试：2分钟后
            4 => 300,  // 第4次重试：5分钟后
            5 => 600,  // 第5次重试：10分钟后
            6 => 900,  // 第6次重试：15分钟后
            7 => 1200, // 第7次重试：20分钟后
            8 => 1800, // 第8次重试：30分钟后
            9 => 3600, // 第9次重试：1小时后
        ];
        
        return $delays[$attempts] ?? 3600; // 默认1小时
    }

    public function failed($data)
    {
        // ...任务达到最大重试次数后，失败了
        Log::channel('job')->error('任务达到最大重试次数后，失败了');
    }

}

