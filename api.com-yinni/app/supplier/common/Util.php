<?php

namespace app\supplier\common;

class Util
{
    static function json_encode($inPut)
    {
        if (is_string($inPut)) {
            $text = $inPut;
            $text = str_replace('\\', '\\\\', $text);
            $text = str_replace(
                array(
                    "\r",
                    "\n",
                    "\t",
                    "\""
                ),
                array(
                    '\r',
                    '\n',
                    '\t',
                    '\\"'
                ),
                $text);
            $text = str_replace("\\/", "/", $text);
            return '"' . $text . '"';
        } else if (is_array($inPut) || is_object($inPut)) {
            $arr = array();
            $is_obj = is_object($inPut) || (array_keys($inPut) !== range(0, count($inPut) - 1));
            foreach ($inPut as $k => $v) {
                if ($is_obj) {
                    $arr[] = self::json_encode($k) . ':' . self::json_encode($v);
                } else {
                    $arr[] = self::json_encode($v);
                }
            }
            if ($is_obj) {
                $arr = str_replace("\\/", "/", $arr);
                return '{' . join(',', $arr) . '}';
            } else {
                $arr = str_replace("\\/", "/", $arr);
                return '[' . join(',', $arr) . ']';
            }
        } else {
            $inPut = str_replace("\\/", "/", $inPut);
            return $inPut . '';
        }
    }

    static function json_decode($json)
    {
        // 使用PHP内置的json_decode函数，避免eval安全风险
        $result = json_decode($json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            // 如果JSON解析失败，记录错误并返回空数组
            \think\facade\Log::write('JSON解析失败: ' . json_last_error_msg() . ' - 数据: ' . substr($json, 0, 100), 'error');
            return [];
        }
        return $result;
    }
}