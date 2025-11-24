<?php
/**
 * 查看最新的debug日志
 */

$logDir = __DIR__ . '/runtime/log';
$today = date('Ymd');
$currentMonth = date('Ym');

// 查找今天的debug日志文件
$debugLogPath = "{$logDir}/{$currentMonth}/{$today}_debug.log";

if (!file_exists($debugLogPath)) {
    $debugLogPath = "{$logDir}/{$currentMonth}/" . date('d') . "_debug.log";
}

echo "========================================\n";
echo "查看Debug日志\n";
echo "========================================\n";
echo "日志文件: {$debugLogPath}\n\n";

if (file_exists($debugLogPath)) {
    echo "最新50行日志:\n";
    echo "----------------------------------------\n";
    
    // 读取最后50行
    $lines = file($debugLogPath);
    $lastLines = array_slice($lines, -50);
    
    foreach ($lastLines as $line) {
        echo $line;
    }
} else {
    echo "❌ 日志文件不存在\n";
    echo "尝试查找其他日志文件...\n\n";
    
    // 列出所有可能的日志文件
    if (is_dir("{$logDir}/{$currentMonth}")) {
        $files = scandir("{$logDir}/{$currentMonth}");
        echo "当前月份的日志文件:\n";
        foreach ($files as $file) {
            if ($file != '.' && $file != '..') {
                echo "- {$file}\n";
            }
        }
    }
}

echo "\n========================================\n";
echo "提示: 运行测试脚本后，重新执行此脚本查看日志\n";
echo "========================================\n";

