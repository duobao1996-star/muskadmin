<?php

namespace app\admin\controller;

use app\admin\logic\GoogleCode;
use app\common\service\JwtAuth;
use app\model\MchActionLog;
use think\response\Json;

/**
 * 内转账户管理
 */
class MchTransferMember extends AdminBase
{
    public function index()
    {
        $params = [
            // 页码
            'page'      => $this->request->param('page', 1),
            'name'      => $this->request->param('name', null),
            'from_id'   => $this->request->param('from_id', null),
            'page_size' => $this->request->param('limit', 10),
            'order'     => $this->request->param('order', 'id desc'),
        ];
        $params = array_filter($params);
        $eqKeyList = [
            'from_id',
        ];
        foreach ($eqKeyList as $key => $value) {
            if (!empty($params[$value])) {
                $this->model = $this->model->where($value, '=', $params[$value]);
            }
        }
        if ($this->role === 'mch') {
            $mchId = JwtAuth::getId();
            $this->model = $this->model->where(['from_id' => $mchId]);
        }
        $field = '*';
        $page = $params['page'] ?: 1;
        $limit = 100000;

        $this->model = $this->model->with([
            'to_mch' => function ($query) {
                $query->withField('id,name');
            }
        ]);

        $orderList = $this->model->field($field)
            ->order($params['order'])
            ->paginate([
                'page'      => $page,
                'list_rows' => $limit
            ])
            ->toArray();
        return json(makeSuccessData($orderList));
    }

    /**
     * 商家取消用户
     * @return Json|void
     */
    public function cancel()
    {
        $params = [
            'ids'         => $this->request->param('ids', null),
            'google_code' => $this->request->param('google_code', ''),
        ];
        $rule = [
            'ids'              => 'require',
            'google_code|密码' => 'require',
        ];
        $message = [

        ];
        $params = sign_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);


        if (empty($params['google_code'])) {
            return json(makeErrorData([], '请输入有效的谷歌验证码'));
        }
        $google = new GoogleCode();
        if (!$google->checkMchGoogleCode($this->mch_id, $params['google_code'], 'mch')) {
            return json(makeErrorData([], '谷歌验证码错误'));
        }
        $idsArray = explode(',', $params['ids']);
        if (empty($idsArray)) {
            return json(makeErrorData([], '参数错误'));
        }
        foreach ($idsArray as $item) {
            $tempId = \app\model\MchTransferMember::where('from_id', $this->mch_id)
                ->where('id', $item)
                ->value('id');
            if (empty($tempId)) {
                return json(makeErrorData([], '当前无法确认，请及时联系客服'));
            } else {
                $updata = [
                    'status'     => \app\model\MchTransferMember::CANCEL,
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                $number = \app\model\MchTransferMember::where('from_id', $this->mch_id)
                    ->where('id', $item)
                    ->update($updata);
                MchActionLog::addLog($this->mch_id, "取消内转账户", json_encode($params));
                if ($number > 0) {
                    return json(makeSuccessData([], '确认操作成功'));
                } else {
                    return json(makeErrorData([], '当前无法取消，请及时联系客服'));
                }
            }
        }
    }


    public function delMember()
    {
        $params = [
            'id'      => $this->request->param('id', null),
            'from_id' => $this->request->param('from_id', null),
        ];
        $rule = [
            'id' => 'require',
        ];
        $message = [

        ];
        $params = sign_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);

        $tempId = \app\model\MchTransferMember::where('from_id', $params['from_id'])
            ->where('status', \app\model\MchTransferMember::DEFAULT)
            ->where('id', $params['id'])
            ->value('id');
        if (empty($tempId)) {
            return json(makeErrorData([], '当前无法删除用户，重新选择'));
        }

