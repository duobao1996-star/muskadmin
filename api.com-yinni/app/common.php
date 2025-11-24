<?php

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use think\Response;

// 应用公共文件
function makeSuccessData($data, $message = 'success')
{
    // 设置响应编码为UTF-8
    header('Content-Type: application/json; charset=utf-8');
    
    $result = [];
    $result['code'] = 200;
    $result['msg'] = $message;
    $result['data'] = (object)$data;
    return $result;
}


function makeErrorData($data, $message = 'error', $code = 400)
{
    // 设置响应编码为UTF-8
    header('Content-Type: application/json; charset=utf-8');
    
    $result = [];
    $result['code'] = $code;
    $result['msg'] = $message;
    $result['data'] = (object)$data;
    return $result;
}


function mkdirs($dir)
{
    return is_dir($dir) or (mkdirs(dirname($dir)) and mkdir($dir, 0777));
}

/**
 * 转图片
 * @param $base64String
 * @param $savePath
 * @return void
 */

function base64ToImage($base64String, $savePath)
{
    list($type, $data) = explode(';', $base64String);
    list(, $data) = explode(',', $data);
    $data = base64_decode($data);
    file_put_contents($savePath, $data);
}

function sign_filter($data)
{
    $data = array_filter($data, function ($val) {
        if (is_null($val)) {
            return false; // 排除null值
        }
        if (!is_array($val)) {
            return strlen($val) > 0; // 排除空字符串
        } else {
            return true; // 保留数组
        }
    });
    return $data;
}


/**
 * @param string $title 导出名称
 * @param array $head 标题[['标题'],['第二行第一个','第二行第二个']]
 * @param array $list 数据
 * @param array $list_field 那一列用那个字段,示例['id','name','age']
 * @param array $merge 合并,示例['A1:C1','A2:F2']
 * @param array $styles 样式,示例['A1'=>[...],'B2:F2'=>[...]]
 * @param array $decimals 保留两位小数的字段,与$list_field类似：['age']
 * @param boolean $isTotal 是否合计
 * @param array $text_field 那些字段需要转为文本,示例['id','name','age']
 */
