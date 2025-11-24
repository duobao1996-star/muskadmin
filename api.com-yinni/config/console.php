<?php
// +----------------------------------------------------------------------
// | 控制台配置
// +----------------------------------------------------------------------
return [
    // 指令定义
    'commands' => [
        'exportxlxs' => 'app\command\exportXLSX',
        'supyeji' => 'app\command\Spuyeji',
        'Tgmessageagain' => 'app\command\Tgmessageagain',
        'orders:move-to-history' => 'app\command\MoveOrdersToHistory',
        'orders:trigger-migration' => 'app\command\TriggerOrderMigration',
        
        // Cashy银行映射相关命令
        'cashy:test-connection' => 'app\command\TestCashyConnection',
        'cashy:get-bank-list' => 'app\command\GetCashyBankList',
        'cashy:query-bank-list' => 'app\command\QueryCashyBankList',
        'cashy:generate-mapping-sql' => 'app\command\GenerateCashyBankMappingSQL',
        'cashy:generate-full-mapping-sql' => 'app\command\GenerateFullCashyBankMappingSQL',
        'cashy:sync-bank-mapping' => 'app\command\SyncCashyBankMapping',
        
        // TG消息修复命令
        'fix:tg-messages' => 'app\command\FixTgMessages',
        
        // 供应商余额更新命令
        'update:supplier:balance' => 'app\command\UpdateSupplierBalance',
    ],
];
