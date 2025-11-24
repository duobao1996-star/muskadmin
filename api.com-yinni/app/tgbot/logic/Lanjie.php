<?php

namespace app\tgbot\logic;

class Lanjie
{

    public function index()
    {
        $sendMessage = <<<DOC
模拟消费发送失败测试
DOC;
        $chatId = "";
        $replyToMessageId = null;
        $keyboard = [
            'inline_keyboard' => [
                [
                    [
                        'text' => '去百度',
                        'url'  => "https://www.baidu.com"
                    ],
                    [
                        'text' => '京东',
                        'url'  => "https://www.jd.com"
                    ],
                ]
            ]
        ];

        $encodedKeyboard = json_encode($keyboard);

        Action::sendMessage($sendMessage, $chatId, $replyToMessageId, $encodedKeyboard);

    }
}