function excelExport($title = "", $head = [], $list = [], $list_field = [], $merge = [], $styles = [], $decimals = [], $isTotal = true, $text_field = [], $returnFilePath = '')
{
    try {
        // 实例化Spreadsheet对象
        $spreadsheet = new Spreadsheet();
        $sheetMain = $spreadsheet->getsheet(0); // 设置主sheet
        $sheetMain->setTitle($title); // 设置sheet的名称
        $sheetMain->getPageSetup()->setHorizontalCentered(true);
        $sheetMain->getPageSetup()->setVerticalCentered(false);
        //合并
        foreach ($merge as $key => $val) {
            $sheetMain->mergeCells($val);
        }
        //设置头部标题
        $rowNum = 1;//行数
        $maxRank = 0;//最大列
        $widths = [];
        foreach ($head as $key => $val) {//第几行
            foreach ($val as $k => $v) {//第几列
                if ($maxRank < $k) {
                    $maxRank = $k;
                }

                $y = Coordinate::stringFromColumnIndex(bcadd($k, 1, 0));//根据列计算 列名  A B C D
                $sheetMain->setCellValue($y . $rowNum, $v);
                //设置标题样式
                $styleArray = [
                    'font'      => [
                        'bold' => true,
                        'size' => 18
                    ],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ];
                $sheetMain->getStyle($y . $rowNum)->applyFromArray($styleArray);
                //获取每列最大宽度,当有两行标题，第一行标题不计算宽度
                if (count($head) >= 2 && $k == 0 && count($list) > 0) {
                    continue;
                }

                if (isset($widths[$k]) && $widths[$k] < (strlen(iconv('utf-8', 'GB2312//IGNORE', $v)) + 6)) {
                    $widths[$k] = strlen(iconv('utf-8', 'GB2312//IGNORE', $v)) + 6;
                } else if (!isset($widths[$k])) {
                    $widths[$k] = strlen(iconv('utf-8', 'GB2312//IGNORE', $v)) + 6;
                }
            }
            $rowNum++;
        }
        $decimals_key = [];//合计对应的列
        $options = "//TRANSLIT"; //字段值为：增值税 – 附加税 导出报错 iconv(): Detected an illegal character in input string，解决办法
        //设置数据
        foreach ($list as $key => $val) {
            if (count($list_field) > 0) {
                foreach ($list_field as $k => $v) {
                    if (isset($val[$v])) {
                        if ($maxRank < $k) {
                            $maxRank = $k;
                        }
                        //获取每列最大宽度
                        if (isset($widths[$k]) && $widths[$k] < (strlen(iconv('utf-8', 'GB2312//IGNORE', $val[$v])) + 8)) {
                            $widths[$k] = strlen(iconv('utf-8', 'GB2312//IGNORE', $val[$v])) + 8;
                        } else if (!isset($widths[$k])) {
                            $widths[$k] = strlen(iconv('utf-8', 'GB2312//IGNORE', $val[$v])) + 8;
                        }
                        $y = Coordinate::stringFromColumnIndex(bcadd($k, 1, 0));//根据列计算 列名  A B C D
                        //设置文本
                        if (in_array($v, $text_field)) {
                            $sheetMain->getStyle($y . $rowNum)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                            $sheetMain->setCellValueExplicit($y . $rowNum, $val[$v], DataType::TYPE_STRING);
                        } else {
                            $sheetMain->setCellValue($y . $rowNum, $val[$v]);
                        }

                        //设置两位小数
                        if (in_array($v, $decimals)) {
                            $sheetMain->getStyle($y . $rowNum)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
                            $decimals_key[$v] = $k;
                        }

                    }
                }
            } else {
                if ($maxRank < $key) {
                    $maxRank = $key;
                }
                //获取每列最大宽度
                if (isset($widths[$key]) && $widths[$key] < (strlen(iconv('utf-8', 'GB2312//IGNORE', $val)) + 8)) {
                    $widths[$key] = strlen(iconv('utf-8', 'GB2312//IGNORE', $val)) + 8;
                } else if (!isset($widths[$key])) {
                    $widths[$key] = strlen(iconv('utf-8', 'GB2312//IGNORE', $val)) + 8;
                }
                //当一维数组处理
                $y = Coordinate::stringFromColumnIndex(bcadd($key, 1, 0));//根据列计算 列名  A B C D
                $sheetMain->setCellValue($y . $rowNum, $val);
            }
            $rowNum++;
        }

        if (count($decimals) <= 0 || !$isTotal) {
            $rowNum -= 1;
        } else {
            //设置合计列
            $is_one = false;//A列是否有合计数据
            foreach ($decimals_key as $key => $val) {
                if ($val == 0) {
                    $is_one = true;
                }
                $y = Coordinate::stringFromColumnIndex(bcadd($val, 1, 0));//根据列计算 列名  A B C D
                $sheetMain->setCellValue($y . $rowNum, '=sum(' . $y . (count($head) + 1) . ':' . $y . ($rowNum - 1) . ')');
                $sheetMain->getStyle($y . $rowNum)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
            }
            if (!$is_one && count($decimals_key) > 0) {
                $sheetMain->setCellValue('A' . $rowNum, 'TOTAL：');
                $sheetMain->getStyle('A' . $rowNum)->applyFromArray(['alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]]);
            }
        }
        //设置公共样式
        $maxRankStr = Coordinate::stringFromColumnIndex(bcadd($maxRank, 1, 0));
        $sheetMain->getStyle('A1:' . $maxRankStr . $rowNum)->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);//自动换行+垂直居中
        $sheetMain->getStyle('A2:' . $maxRankStr . $rowNum)->getFont()->setName('SimSun')->setSize(11);
        //设置边框
        $borderStyle = array(
            'borders' => array(
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN
                ]
            ),
        );
        $sheetMain->getStyle('A1:' . $maxRankStr . $rowNum)->applyFromArray($borderStyle);
        // 设置要自动调整宽度的行
        foreach ($widths as $key => $val) {
            $y = Coordinate::stringFromColumnIndex(bcadd($key, 1, 0));//根据列计算 列名  A B C D
            $sheetMain->getColumnDimension($y)->setWidth($val);
        }
        //设置行高
        for ($i = 1; $i <= $rowNum; $i++) {
            //只有一行标题
            if (count($head) == 1 && $i == 1) {
                $sheetMain->getRowDimension($i)->setRowHeight(30);
            } else if (count($head) >= 2) {
                if ($i == 1) {
                    $sheetMain->getRowDimension($i)->setRowHeight(30);
                } else if ($i <= count($head)) {
                    $sheetMain->getRowDimension($i)->setRowHeight(25);
                } else {
                    $sheetMain->getRowDimension($i)->setRowHeight(20);
                }
            } else {
                $sheetMain->getRowDimension($i)->setRowHeight(20);
            }
        }
        //设置样式
        foreach ($styles as $key => $val) {
            $sheetMain->getStyle($key)->applyFromArray($val);
        }

        //定义文件名称，需要带有定义的后缀名
        $filename = $title . '.xlsx';
        if (ob_get_level() > 0) {
            ob_end_clean(); // 清理并关闭缓冲区
        }
        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        if ($returnFilePath) {
            // 创建临时文件并将数据写入其中
            $writer->save($returnFilePath);
            return $returnFilePath;
        }
        // 创建临时文件并将数据写入其中
        $tempFile = tempnam(sys_get_temp_dir(), 'excel_');
        $writer->save($tempFile);

        // 构建响应对象
        $response = Response::create(file_get_contents($tempFile), 'html', 200)
            ->contentType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->header([
                'Content-Disposition' => 'attachment; filename="' . urlencode($filename) . '"',
                'Cache-Control'       => 'max-age=0;filename="' . urlencode($filename) . '"'
            ]);

        // 删除临时文件
        unlink($tempFile);

        return $response;
    } catch (Exception $e) {
        throw new Exception($e->getMessage());
    }
}

