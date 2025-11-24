<?php
declare (strict_types=1);

namespace app\command;

use app\model\Order;
use app\model\TgBotMessage;
use app\tgbot\logic\Action;
use think\console\Command;
use think\console\Input;
use think\console\Output;

/**
 * 处理消息发送失败
 */
class Tgmessageagain extends Command
{
//sudo -u root  php think Tgmessageagain
//   /usr/bin/php /www/wwwroot/apib.musk.org/think  Tgmessageagain
    protected function configure()
    {
        // 指令配置
        $this->setName('app\command\Tgmessageagain')
            ->setDescription('the app\command\Tgmessageagain command');
    }

    protected function execute(Input $input, Output $output)
    {
        $output->writeln('app\command\Tgmessageagain 开始执行任务');
        set_time_limit(7200);
        ini_set('memory_limit', '512M'); // 512MB - 已使用分批处理，不需要过高的内存限制

        // 分批重投：仅处理 指令消息/群发消息/接口错误预警 中处于 待发送(1) 的记录
        $batchSize = 200;
        $lastId = 0;
        $chatTitles = ['指令消息', '群发消息', '接口错误预警'];

        while (true) {
            $list = TgBotMessage::where('status', 1)
                ->whereIn('chat_title', $chatTitles)
                ->where('id', '>', $lastId)
                ->order('id', 'asc')
                ->limit($batchSize)
                ->select();

            if ($list->isEmpty()) {
                break;
            }

            foreach ($list as $item) {
                $lastId = (int)max($lastId, $item->id);
                // 接口错误预警一律走错误预警机器人，避免默认走运营机器人
                $type = null;
                if (isset($item->chat_title) && $item->chat_title === '接口错误预警') {
                    $type = \app\tgbot\logic\Action::ERROR_TIP;
                }
                Action::sendMessageToDb($item->content, $item->img, $item->chat_id, $item->id, $type, null);
            }

            // 若本批满额，继续下一批；否则结束
            if (count($list) < $batchSize) {
                break;
            }
        }

        $output->writeln('app\command\Tgmessageagain 任务执行完毕');
    }

}
