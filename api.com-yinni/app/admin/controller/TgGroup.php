<?php

namespace app\admin\controller;

use app\factory\SnowflakeFactory;
use app\job\TgGroupMessage;
use app\model\Admin;
use app\model\AdminActionLog;
use app\model\TgBotMessage;
use app\tgbot\logic\Directive;
use Exception;
use think\facade\Db;
use think\facade\Queue;

class TgGroup extends AdminBase
{
    public function index()
    {
        $params = [
            // 页码
            'page'      => $this->request->param('page', 1),
            'name'      => $this->request->param('name', null),
            'page_size' => $this->request->param('limit', 10),
            'chat_title' => $this->request->param('chat_title', null),
            'mch_id' => $this->request->param('mch_id', null),
        ];

        $this->model = $this->model->with([
            'mch' => function ($query) {
                $query->withField('id,name');
            }
        ]);
        if (!empty($params['name'])) {
            $this->model = $this->model->where('name', 'like', '%' . $params['name'] . '%');
        }
        if (!empty($params['mch_id'])) {
            $this->model = $this->model->where('mch_id', '=',  $params['mch_id']);
        }
        if (!empty($params['chat_title'])) {
            $this->model = $this->model->where('chat_title', 'like', '%' . $params['chat_title'] . '%');
        }

        $field = '*';
        $page = $params['page'] ?: 1;
        $limit = $params['page_size'] ?? 10;
        $orderList = $this->model->field($field)->order('id desc')->paginate([
            'page'      => $page,
            'list_rows' => $limit
        ])->toArray();
        $orderList['data'] = $this->dealDataList($orderList['data']);
        return json(makeSuccessData($orderList));
    }


    /**
     *  TG 群绑定商户
     */
    public function bindMch()
    {
        $params = [
            'id'          => $this->request->param('id', null),
            'mch_id'      => $this->request->param('mch_id', null),
            'remark'      => $this->request->param('remark', null),
            'status'      => $this->request->param('status', null),
            'google_code' => $this->request->param('google_code', null),
        ];
        $rule = [
            'id'          => 'require',
            'mch_id'      => 'require',
            'google_code' => 'require',
        ];
        $message = [];

//        基础数据验证
        $this->validate($params, $rule, $message);


//        //        验证管理员密码
//        $resPassword = Admin::checkPassword($this->admin_id, $params['admin_password']);
//        if (!$resPassword) {
//            return json(makeErrorData([], '密码错误'));
//        }
        $this->checkActionAdminId();
        $this->checkAdminGoogleCode($params['google_code']);


        $data = [];
        $data['mch_id'] = $params['mch_id'];
        $data['status'] = $params['status'];
        if (!empty($data['remark'])) {
            $data['remark'] = $params['remark'];
        }
        $res = $this->model->where('id', $params['id'])->update($data);
        if (!empty($params['admin_password'])) {
            unset($params['admin_password']);
        }
        AdminActionLog::addLog($params['mch_id'], $this->admin_id, "绑定机器人", json_encode($params));
        return json(makeSuccessData([], '操作成功'));
    }

    public function messageSend()
    {

        $params = [
            'content'        => $this->request->param('content', null),
            'imgUrl'         => $this->request->param('imgUrl', null),
            'id'             => $this->request->param('id', null),
            'admin_password' => $this->request->param('password', null),
        ];

        $rule = [
            'id'                        => 'require',
            'content'                   => 'require',
            'admin_password|管理员密码' => 'require',
        ];
        $message = [];

//        基础数据验证
        $this->validate($params, $rule, $message);
        //        验证管理员密码
        $resPassword = Admin::checkPassword($this->admin_id, $params['admin_password']);
        if (!$resPassword) {
            return json(makeErrorData([], '密码错误'));
        }

        $batchNumber = SnowflakeFactory::getId(SnowflakeFactory::TYPE_TG_MESSAGE);
        $image = '';
        if (!empty($params['imgUrl'])) {
            $image = $params['imgUrl'];
        }
        $continue = [];
        Db::startTrans();
        try {
            $laterTimeInt = 0;
            foreach ($params['id'] as $key => $value) {
                $tempInfo = \app\model\TgGroup::where('id', $value)
                    ->where('status', 1)
                    ->lock(true)
                    ->find();
                if (!empty($tempInfo) && empty($tempInfo->updated_at)) {
                    $tempInfo->updated_at = date('Y-m-d H:i:s', (time() - 86400));
                    $tempInfo->save();
                }
                $res = \app\model\TgGroup::where('id', $value)
                    ->where('updated_at', '<', date('Y-m-d H:i:s', (time() - 180)))
                    ->update(['updated_at' => date('Y-m-d H:i:s')]);
                if ($res) {
                    self::messageSendQue($value, $params['content'], $image, $this->admin_id, $batchNumber,$laterTimeInt++);
                } else {
                    $continue[] = $value;
                }
            }
            // 提交事务
            Db::commit();
        } catch (Exception $e) {
            // 回滚事务
            Db::rollback();
            return json(makeErrorData($e->getMessage(), '稍后重试'));
        }
        AdminActionLog::addLog(0, $this->admin_id, "群发tg消息", '');
        if (!empty($continue)) {
            return json(makeErrorData([], '3分钟后重试'));
        } else {
            return json(makeSuccessData($params, '操作成功'));
        }

    }

    private static function messageSendQue(int $id, $content, $imgUrl, $adminId, $batchNumber,$laterTimeInt=0)
    {
        $groupInfo = \app\model\TgGroup::findOrEmpty($id);
        if (!$groupInfo->isEmpty()) {
//            Action::sendMessage("qqq", '-4517454923');
            $insertData = [];
            $insertData['created_at'] = date('Y-m-d H:i:s');
            $insertData['chat_id'] = $groupInfo->chat_id;
            $insertData['chat_title'] =  "群发消息";
            $insertData['content'] = $content;
            $insertData['mch_id'] = $groupInfo->mch_id;
            $insertData['admin_id'] = $adminId;
            $insertData['batch_number'] = $batchNumber;
            $insertData['img'] = $imgUrl;
            $insertData['status'] = TgBotMessage::STATUS_1;
            $messageId = TgBotMessage::insertGetId($insertData);

            Queue::later($laterTimeInt,TgGroupMessage::class, [
                'chat_id'    => $groupInfo->chat_id,
                'content'    => $content,
                'img'        => $imgUrl,
                'message_id' => $messageId,
            ], 'TgGroupMessage');


        }
    }


    public function SendGuize()
    {
        $params = [
            'id' => $this->request->param('id', null),
        ];
        $rule = [
            'id' => 'require',
        ];
        $message = [];
//        基础数据验证
        $this->validate($params, $rule, $message);

        $content = Directive::getGuize();
        self::messageSendQue($params['id'], $content, '', $this->admin_id, SnowflakeFactory::getId(SnowflakeFactory::TYPE_TG_MESSAGE),0);
        return json(makeSuccessData([], '操作成功'));

    }

    protected function initialize()
    {
        parent::initialize(); // TODO: Change the autogenerated stub

        $this->model = new \app\model\TgGroup();
    }


}