/**
 * 获取代理配置
 * @return string[]
 */
function getProxy()
{
    $dev = env('app.LOCAL_DEV', 0);
    $forceDevMode = config('app.force_dev_mode', false);
    
    if ($dev || $forceDevMode) {
        $ip = env('app.local_proxy', '192.168.1.66');
        
        // 检查代理是否可用，如果不可用则跳过代理
        $proxyUrl = 'http://' . $ip . ':7890';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $proxyUrl);
        curl_setopt($ch, CURLOPT_PROXY, $proxyUrl);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        
        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        // 如果代理连接失败，返回空数组（不使用代理）
        if (!empty($error) || $httpCode === 0) {
            \think\facade\Log::warning('代理服务器不可用，跳过代理: ' . $ip . ':7890 错误: ' . $error);
            return [];
        }
        
        return [
            'http'  => 'http://' . $ip . ':7890',
            // Use this proxy with "http"
            'https' => 'http://' . $ip . ':7890',
            // Use this proxy with "https",
        ];
    } else {
        return [];
    }
}


function getRealIp()
{
    // 先获取 REMOTE_ADDR（TCP层，无法伪造）
    $remoteAddr = request()->ip();
    $header = request()->header();
    
    // 优先检查 X-Forwarded-For（即使 REMOTE_ADDR 是公网IP，也可能在负载均衡器后面）
    // 只处理 X-Forwarded-For（ELB会追加真实IP）
    // 不再信任 CF-Connecting-IP 和 X-Real-IP（可被客户端伪造）
    if (!empty($header['x-forwarded-for'])) {
        $ips = array_map('trim', explode(',', $header['x-forwarded-for']));
        
        // 过滤出有效的公网IP
        $publicIps = array_values(array_filter($ips, function($ip) {
            return !isPrivateIP($ip) && filter_var($ip, FILTER_VALIDATE_IP);
        }));
        
        if (!empty($publicIps)) {
            // 关键：取最后一个公网IP（ELB追加的真实客户端IP）
            // 如果客户端伪造了 X-Forwarded-For: 8.219.0.224
            // ELB会追加成: X-Forwarded-For: 8.219.0.224, 167.179.49.12
            //                              ↑伪造的      ↑真实的
            $realClientIp = end($publicIps);
            
            // 记录警告（如果有多个公网IP）
            if (count($publicIps) > 1) {
                \think\facade\Log::write(
                    "XFF含多个公网IP (前面可能是伪造): " . json_encode($publicIps) . 
                    " | 商户: " . (request()->param('mch_id') ?? 'unknown') .
                    " | 返回最后一个: {$realClientIp}",
                    'warning'
                );
            }
            
            return $realClientIp;
        }
    }
    
    // 判断是否为内网IP（来自负载均衡器/代理）
    if (isPrivateIP($remoteAddr)) {
        // 没有有效的公网IP，返回 REMOTE_ADDR
        return $remoteAddr;
    }
    
    // 公网IP且没有 X-Forwarded-For，直接返回 REMOTE_ADDR
    return $remoteAddr;
}

/**
 * 判断是否为内网IP
 * @param string $ip
 * @return bool
 */
function isPrivateIP($ip)
{
    if (empty($ip) || !filter_var($ip, FILTER_VALIDATE_IP)) {
        return true;
    }
    
    // 使用PHP内置过滤器检查私有IP和保留IP
    return !filter_var(
        $ip,
        FILTER_VALIDATE_IP,
        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
    );
}


