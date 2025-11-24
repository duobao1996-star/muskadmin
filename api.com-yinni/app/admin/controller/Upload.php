<?php

namespace app\admin\controller;

use app\model\UploadLog;
use think\exception\ValidateException;
use think\facade\Filesystem;

class Upload extends AdminBase
{
    public function up()
    {
        // 开发关闭单点登录
        $uploadFile = \app\model\Config::getValueByKey('upload_file');
        if (empty($uploadFile)) {
            return json(makeErrorData([], '文件上传通道关闭'));
        }
        if (!$this->isAdmin() ) {
            return json(makeErrorData([], '非法操作'));
        }
        // 获取表单上传文件 例如上传了001.jpg
        $files = request()->file();
        if (empty($files)) {
            return json(makeErrorData([], '请上传文件'));
        }

        $domain = \app\model\Config::getValueByKey('admin_api_url');
        // 临时修复：如果配置为空或包含undefined，使用当前域名
        if (empty($domain) || strpos($domain, 'undefined') !== false) {
            $domain = 'https://ib4b227g68zc5ch1.idn.musk.shop';
        }
        $insertData = [];
        $config = Filesystem::getConfig();
        $resList = [];
        try {
            validate([
                'image' => 'fileSize:5242880|fileExt:jpg,jpeg,png'
            ],
                [
                    'image.fileSize' => "请上传小于5M的图片",
                    'image.fileExt'  => "请上传jpg,jpeg,png"
                ])
                ->check($files);
            foreach ($files['image'] as $file) {
//                dd($file);
                $savename = Filesystem::putFile('topic', $file);
                $temp = [];
                $temp['path'] = $config['disks'][$config['default']]['url'] . '/' . $savename;
                $temp['admin_id'] = $this->admin_id;
                $temp['created_at'] = date('Y-m-d H:i:s');
                $temp['size'] = $file->getSize();
                $insertData[] = $temp;
                $resList[] = [
                    'path' => $temp['path'],
                    'url'  => trim($domain, '/') . '/' . trim($temp['path'], '/'),
                ];

            }
        } catch (ValidateException $e) {

            return json(makeErrorData([], $e->getMessage()));
        }

        UploadLog::insertAll($insertData);

        return json(makeSuccessData($resList));

    }

}
