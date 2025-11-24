<?php

namespace app\model;

use app\exception\RunErrorException;
use RuntimeException;
use think\facade\Cache;
use think\Model;

class MchFengzu extends Model
{

    public static function getMchIdById($fengzu_id):array
    {
       $temp =  self::where('id',$fengzu_id)->value('mch_ids');
       if (empty($temp)) {
           return [];
       } else{
           $temp = explode(',',$temp);
       }
       return $temp;
    }
}