        $number = \app\model\MchTransferMember::where('id', $params['id'])->delete();
        if ($number > 0) {
            return json(makeSuccessData([], '确认操作成功'));
        } else {
            return json(makeErrorData([], '当前无法确认'));
        }
    }

    /**
     * 商家确认
     * @return Json|void
     */
    public function confirm()
    {
        $params = [
            'ids'         => $this->request->param('ids', null),
            'google_code' => $this->request->param('google_code', ''),
        ];
        $rule = [
            'ids'                  => 'require',
            'google_code|谷歌验证' => 'require',
        ];
        $message = [

        ];
        $params = sign_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);


        if (empty($params['google_code'])) {
            return json(makeErrorData([], '请输入有效的谷歌验证码'));
        }
        $google = new GoogleCode();
        if (!$google->checkMchGoogleCode($this->mch_id, $params['google_code'], 'mch')) {
            return json(makeErrorData([], '谷歌验证码错误'));
        }
        $idsArray = explode(',', $params['ids']);
        if (empty($idsArray)) {
            return json(makeErrorData([], 't参数错误'));
        }

        foreach ($idsArray as $item) {

            $tempId = \app\model\MchTransferMember::where('from_id', $this->mch_id)
                ->where('id', $item)
                ->value('id');
            if (empty($tempId)) {
                return json(makeErrorData([], '当前无法确认，请及时联系客服'));
            } else {
                $updata = [
                    'status'     => 'confirmed',
                    'updated_at' => date('Y-m-d H:i:s'),
                    'confirm_at' => date('Y-m-d H:i:s')
                ];
                $number = \app\model\MchTransferMember::where('from_id', $this->mch_id)
                    ->where('id', $item)
                    ->update($updata);
                MchActionLog::addLog($this->mch_id, "确认内转账户", json_encode($params));
                if ($number > 0) {
                    return json(makeSuccessData([], '确认操作成功'));
                } else {
                    return json(makeErrorData([], '当前无法确认，请及时联系客服'));
                }
            }
        }
    }


    public function addMember()
    {        // 获取参数
        $params = [
            'from_id'     => $this->request->param('from_id', null),
            'to_ids'      => $this->request->param('to_ids', ''),
            'remark'      => $this->request->param('remark', ''),
            'google_code' => $this->request->param('google_code', ''),
        ];
        $rule = [
            'from_id'                => 'require',
            'to_ids'                 => "require",
            'google_code|谷歌验证码' => "require",

        ];
        $message = [

        ];
        $params = sign_filter($params);
        //        基础数据验证
        $this->validate($params, $rule, $message);


        if (\app\model\Config::getValueByKey('admin_action_google_verify')) {
            if (empty($params['google_code'])) {
                return json(makeErrorData([], '请输入有效的谷歌验证码'));
            }
            $google = new GoogleCode();
            if (!$google->checkMchGoogleCode($this->admin_id, $params['google_code'], 'admin')) {
                return json(makeErrorData([], '谷歌验证码错误'));
            }
        }
        unset($params['admin_password']);
        if (!empty($params['google_code'])) {
            unset($params['google_code']);
        }

        $idsArray = explode(',', $params['to_ids']);
        if (empty($idsArray)) {
            return json(makeErrorData([], 'to_ids参数错误'));
        }
        foreach ($idsArray as $item) {

//            验证账户的存在
            $info = \app\model\Mch::getMchInfoById($item);

            if ($info->isEmpty()) {
                return json(makeErrorData([], '商户:' . $item . '不存在,请核实后重试'));
            }

            $tempId = \app\model\MchTransferMember::where('from_id', $params['from_id'])
                ->where('to_id', $item)
                ->value('id');
            if (!empty($tempId)) {
                return json(makeErrorData([], '商户:' . $item . '已经在转账人中无需重复添加,请核实后重试'));
            }
        }

        $allData = [];
        foreach ($idsArray as $item) {
            $temp = [];
            $temp['created_at'] = date('Y-m-d H:i:s');
            $temp['from_id'] = $params['from_id'];
            $temp['to_id'] = $item;
            $allData[] = $temp;
        }
        \app\model\MchTransferMember::insertAll($allData);
        return json(makeSuccessData($idsArray, '操作成功'));
    }

    protected function initialize()
    {
        parent::initialize(); // TODO: Change the autogenerated stub

        $this->model = new \app\model\MchTransferMember();
    }


}