function checkIpAllow($string, $ip)
{

    $string = trim($string);
    // 处理换行符和空格，统一转换为逗号分隔
    $newText = preg_replace('/\r\n|\r|\n|\s+/', ',', $string);
    $allArray = explode(',', $newText);
    $allArray = array_map(function ($item) {
        return trim($item);
    }, $allArray);
    // 过滤空值
    $allArray = array_filter($allArray);
    
    if (!in_array($ip, $allArray)) {
        return false;

    } else {
        return true;
    }

}

/**
 * 随机数字
 * @param $length
 * @return string
 */
function generateRandomNumber($length = 11)
{
    $number = '';
    for ($i = 0; $i < $length; $i++) {
        $number .= mt_rand(1, 9); // 生成单个随机数字
    }
    return $number;
}

/**
 * 随机名字
 * @param $length
 * @return string
 */
function generateRandomName($length = 8)
{
    $letters = 'abcdefghijklmnopqrstuvwxyz'; // 小写字母集合
    $name = '';
    for ($i = 0; $i < $length; $i++) {
        $name .= $letters[mt_rand(0, strlen($letters) - 1)]; // 随机选择一个字母
    }
    return $name;
}

//获取毫秒时间
function getMicroDatetime()
{
    // 获取当前时间的微秒部分
    $microtime = microtime(true);

// 转换为日期格式并保留毫秒
    return date('Y-m-d H:i:s', (int)$microtime) . '.' . substr((string)($microtime - (int)$microtime), 2, 3);

}


function validateCPF($cpf)
{
    // 移除格式字符（点和破折号）
    $cpf = preg_replace('/[^0-9]/is', '', $cpf);

    // 检查CPF长度是否为11位
    if (strlen($cpf) != 11) {
        return false;
    }

    // 如果CPF全是相同数字，则不是有效CPF
    if (preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }

    // 计算并验证第一个校验位
    for ($i = 0, $j = 10, $soma = 0; $i < 9; $i++, $j--) {
        $soma += $cpf[$i] * $j;
    }
    $digito1 = $soma % 11 < 2 ? 0 : 11 - $soma % 11;

    // 计算并验证第二个校验位
    for ($i = 0, $j = 11, $soma = 0; $i < 10; $i++, $j--) {
        $soma += $cpf[$i] * $j;
    }
    $digito2 = $soma % 11 < 2 ? 0 : 11 - $soma % 11;

    // 返回校验结果
    return $cpf[9] == $digito1 && $cpf[10] == $digito2;
}
#元转分
function yuanzhuanfen($number)
{
    return (int)bcmul($number, 100);
}


function isSimplePassword($password) {
    // 规则 1：长度至少为6位
    if (strlen($password) < 6) {
        return true;
    }

    // 规则 2：是否在常见弱密码列表中
    $weakPasswords = [
        '123456',
        '12345678',
        '123456789',
        '1234567890',
        '12345',
        '111111',
        '000000',
        'abc123',
        'password',
        '123123',
        'qwerty',
        'qwerty123',
        '1q2w3e4r',
        'admin',
        'letmein',
        'iloveyou',
        'welcome',
        'passw0rd',
        'password1',
        'asdfgh',
        'zxcvbnm',
        'test123',
        'user',
        'root',
    ];
    if (in_array($password, $weakPasswords)) {
        return true;
    }

    // 规则 3：只包含数字或字母，不包含其他符号（过于简单）
    if (ctype_digit($password) || ctype_alpha($password)) {
        return true;
    }

    return false; // 不是简单密码
}

/**
 * 生成线程唯一的ID（用于锁的细粒度控制）
 * @return string
 */
function thread_unique_id() {
    return md5(getmypid() . microtime(true) . mt_rand(1000, 9999));
}



if (!function_exists('PP')) {
    /**
     * 简单的终端美化打印（不落盘日志）
     *
     * @param mixed  $data 要打印的内容
     * @param string $tag  标题/标签
     * @return void
     */
    function PP($data, string $tag = 'DEBUG'): void
    {
        $time = date('Y-m-d H:i:s');
        $divider = str_repeat('=', 20);
        $header = PHP_EOL . $divider . " {$tag} @ {$time} " . $divider . PHP_EOL;
        
        if (is_scalar($data) || $data === null) {
            $body = (string)$data;
        } else {
            $body = print_r($data, true);
        }
        
        $footer = PHP_EOL . str_repeat('-', strlen($divider) * 2 + strlen($tag) + 4) . PHP_EOL;
        echo $header . $body . $footer;
    }
}

