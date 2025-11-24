<?php

namespace app\service;

class BankCodeConverter
{
     /**
     * 银行编码映射
     * 平台编码 => [供应商编码映射]
     */
    private static $bankMapping = [

        'ABC' => [ // HAGAKITA
            'owen' => 'IDRBANK078',  // HAGAKITA
            'cb' => 'BANK HAGAKITA',
            'zepay' => '11117',  // Zepay Bank Hagakita
        ],
        'ANAK' => [ //ARTA NIAGA KENCANA
            'owen' => 'IDRBANK013',  // ARTA NIAGA KENCANA
            'cb' => 'BANK ARTA NIAGA KENCANA',
            'zepay' => '10072',  // Zepay BANK ARTA NIAGA KENCANA
        ],
        'ANTAR' => [//DKI Jakarta Jakarta
            'owen' => 'IDRBANK047',  // DKI Jakarta
            'cb' => 'BANK DKI',  // 修复：统一为 'BANK DKI'
            'cashy' => '122',  // Cashy DKI Jakarta bankId,
            'toppay' => 'IDN0033',  // Toppay IDN0033
        ],
        'ANZ' => [//PT BANK ANZ INDONESIA
            'owen' => 'IDRBANK235',  // PT BANK ANZ INDONESIA
            'cashy' => '14',  // Cashy ANZ Indonesia bankId
            'cb' => 'ANZ PANIN BANK',
            'zepay' => '11109',  // Zepay Bank ANZ Indonesia (also supports 11527 for PT BANK ANZ INDONESIA)
            'toppay' => 'IDN0024',  // Toppay IDN0024
        ],
        'ARTHA' => [//BPD DIY
            'owen' => 'IDRBANK005',  // BPD DIY
            'cb' => 'BPD DIY',
            'transafe' => 'BPD_YOGYAKARTA',  // Transafe BPD_YOGYAKARTA dstCode,
            'zepay' => '11153',  // Zepay BPD DIY (also supports 11270 for Bank Pembangunan Daerah (BPD DIY) and 11286 for PT BPD DIY - UUS)
            'toppay' => 'IDN0034',  // Toppay IDN0034
        ],
        'ARTOS' => [//BANK OF CHINA LIMITED	
            'owen' => 'IDRBANK006',  // BANK OF CHINA LIMITED
            'cb' => 'BANK OF CHINA LIMITED',
            'zepay' => '11205',  // Zepay BANK OF CHINA LIMITED
            'cashy' => '34',  // Cashy Bank of China Limited bankId
        ],
        'BANK051' => [//BPD JAMBI
            'owen' => 'IDRBANK007',  // BPD JAMBI
            'cb' => 'BPD JAMBI',
            'cashy' => '46',  // Cashy Pembangunan Daerah Jambi bankId,
            'zepay' => '11164',  // Zepay BPD Jambi (also supports 11529 for PT. BPD JAMBI UUS and 11530 for PT. BPD JAMBI)
            'toppay' => 'IDN0037',  // Toppay IDN0037
        ],
        'BANK052' => [ //BPD ACEH	
            'owen' => 'IDRBANK052',  // BPD ACEH
            'cb' => 'BPD ACEH',
            'cashy' => '31',  // Cashy Pembangunan Daerah Aceh bankId,
            'zepay' => '11206',  // Zepay BPD ACEH
            'toppay' => 'IDN0039',  // Toppay IDN0039
        ],
        'BANK053' => [ //SUMUT
            'owen' => 'IDRBANK053',  // SUMUT
            'cb' => 'BANK SUMUT',  // 修复：统一为 'BANK SUMUT'
            'cashy' => '56',  // Cashy Pembangunan Daerah Sumatera Utara bankId,
            'zepay' => '11278',  // Zepay BPD SUMATERA UTARA (also supports 11519 for PT.BPD SUMATERA UTARA UUS and 11520 for PT. BPD SUMATERA UTARA)
            'toppay' => 'IDN0041',  // Toppay IDN0041
        ],
        'BANK054' => [ //
            'owen' => 'IDRBANK054',  // NAGARI
            'transafe' => 'BPD_SUMATERA_BARAT',  // Transafe BPD_SUMATERA_BARAT dstCode
            'cb' => 'NAGARI',
            'zepay' => '11208',  // Zepay BANK NAGARI (also supports 11267 for BANK PEMBANGUNAN DAERAH SUMATERA BARAT and 11279 for BPD SUMBAR)
            'toppay' => 'IDN0042',  // Toppay IDN0042
        ],
        'BANK056' => [ //SUMSEL
            'owen' => 'IDRBANK012',  // SUMSEL
            'cb' => 'SUMSEL',
            'zepay' => '11209',  // Zepay BANK SUMSEL
            'toppay' => 'IDN0045',  // Toppay IDN0045
        ],
        'BANK057' => [ //LAMPUNG
            'owen' => 'IDRBANK013',  // LAMPUNG
            'cb' => 'LAMPUNG',
            'toppay' => 'IDN0047',  // Toppay IDN0047
            'cashy' => '33',  // Cashy Pembangunan Daerah Lampung bankId
            'zepay' => '11170',  // Zepay Bank Lampung (also supports 11528 for PT BPD LAMPUNG)
        ],
        'BANK058' => [//BPD KALSEL
            'owen' => 'IDRBANK058',  // BPD KALSEL
            'cb' => 'BPD KALSEL',
            'cashy' => '41',  // Cashy Pembangunan Daerah Kalimantan Selatan bankId ,
            'zepay' => '11210',  // Zepay BPD KALSEL (also supports 11266 for BANK PEMBANGUNAN DAERAH KALSEL and 11285 for PT. BPD KALIMANTAN SELATAN UUS)
            'toppay' => 'IDN0048',  // Toppay IDN0048
        ],
        'BANK059' => [//BPD KALIMANTAN BARAT
            'owen' => 'IDRBANK015',  // BPD KALIMANTAN BARAT
            'cb' => 'BPD KALIMANTAN BARAT',
            'zepay' => '11211',  // Zepay BPD KALIMANTAN BARAT (also supports 11283 for PT. BPD KALIMANTAN BARAT UUS)
            'toppay' => 'IDN0049',  // Toppay IDN0049
        ],
        'BANK060' => [
            'owen' => 'IDRBANK016',  // BPD KALTIM
            'cb' => 'BPD KALTIM',
            'cashy' => '67',  // Cashy Pembangunan Daerah Kalimantan Timur,
            'zepay' => '11169',  // Zepay Bank Kalimantan Barat (also supports 11212 for BPD KALTIM)
            'toppay' => 'IDN0050',  // Toppay IDN0050
        ],
        'BANK061' => [//BPD KALTENG
            'owen' => 'IDRBANK017',  // BPD KALTENG
            'cb' => 'BPD KALTENG',
            'zepay' => '11144',  // Zepay Bank Kalteng (also supports 11213 and 11531 for PT. BPD KALIMANTAN TENGAH)
            'toppay' => 'IDN0051',  // Toppay IDN0051
        ],
        'BANK062' => [//BPD SULSEL
            'owen' => 'IDRBANK018',  // BPD SULSEL
            'cb' => 'BPD SULSEL',
            'zepay' => '11214',  // Zepay BPD SULSEL
        ],
        'BANK063' => [//SULUT
            'owen' => 'IDRBANK019',  // SULUT
            'cb' => 'SULUT',
            'transafe' => 'BPD_SULAWESI_UTARA',  // Transafe BPD_SULAWESI_UTARA dstCode,
            'zepay' => '11193',  // Zepay Bank Sulut Gorontalo (also supports 11524 for PT. BPD SULUT GORONTALO)
            'toppay' => 'IDN0053',  // Toppay IDN0053
        ],
        'BANK064' => [//BPD NTB
            'owen' => 'IDRBANK064',  // BPD NTB
            'cb' => 'BPD NTB',
            'cashy' => '53',  // Cashy Pembangunan Daerah Nusa Tenggara Barat bankId,
            'zepay' => '11215',  // Zepay BPD NTB (also supports 11280 for BPD NUSA TENGGARA BARAT)
            'toppay' => 'IDN0054',  // Toppay IDN0054
        ],
        'BANK065' => [//BPD BALI
            'owen' => 'IDRBANK065',  // BPD BALI
            'cb' => 'BPD BALI',
            'zepay' => '11102',  // Zepay BPD Bali (also supports 11265 for BANK PEMBANGUNAN DAERAH BALI)
        ],
        'BANK066' => [//NTT
            'owen' => 'IDRBANK066',  // NTT
            'cb' => 'NTT',
            'cashy' => '49',  // Cashy Pembangunan Daerah Nusa Tenggara Timur bankId,
            'zepay' => '11130',  // Zepay Bank NTT
            'toppay' => 'IDN0057',  // Toppay IDN0057
        ],
        'BANK067' => [//MALUKU
            'owen' => 'IDRBANK067',  // MALUKU
            'cb' => 'MALUKU',
            'cashy' => '30',  // Cashy Pembangunan Daerah Maluku bankId,
            'zepay' => '11171',  // Zepay Bank Maluku Malut
            'toppay' => 'IDN0058',  // Toppay IDN0058
        ],
        'BANK068' => [//BPD PAPUA
            'owen' => 'IDRBANK068',  // BPD PAPUA
            'cb' => 'BPD PAPUA',
            'zepay' => '11184',  // Zepay Bank Papua (also supports 11216)
            'toppay' => 'IDN0059',  // Toppay IDN0059
        ],
        'BANK069' => [//BENGKULU
            'owen' => 'IDRBANK069',  // BENGKULU
            'cb' => 'BENGKULU',
            'cashy' => '42',  // Cashy Pembangunan Daerah Bengkulu bankId,
            'zepay' => '11217',  // Zepay BANK BENGKULU (also supports 11268 for BPD BENGKULU)
            'toppay' => 'IDN0060',  // Toppay IDN0060
        ],
        'BANK070' => [ //BPD SULAWESI TENGAH
            'owen' => 'IDRBANK070',  // BPD SULAWESI TENGAH
            'cb' => 'BPD SULAWESI TENGAH',
            'zepay' => '11192',  // Zepay Bank Sulawesi Tengah (also supports 11218 and 11506 for PT BPD SULAWESI TENGAH)
        ],
        'BANK071' => [ //SULTRA
            'owen' => 'IDRBANK071',  // SULTRA
            'cb' => 'SULTRA',
            'transafe' => 'BPD_SULAWESI_TENGGARA',  // Transafe BPD_SULAWESI_TENGGARA dstCode
            'cashy' => '48',  // Cashy Pembangunan Daerah Sulawesi Tenggara bankId,
            'zepay' => '11134',  // Zepay Bank Sultra (also supports 11282 for BPD SULAWESI TENGGARA and 11523 for PT. BPD SULAWESI TENGGARA)
            'toppay' => 'IDN0062',  // Toppay IDN0062
        ],
        'BANK072' => [ //NUSANTARA PARAHYANGAN
            'owen' => 'IDRBANK072',  // NUSANTARA PARAHYANGAN
            'cb' => 'NUSANTARA PARAHYANGAN',
            'cashy' => '36',  // Cashy Nusantara Parahyangan bankId,
            'zepay' => '11182',  // Zepay Bank Nusantara Parahyangan
            'toppay' => 'IDN0117',  // Toppay IDN0117
        ],
        'BANK073' => [ //SWADESI
            'owen' => 'IDRBANK073',  // SWADESI
            'cb' => 'SWADESI',
            'zepay' => '11219',  // Zepay BANK SWADESI
        ],
        'BANK074' => [ //MUAMALAT
            'owen' => 'IDRBANK030',  // MUAMALAT
            'cb' => 'MUAMALAT',
            'cashy' => '20',  // Cashy Muamalat bankId
            'zepay' => '11198',  // Zepay BANK MUAMALAT
        ],
        'BANK081' => [//BANK HARMONI INTERNATIONAL
            'owen' => 'IDRBANK031',  // BANK HARMONI INTERNATIONAL
            'cb' => 'BANK HARMONI INTERNATIONAL',
            'zepay' => '11119',  // Zepay Bank Harmoni International
        ],
        'BANK082' => [//KESAWAN
            'owen' => 'IDRBANK032',  // KESAWAN
            'cb' => 'KESAWAN',
            'zepay' => '11220',  // Zepay BANK KESAWAN
        ],
        'BANK083' => [//BANK TABUNGAN NEGARA (PERSERO)
            'owen' => 'IDRBANK033',  // BANK TABUNGAN NEGARA (PERSERO)
            'cb' => 'BANK TABUNGAN NEGARA (PERSERO)',
            'zepay' => '10079',  // Zepay BANK TABUNGAN NEGARA (PERSERO) (also supports 11221 and 11289 for PT. BANK TABUNGAN NEGARA UUS)
        ],
        'BANK084' => [//BANK HIMPUNAN SAUDARA 1906, TBK.
            'owen' => 'IDRBANK034',  // BANK HIMPUNAN SAUDARA 1906, TBK.
            'cb' => 'BANK HIMPUNAN SAUDARA 1906, TBK.',
            'zepay' => '11120',  // Zepay Bank Himpunan Saudara 1906 (also supports 11222)
        ],
        'BANK085' => [//TABUNGAN PENSIUNAN NASIONAL
            'owen' => 'IDRBANK035',  // TABUNGAN PENSIUNAN NASIONAL
            'cb' => 'TABUNGAN PENSIUNAN NASIONAL',
            'zepay' => '11223',  // Zepay BANK TABUNGAN PENSIUNAN NASIONAL
        ],
        'BANK086' => [//SWAGUNA
            'owen' => 'IDRBANK036',  // SWAGUNA
            'cb' => 'SWAGUNA',
            'zepay' => '11135',  // Zepay Bank Swaguna
        ],
        'BANK087' => [//MEGA
            'owen' => 'IDRBANK037',  // MEGA
            'cb' => 'MEGA',
            'cashy' => '9',  // Cashy Mega bankId
        ],
        'BANK088' => [ //BUKOPIN
            'owen' => 'IDRBANK038',  // BUKOPIN
            'cb' => 'BUKOPIN',
            'cashy' => '5',  // Cashy Bukopin bankId
        ],
        'BANK089' => [ //BISNIS INTERNASIONAL
            'owen' => 'IDRBANK039',  // BISNIS INTERNASIONAL
            'cb' => 'BISNIS INTERNASIONAL',
            'cashy' => '35',  // Cashy Bisnis International bankId
            'zepay' => '11139',  // Zepay Bank Bisnis Internasional
        ],
        'BANK090' => [ //JASA JAKARTA
            'owen' => 'IDRBANK040',  // JASA JAKARTA
            'cb' => 'JASA JAKARTA',
            'cashy' => '80',  // Cashy Jasa Jakarta bankId,
            'zepay' => '11165',  // Zepay Bank Jasa Jakarta (also supports 11526 for PT BANK SHINHAN INDONESIA)
            'toppay' => 'IDN0082',  // Toppay IDN0082
        ],
        'BANK091' => [ //BUMIPUTERA
            'owen' => 'IDRBANK041',  // BUMIPUTERA
            'cb' => 'BUMIPUTERA',
            'zepay' => '11111',  // Zepay Bank MNC / Bank Bumiputera
        ],'BANK092' => [ //YUDHA BHAKTI
            'owen' => 'IDRBANK042',  // YUDHA BHAKTI
            'cb' => 'YUDHA BHAKTI',
            'cashy' => '105',  // Cashy Yudha Bhakti bankId,
            'zepay' => '10084',  // Zepay BANK_YUDHA (also supports 11224)
            'toppay' => 'IDN0085',  // Toppay IDN0085
        ],
        'BANK093' => [ //MITRANIAGA
            'owen' => 'IDRBANK043',  // MITRANIAGA
            'cb' => 'MITRANIAGA',
            'cashy' => '82',  // Cashy Mitraniaga bankId
            'zepay' => '11225',  // Zepay BANK MITRANIAGA
        ],
        'BANK094' => [ //AGRO NIAGA
            'owen' => 'IDRBANK044',  // AGRO NIAGA
            'cb' => 'AGRO NIAGA',
            'zepay' => '11226',  // Zepay BANK AGRO NIAGA
        ],
        'BANK095' => [ //INDOMONEX
            'owen' => 'IDRBANK045',  // INDOMONEX
            'cb' => 'INDOMONEX'
        ],
        'BANK096' => [ //ROYAL INDONESIA
            'owen' => 'IDRBANK046',  // ROYAL INDONESIA
            'cb' => 'ROYAL INDONESIA',
            'zepay' => '10087',  // Zepay ROYAL (also supports 11189)
            'toppay' => 'IDN0088',  // Toppay IDN0088
        ],
        'BANK097' => [ //BANK SYARIAH MEGA
            'owen' => 'IDRBANK047',  // BANK SYARIAH MEGA
            'cb' => 'BANK SYARIAH MEGA',
            'cashy' => '146',  // Cashy Bank Syariah Mega bankId,
            'zepay' => '11175',  // Zepay Bank Syariah Mega
            'toppay' => 'IDN0090',  // Toppay IDN0090
        ],
        'BANK098' => [ //INA PERDANA
            'owen' => 'IDRBANK048',  // INA PERDANA
            'cb' => 'INA PERDANA',
            'cashy' => '107',  // Cashy INA Perdana bankId,
            'zepay' => '11122',  // Zepay Bank Ina Perdana
            'toppay' => 'IDN0096',  // Toppay IDN0096
        ],
        'BANK099' => [ //PRIMA MASTER BANK
            'owen' => 'IDRBANK049',  // PRIMA MASTER BANK
            'cb' => 'PRIMA MASTER BANK',
            'cashy' => '78',  // Cashy Prima Master Bank bankId
            'zepay' => '11185',  // Zepay Prima Master Bank
        ],'BANK100' => [ //PERSYARIKATAN INDONESIA    
            'owen' => 'IDRBANK100',  // PERSYARIKATAN INDONESIA
            'cb' => 'PERSYARIKATAN INDONESIA',
            'zepay' => '11132',  // Zepay Bank Persyarikatan Indonesia
            'toppay' => 'IDN0100',  // Toppay IDN0100
        ],
        'BANK101' => [ //AKITA
            'owen' => 'IDRBANK051',  // AKITA
            'cb' => 'AKITA',
            'zepay' => '11106',  // Zepay Bank Akita
        ],
        'BANK102' => [ //DIPO INTERNATIONAL
            'owen' => 'IDRBANK102',  // DIPO INTERNATIONAL
            'cb' => 'DIPO INTERNATIONAL',
            'zepay' => '11183',  // Zepay Bank Dipo International (Bank Sahabat Sampoerna)
        ],
        'BANK103' => [ //NOBU
            'owen' => 'IDRBANK103',  // NOBU
            'cb' => 'NOBU',
            'zepay' => '11227',  // Zepay BANK NOBU
        ],
        'BANK104' => [ //KESEJAHTERAAN EKONOMI
            'owen' => 'IDRBANK104',  // KESEJAHTERAAN EKONOMI
            'cb' => 'KESEJAHTERAAN EKONOMI',
            'zepay' => '11228',  // Zepay BANK KESEJAHTERAAN EKONOMI
            'cashy' => '5',
        ],
        'BANK105' => [ //ARTOS IND
            'owen' => 'IDRBANK055',  // ARTOS IND
            'cb' => 'ARTOS IND',
            'cashy' => '34',  // Cashy Artos Indonesia bankId
            'zepay' => '10083',  // Zepay BANK ARTOS IND
        ],
        'BANK106' => [ //PURBA DANARTA
            'owen' => 'IDRBANK106',  // PURBA DANARTA
            'cb' => 'PURBA DANARTA',
            'zepay' => '11147',  // Zepay Bank Purba Danarta
        ],
        'BANK107' => [ //MULTI ARTA SENTOSA
            'owen' => 'IDRBANK057',  // MULTI ARTA SENTOSA
            'cb' => 'MULTI ARTA SENTOSA',
            'cashy' => '96',  // Cashy Multi Arta Sentosa bankId,
            'zepay' => '11179',  // Zepay Bank Multi Arta Sentosa
            'toppay' => 'IDN0102',  // Toppay IDN0102
        ],
        'BANK108' => [ //MAYORA
            'owen' => 'IDRBANK108',  // MAYORA
            'cb' => 'MAYORA',
            'cashy' => '90',  // Cashy Mayora Indonesia bankId,
            'zepay' => '11174',  // Zepay Bank Mayora Indonesia
            'toppay' => 'IDN0103',  // Toppay IDN0103
        ],
        'BANK109' => [ //INDEX SELINDO
            'owen' => 'IDRBANK109',  // INDEX SELINDO
            'cb' => 'INDEX SELINDO',
            'cashy' => '81',  // Cashy Index Selindo bankId,
            'zepay' => '11163',  // Zepay Bank Index Selindo
            'toppay' => 'IDN0104',  // Toppay IDN0104
        ],
        'BANK110' => [ //VICTORIA INTERNATIONAL
            'owen' => 'IDRBANK060',  // VICTORIA INTERNATIONAL
            'cb' => 'VICTORIA INTERNATIONAL',
            'zepay' => '11229',  // Zepay BANK VICTORIA INTERNATIONALI (also supports 11299 for PT. BANK VICTORIA INTERNATIONAL)
        ],
        'BANK111' => [ //EKSEKUTIF
            'owen' => 'IDRBANK061',  // EKSEKUTIF
            'cb' => 'EKSEKUTIF',
            'zepay' => '11230',  // Zepay BANK EKSEKUTIF
        ],
        'BANK112' => [ //CENTRATAMA NASIONAL BANK           
            'owen' => 'IDRBANK112',  // CENTRATAMA NASIONAL BANK
            'cb' => 'CENTRATAMA NASIONAL BANK'
        ],
        'BANK113' => [ //FAMA INTERNASIONAL
            'owen' => 'IDRBANK063',  // FAMA INTERNASIONAL
            'cb' => 'FAMA INTERNASIONAL',
            'cashy' => '91',  // Cashy Fama International bankId
        ],
        'BANK114' => [ //SINAR HARAPAN BALI
            'owen' => 'IDRBANK114',  // SINAR HARAPAN BALI
            'cb' => 'SINAR HARAPAN BALI',
            'zepay' => '11231',  // Zepay BANK SINAR HARAPAN BALI (also supports 11277 for PT. BANK SINAR HARAPAN BALI)
        ],
        'BANK115' => [ //HARDA
            'owen' => 'IDRBANK115',  // HARDA
            'cb' => 'HARDA',
            'toppay' => 'IDN0108',  // Toppay IDN0108
            'cashy' => '142',  // Cashy Harda Internasional bankId
        ],
        'BANK116' => [ //FINCONESIA
            'owen' => 'IDRBANK116',  // FINCONESIA
            'cb' => 'FINCONESIA',
            'zepay' => '11232',  // Zepay BANK FINCONESIA
        ],
        'BANK117' => [ //MERINCORP
            'owen' => 'IDRBANK117',  // MERINCORP
            'cb' => 'MERINCORP',
            'zepay' => '11129',  // Zepay Bank Merincorp
        ],
        'BANK118' => [ //MAYBANK INDOCORP
            'owen' => 'IDRBANK118',  // MAYBANK INDOCORP
            'cb' => 'MAYBANK INDOCORP',
            'cashy' => '130',  // Cashy Maybank Indonesia bankId
            'zepay' => '10082',  // Zepay BANK MAYBANK INDOCORP
        ],
        'BANK119' => [ //BANK OCBC - INDONESIA
            'owen' => 'IDRBANK119',  // BANK OCBC - INDONESIA
            'cb' => 'BANK OCBC - INDONESIA'
        ],
        'BANK120' => [ //BANK CHINA TRUST INDONESIA
            'owen' => 'IDRBANK120',  // BANK CHINA TRUST INDONESIA
            'cb' => 'BANK CHINA TRUST INDONESIA',
            'zepay' => '11233',  // Zepay BANK CHINA TRUST INDONESIA
        ],
        'BANK121' => [  //COMMONWEALTH BankId: 1000000000             
            'owen' => 'IDRBANK121',  // COMMONWEALTH
            'cb' => 'COMMONWEALTH',
            'transafe' => 'COMMONWEALTH',
            'cashy' => '16',  // Cashy Commonwealth bankId,
            'zepay' => '11234',  // Zepay BANK COMMONWEALTH (also supports 11502 for PT. BANK COMMONWEALTH)
            'toppay' => 'IDN0113',  // Toppay IDN0113
        ],
        'BANK122' => [ //BJB SYARIAH
            'owen' => 'IDRBANK122',  // BJB SYARIAH
            'cb' => 'BJB SYARIAH',
            'zepay' => '11140',  // Zepay Bank BJB Syariah
        ],
        'BANK123' => [ //BANK BCA SYARIAH
            'owen' => 'IDRBANK123',  // BANK BCA SYARIAH
            'cb' => 'BANK BCA SYARIAH',
            'cashy' => '29',  // Cashy BCA Syariah bankId,
            'zepay' => '11138',  // Zepay Bank BCA Syariah
            'toppay' => 'IDN0099',  // Toppay IDN0099
        ],
        'BANK124' => [ //BANK BNI SYARIAH
            'owen' => 'IDRBANK124',  // BANK BNI SYARIAH
            'cb' => 'BANK BNI SYARIAH',
            'cashy' => '145',  // Cashy BNI Syariah bankId
            'zepay' => '10065',  // Zepay BNI_SYR
        ],
        'BANK125' => [ //ANDARA
            'owen' => 'IDRBANK074',  // ANDARA
            'cb' => 'ANDARA',
            'cashy' => '44',  // Cashy Andara bankId
            'zepay' => '11235',  // Zepay BANK ANDARA
        ],
        'BANK126' => [ //BANK PANIN DUBAI SYARIAH
            'owen' => 'IDRBANK075',  // BANK PANIN DUBAI SYARIAH
            'cb' => 'BANK PANIN DUBAI SYARIAH',
            'zepay' => '11236',  // Zepay BANK PANIN DUBAI SYARIAH (also supports 11297 for PT. BANK PANIN DUBAI SYARIAH)
        ],
        'BANK128' => [ //SINARMAS
            'owen' => 'IDRBANK128',  // SINARMAS
            'cb' => 'SINARMAS',
            'cashy' => '12',  // Cashy Sinarmas bankId
            'zepay' => '11195',  // Zepay BANK SINARMAS (also supports 11288 for PT. BANK SINARMAS TBK. - UUS)
        ],
        'BANK129' => [ //JABAR BANTEN
            'owen' => 'IDRBANK129',  // JABAR BANTEN
            'cb' => 'JABAR BANTEN',
            'cashy' => '86',  // Cashy Pembangunan Daerah Jawa Barat bankId,
            'zepay' => '10086',  // Zepay BANK_JABAR (also supports 11237)
            'toppay' => 'IDN0032',  // Toppay IDN0032
        ],
        'BANK130' => [ //BANK DINAR INDONESIA
            'owen' => 'IDRBANK130',  // BANK DINAR INDONESIA
            'cb' => 'BANK DINAR INDONESIA',
            'cashy' => '109',  // Cashy Dinar Indonesia bankId
            'zepay' => '11238',  // Zepay BANK DINAR INDONESIA
        ],
        'BANK131' => [ //HANA
            'owen' => 'IDRBANK131',  // HANA
            'cb' => 'HANA',
            'cashy' => '8',  // Cashy Hana bankId,
            'zepay' => '11239',  // Zepay BANK HANA
            'toppay' => 'IDN0119',  // Toppay IDN0119
        ],
        'BANK132' => [ //ICBC
            'owen' => 'IDRBANK080',  // ICBC
            'cb' => 'ICBC',
            'cashy' => '132',  // Cashy ICBC Indonesia bankId
        ],
        'BANK133' => [ //JTRUST         
            'owen' => 'IDRBANK081',  // JTRUST
            'cb' => 'JTRUST',
            'zepay' => '11168',  // Zepay Bank JTRUST (also supports 11508 for PT BANK JTRUST INDONESIA, TBK)
        ],
        'BANK134' => [ //BANK EKSPOR INDONESIA
            'owen' => 'IDRBANK082',  // BANK EKSPOR INDONESIA
            'cb' => 'BANK EKSPOR INDONESIA',
            'zepay' => '11157',  // Zepay Bank Ekspor Indonesia
        ],
        'BANK135' => [ //BANK PERMATA SYARIAH
            'owen' => 'IDRBANK083',  // BANK PERMATA SYARIAH
            'cb' => 'BANK PERMATA SYARIAH',
            'cashy' => '133',  // Cashy Permata Syariah bankId,
            'zepay' => '11240',  // Zepay BANK PERMATA SYARIAH
            'toppay' => 'IDN0006',  // Toppay IDN0006
        ],
        'BANK136' => [ //BANK JAMBI SYARIAH
            'owen' => 'IDRBANK084',  // BANK JAMBI SYARIAH
            'cb' => 'BANK JAMBI SYARIAH',
            'zepay' => '11241',  // Zepay BANK JAMBI SYARIAH
            'toppay' => 'IDN0038',  // Toppay IDN0038
        ],
        'BANK137' => [ //BANK ACEH SYARIAH
            'owen' => 'IDRBANK085',  // BANK ACEH SYARIAH
            'cb' => 'BANK ACEH SYARIAH',
            'cashy' => '31',  // Pembangunan Daerah Istimewa Aceh,
            'zepay' => '11242',  // Zepay BANK ACEH SYARIAH (also supports 11504 for PT. BANK ACEH SYARIAH)
            'toppay' => 'IDN0040',  // Toppay IDN0040
        ],
        'BANK138' => [ //BANK RIAU SYARIAH
            'owen' => 'IDRBANK086',  // BANK RIAU SYARIAH
            'cb' => 'BANK RIAU SYARIAH',
            'cashy' => '63',  // Cashy Pembangunan Daerah Riau bankId,
            'zepay' => '11243',  // Zepay BANK RIAU SYARIAH
            'toppay' => 'IDN0044',  // Toppay IDN0044
        ],
        'BANK139' => [ //BANK SUMSEL BABEL SYARIAH
            'owen' => 'IDRBANK087',  // BANK SUMSEL BABEL SYARIAH
            'cb' => 'BANK SUMSEL BABEL SYARIAH',
            'zepay' => '11244',  // Zepay BANK SUMSEL BABEL SYARIAH
            'toppay' => 'IDN0046',  // Toppay IDN0046
        ],
        'BANK140' => [ //KALBAR
            'owen' => 'IDRBANK088',  // KALBAR
            'cb' => 'KALBAR',
            'zepay' => '11245',  // Zepay BANK KALBAR
        ],
        'BANK141' => [ //SULSELBAR
            'owen' => 'IDRBANK089',  // SULSELBAR
            'cb' => 'SULSELBAR',
            'zepay' => '11246',  // Zepay BANK SULSELBAR
            'toppay' => 'IDN0052',  // Toppay IDN0052
        ],
        'BANK142' => [ //BANK NTB SYARIAH
            'owen' => 'IDRBANK090',  // BANK NTB SYARIAH
            'cb' => 'BANK NTB SYARIAH',
            'zepay' => '11247',  // Zepay BANK NTB SYARIAH
            'toppay' => 'IDN0055',  // Toppay IDN0055
        ],
        'BANK143' => [ //SULTENG
            'owen' => 'IDRBANK091',  // SULTENG
            'cb' => 'SULTENG',
            'cashy' => '62',  // Cashy Pembangunan Daerah Sulawesi Tengah bankId,
            'zepay' => '11248',  // Zepay BANK SULTENG
            'toppay' => 'IDN0061',  // Toppay IDN0061
        ],
        'BANK144' => [ //BANTEN
            'owen' => 'IDRBANK092',  // BANTEN
            'cb' => 'BANTEN',
            'cashy' => '87',  // Cashy Pembangunan Daerah Banten bankId,
            'zepay' => '11249',  // Zepay BANK BANTEN
            'toppay' => 'IDN0078',  // Toppay IDN0078
        ],
        'BANK145' => [ //BANK OF INDIA INDONESIA                                        
            'owen' => 'IDRBANK093',  // BANK OF INDIA INDONESIA
            'cb' => 'BANK OF INDIA INDONESIA',
            'zepay' => '11131',  // Zepay Bank of India Indonesia
            'toppay' => 'IDN0065',  // Toppay IDN0065
        ],
        'BANK146' => [ //SHINHAN
            'owen' => 'IDRBANK094',  // SHINHAN
            'cb' => 'SHINHAN'
        ],
        'BANK147' => [ //BANK QNB INDONESIA
            'owen' => 'IDRBANK095',  // BANK QNB INDONESIA
            'cb' => 'BANK QNB INDONESIA',
            'transafe' => 'QNB_INDONESIA',  // Transafe QNB_INDONESIA dstCode
            'cashy' => '115',  // Cashy QNB Indonesia bankId,
            'zepay' => '11186',  // Zepay Bank QNB Kesawan (Bank QNB Indonesia)
            'toppay' => 'IDN0073',  // Toppay IDN0073
        ],
        'BANK148' => [ //BTN
            'owen' => 'IDRBANK096',  // BTN
            'cb' => 'BTN',
            'toppay' => 'IDN0074',  // Toppay IDN0074
            'cashy' => '25',  // Cashy BTN bankId
        ],
        'BANK149' => [ //BTPN
            'owen' => 'IDRBANK097',  // BTPN
            'cb' => 'BTPN',
            'cashy' => '117',  // Cashy BTPN bankId
        ],
        'BANK150' => [ //BANK VICTORIA SYARIAH
            'owen' => 'IDRBANK098',  // BANK VICTORIA SYARIAH
            'cb' => 'BANK VICTORIA SYARIAH',
            'cashy' => '93',  // Cashy Victoria Syariah bankId
            'zepay' => '11250',  // Zepay BANK VICTORIA SYARIAH
        ],
        'BANK151' => [ //BANK SYARIAH INDONESIA
            'owen' => 'IDRBANK099',  // BANK SYARIAH INDONESIA
            'cb' => 'BANK SYARIAH INDONESIA',
            'cashy' => '151',  // Cashy Syariah Indonesia bankId,
            'zepay' => '11296',  // Zepay PT. BANK SYARIAH INDONESIA
            'toppay' => 'IDN0081',  // Toppay IDN0081
        ],
        'BANK152' => [ //BANK MNC INTERNATIONAL
            'owen' => 'IDRBANK152',  // BANK MNC INTERNATIONAL
            'cb' => 'BANK MNC INTERNATIONAL',
            'cashy' => '94',  // Cashy MNC Internasional bankId
            'zepay' => '11251',  // Zepay BANK MNC INTERNATIONAL
            'toppay' => 'IDN0084',  // Toppay IDN0084
        ],
        'BANK153' => [ //BANK RAKYAT INDONESIA AGRONIAGA
            'owen' => 'IDRBANK101',  // BANK RAKYAT INDONESIA AGRONIAGA
            'cb' => 'BANK RAKYAT INDONESIA AGRONIAGA',
            'zepay' => '11100',  // Zepay Bank BRI Agro (also supports 11252)
            'toppay' => 'IDN0086',  // Toppay IDN0086
            'cashy' => '131',  // Cashy BRI Agroniaga bankId
        ],
        'BANK154' => [ //BANK SBI INDONESIA (INDOMONEX)
            'owen' => 'IDRBANK154',  // BANK SBI INDONESIA (INDOMONEX)
            'cb' => 'BANK SBI INDONESIA',  
            'cashy'=> '106',
            'zepay' => '11123',  // Zepay Bank Indomonex (Bank SBI Indonesia) (also supports 11253)
            'toppay' => 'IDN0087',  // Toppay IDN0087
        ],
        'BANK155' => [ //BANK PANIN SYARIAH
            'owen' => 'IDRBANK155',  // BANK PANIN SYARIAH
            'cb' => 'BANK PANIN SYARIAH',
            'cashy' => '108',  // Cashy Panin Syariah bankId,
            'zepay' => '11254',  // Zepay BANK PANIN SYARIAH
            'toppay' => 'IDN0092',  // Toppay IDN0092
        ],
        'BANK156' => [ //BANK SYARIAH BUKOPIN
            'owen' => 'IDRBANK156',  // BANK SYARIAH BUKOPIN
            'cb' => 'BANK SYARIAH BUKOPIN',
            'toppay' => 'IDN0094',  // Toppay IDN0094
        ],
        'BANK157' => [ //SAHABAT SAMPOERNA                                                                                                                  
            'owen' => 'IDRBANK105',  // SAHABAT SAMPOERNA
            'cb' => 'BANK SAHABAT SAMPOERNA',
            'cashy' => '84',  // Cashy Sahabat Sampoerna bankId,
            'toppay' => 'IDN0095',  // Toppay IDN0095
        ],
        'BANK158' => [ //BANK SEABANK INDONESIA
            'owen' => 'IDRBANK158',  // BANK SEABANK INDONESIA
            'cb' => 'BANK SEABANK INDONESIA',
            'cashy' => '110',  // Cashy Sea Bank bankId,
            'zepay' => '11256',  // Zepay BANK SEABANK INDONESIA
            'toppay' => 'IDN0098',  // Toppay IDN0098
        ],
        'BANK159' => [ //BANK BTPN SYARIAH
            'owen' => 'IDRBANK107',  // BANK BTPN SYARIAH
            'cb' => 'BANK BTPN SYARIAH',
            'cashy' => '148',  // Cashy BTPN Syariah bankId,
            'toppay' => 'IDN0101',  // Toppay IDN0101
        ],      
        'BANK160' => [ //MULTIARTA SENTOSA
            'owen' => 'IDRBANK160',  // MULTIARTA SENTOSA
            'cb' => 'BANK MULTIARTA SENTOSA',
            'zepay' => '11258',  // Zepay BANK MULTIARTA SENTOSA
        ],'BANK161' => [ //CNB
            'owen' => 'IDRBANK161',  // CNB
            'cb' => 'BANK CNB',
            'zepay' => '11141',  // Zepay Bank BNC / Centratama Nasional Bank
            'toppay' => 'IDN0105',  // Toppay IDN0105
        ],'BANK162' => [ //MANTAP
            'owen' => 'IDRBANK110',  // MANTAP
            'cb' => 'BANK MANTAP',
            'zepay' => '11259',  // Zepay BANK MANTAP
            'toppay' => 'IDN0106',  // Toppay IDN0106
        ],'BANK163' => [
            'owen' => 'IDRBANK111',  // BPR KS
            'cb' => 'BANK BPR KS',
            'zepay' => '11145',  // Zepay BPR KS
            'toppay' => 'IDN0109',  // Toppay IDN0109
        ],'BANK164' => [ //IBK
            'owen' => 'IDRBANK164',  // IBK
            'cb' => 'BANK IBK',

            'toppay' => 'IDN0110',  // Toppay IDN0110
        ],'BANK165' => [ //BANK CTBC INDONESIA
            'owen' => 'IDRBANK113',  // BANK CTBC INDONESIA
            'cb' => 'BANK CTBC INDONESIA',
            'cashy' => '136',  // Cashy CTBC Indonesia bankId,
            'zepay' => '11260',  // Zepay BANK CTBC INDONESIA
            'toppay' => 'IDN0112',  // Toppay IDN0112
        ],
        'BANK166' => [
            'owen' => 'IDRBANK166',  // BANK NEGARA INDONESIA (PERSERO)
            'cb' => 'BANK NEGARA INDONESIA'
        ],
        'BANK167' => [ //BANK CENTRAL ASIA TBK.
            'owen' => 'IDRBANK167',  // BANK CENTRAL ASIA TBK.
            'cb' => 'BANK CENTRAL ASIA'
        ],
        'BANK168' => [ //BANK IBK INDONESIA TBK
            'owen' => 'IDRBANK168',  // BANK IBK INDONESIA TBK
            'cb' => 'BANK IBK INDONESIA',
            'zepay' => '11263',  // Zepay BANK IBK INDONESIA TBK
        ],
        'BANK169' => [ //MANDIRI TASPEN
            'owen' => 'IDRBANK169',  // MANDIRI TASPEN
            'cb' => 'BANK MANDIRI TASPEN',
            'cashy' => '4',  // Cashy Mandiri Taspen bankId,
            'zepay' => '11172',  // Zepay Bank Mandiri Taspen Pos
        ],'BANK170' => [
            'owen' => 'IDRBANK170',  // NATIONALNOBU
            'cb' => 'BANK NATIONALNOBU',
            'cashy' => '83',  // Cashy Nationalnobu bankId,
            'zepay' => '10085',  // Zepay NATIONALNOBU / Bank Alfindo (Bank National Nobu) - 11180 (also supports 11275)
            'toppay' => 'IDN0089',  // Toppay IDN0089
        ],

        'BANK171' => [ //BANK OKE INDONESIA, TBK
            'owen' => 'IDRBANK171',  // BANK OKE INDONESIA, TBK
            'cb' => 'BANK OKE INDONESIA',
            'zepay' => '11264',  // Zepay BANK OKE INDONESIA, TBK (also supports 11276 for BANK OK INDONESIA and 11509 for PT OKE INDONESIA TBK)
        ],'BANK172' => [ //BPD BALI
            'owen' => 'IDRBANK172',  // PEMBANGUNAN DAERAH BALI
            'cb' => 'BPD BALI',
            'cashy' => '45',  // Cashy Pembangunan Daerah Bali bankId,

            'toppay' => 'IDN0056',  // Toppay IDN0056
        ],
        'BANK173' => [ //BPD KALSEL
            'owen' => 'IDRBANK173',  // PEMBANGUNAN DAERAH KALSEL
            'cb' => 'BPD KALSEL',
            'cashy' => '41',  // Cashy Pembangunan Daerah Kalimantan Selatan bankId 
        ],
        'BANK174' => [ //BPD SUMATERA BARAT
            'owen' => 'IDRBANK174',  // PEMBANGUNAN DAERAH SUMATERA BARAT
            'cb' => 'BPD SUMATERA BARAT',
            'cashy' => '57',  // Cashy Pembangunan Daerah Sumatera Barat bankId
        ],
        'BANK175' => [ //BPD BENGKULU
            'owen' => 'IDRBANK175',  // BPD BENGKULU
            'cb' => 'BPD BENGKULU',
            'cashy' => '42',  // Cashy Pembangunan Daerah Bengkulu bankId
        ],
        'BANK176' => [ //BPD PAPUA
            'owen' => 'IDRBANK176',  // PEMBANGUNAN DAERAH PAPUA
            'cb' => 'BPD PAPUA',
            'cashy' => '47',  // Cashy Pembangunan Daerah Papua bankId
        ],
        'BANK177' => [ //BPD DIY
            'owen' => 'IDRBANK125',  // Pembangunan Daerah (BPD DIY)
            'cb' => 'BPD DIY'
        ],'BANK178' => [ //BANK ALADIN SYARIAH
            'owen' => 'IDRBANK126',  // BANK ALADIN SYARIAH
            'cb' => 'BANK ALADIN SYARIAH',
            'toppay' => 'IDN0111',  // Toppay IDN0111
        ],
        'BANK179' => [ //NEO COMMERCE
            'owen' => 'IDRBANK127',  // NEO COMMERCE
            'cb' => 'BANK NEO COMMERCE',
            'zepay' => '11272',  // Zepay BANK NEO COMMERCE
        ],
        'BANK180' => [ //BANK NEGARA INDONESIA
            'owen' => 'IDRBANK180',  // BANK NEGARA INDONESIA
            'cb' => 'BANK NEGARA INDONESIA',
            'zepay' => '11273',  // Zepay BANK NEGARA INDONESIA
        ],
        'BANK181' => [ //BANK CCB INDONESIA
            'owen' => 'IDRBANK181',  // BANK CCB INDONESIA
            'cb' => 'BANK CCB INDONESIA',
            'cashy' => '143',  // Cashy CCB Indonesia bankId
            'zepay' => '11274',  // Zepay BANK CCB INDONESIA
        ],
        'BANK182' => [ //NATIONALNOBU
            'owen' => 'IDRBANK182',  // NATIONALNOBU
            'cb' => 'BANK NATIONALNOBU',
            'cashy' => '83',  // Cashy Nationalnobu bankId
        ],
        'BANK183' => [ //BANK OK INDONESIA
            'owen' => 'IDRBANK183',  // BANK OK INDONESIA
            'cb' => 'BANK OK INDONESIA'
        ],
        'BANK184' => [ //BANK SINAR HARAPAN BALI
            'owen' => 'IDRBANK132',  // PT. BANK SINAR HARAPAN BALI
            'cb' => 'BANK SINAR HARAPAN BALI'
        ],'BANK185' => [ //BPD BJB
            'owen' => 'IDRBANK133',  // BPD BJB
            'cb' => 'BPD BJB',
            'toppay' => 'IDN0116',  // Toppay IDN0116
        ],
        'BANK186' => [ //BPD SUMATERA UTARA
            'owen' => 'IDRBANK134',  // BPD SUMATERA UTARA
            'cb' => 'BPD SUMATERA UTARA'
        ],
        'BANK187' => [ //BPD SUMATERA BARAT
            'owen' => 'IDRBANK135',  // BPD SUMBAR
            'cb' => 'BPD SUMATERA BARAT',
            'transafe' => 'BPD_SUMATERA_BARAT',  // Transafe BPD_SUMATERA_BARAT dstCode
            'cashy' => '57',  // Cashy Pembangunan Daerah Sumatera Barat bankId
        ],
        'BANK188' => [ //BPD NUSA TENGGARA BARAT
            'owen' => 'IDRBANK136',  // BPD NUSA TENGGARA BARAT
            'cb' => 'BPD NUSA TENGGARA BARAT'
        ],
        'BANK189' => [ //BPD NUSA TENGGARA TIMUR
            'owen' => 'IDRBANK137',  // BPD NUSA TENGGARA TIMUR
            'cb' => 'BPD NUSA TENGGARA TIMUR'
        ],
        'BANK190' => [   //BPD SULAWESI TENGGARA           
            'owen' => 'IDRBANK138',  // BPD SULAWESI TENGGARA
            'cb' => 'BPD SULAWESI TENGGARA'
        ],
        'BANK191' => [//PT. BPD KALIMANTAN BARAT UUS    
            'owen' => 'IDRBANK139',  // PT. BPD KALIMANTAN BARAT UUS
            'cb' => 'BPD KALIMANTAN BARAT SYARIAH'
        ],
        'BANK192' => [//PT. BANK JAGO TBK UUS
            'owen' => 'IDRBANK140',  // PT. BANK JAGO TBK UUS
            'cb' => 'BANK JAGO SYARIAH',
            'zepay' => '11284',  // Zepay PT. BANK JAGO TBK UUS
        ],
        'BANK193' => [//PT. BPD KALIMANTAN SELATAN UUS
            'owen' => 'IDRBANK141',  // PT. BPD KALIMANTAN SELATAN UUS
            'cb' => 'BPD KALIMANTAN SELATAN SYARIAH',
            'cashy' => '40',  //Cashy Pembangunan Daerah Kalimantan Selatan Syariah bankId
        ],'BANK194' => [//PT BPD DIY - UUS
            'owen' => 'IDRBANK142',  // PT BPD DIY - UUS
            'cb' => 'BPD DIY SYARIAH',
            'zepay' => '11286',  // Zepay PT BPD DIY - UUS
            'toppay' => 'IDN0114',  // Toppay IDN0114
        ],
        'BANK195' => [//PT. BANK DANAMON INDONESIA UUS
            'owen' => 'IDRBANK143',  // PT. BANK DANAMON INDONESIA UUS
            'cb' => 'BANK DANAMON SYARIAH',
            'cashy' => '26',  // Cashy Danamon Syariah bankId
        ],
        'BANK196' => [//PT. BANK SINARMAS TBK. - UUS
            'owen' => 'IDRBANK144',  // PT. BANK SINARMAS TBK. - UUS
            'cb' => 'BANK SINARMAS SYARIAH',
            'cashy' => '21',  // Cashy Sinarmas Syariah bankId
            'zepay' => '10089',  // Zepay SINARMAS_UUS
        ],
        'BANK197' => [//PT. BANK TABUNGAN NEGARA UUS
            'owen' => 'IDRBANK145',  // PT. BANK TABUNGAN NEGARA UUS
            'cb' => 'BANK TABUNGAN NEGARA SYARIAH',
            'cashy' => '113',  // Cashy Tabungan Negara bankId,

            'toppay' => 'IDN0118',  // Toppay IDN0118
        ],
        'BANK198' => [//PT. BANK PERMATA,TBK UUS
            'owen' => 'IDRBANK146',  // PT. BANK PERMATA,TBK UUS
            'cb' => 'BANK PERMATA SYARIAH',
            'cashy' => '133',  // Cashy Permata Syariah bankId
        ],
        'BANK199' => [//PT. BPD RIAU KEPRI SYARIAH
            'owen' => 'IDRBANK147',  // PT. BPD RIAU KEPRI SYARIAH
            'cb' => 'BPD RIAU KEPRI SYARIAH',
            'cashy' => '63',  // Cashy Pembangunan Daerah Riau bankId
            'zepay' => '11291',  // Zepay PT. BPD RIAU KEPRI SYARIAH
        ],
        'BANK200' => [//PT. BPD JAWA TENGAH UUS
            'owen' => 'IDRBANK148',  // PT. BPD JAWA TENGAH UUS
            'cb' => 'BPD JAWA TENGAH SYARIAH',
            'cashy' => '69',  //Cashy Pembangunan Daerah Jateng Syariah bankId
            'zepay' => '11292',  // Zepay PT. BPD JAWA TENGAH UUS
        ],

        'BANK201' => [//PT. BANK DKI UUS
            'owen' => 'IDRBANK149',  // PT. BANK DKI UUS
            'cb' => 'BANK DKI SYARIAH',
            'cashy' => '104',  // Cashy DKI Jakarta Syariah bankId
            'zepay' => '11293',  // Zepay PT. BANK DKI UUS
        ],
        'BANK202' => [//PT. BPD JAWA TIMUR UUS
            'owen' => 'IDRBANK150',  // PT. BPD JAWA TIMUR UUS
            'cb' => 'BPD JAWA TIMUR SYARIAH',
            'cashy' => '79',  // Cashy Pembangunan Daerah Jatim Syariah bankId
            'zepay' => '11294',  // Zepay PT. BPD JAWA TIMUR UUS
        ],
        'BANK203' => [//PT. KSEI
            'owen' => 'IDRBANK203',  // PT. KSEI
            'cb' => 'KSEI',
            'zepay' => '11295',  // Zepay PT. KSEI
        ],
        'BANK204' => [//PT. BANK SYARIAH INDONESIA
            'owen' => 'IDRBANK151',  // PT. BANK SYARIAH INDONESIA
            'cb' => 'BANK SYARIAH INDONESIA'
        ],
        'BANK205' => [//PT. BANK PANIN DUBAI SYARIAH
            'owen' => 'IDRBANK153',  // PT. BANK PANIN DUBAI SYARIAH
            'cb' => 'BANK PANIN DUBAI SYARIAH'
        ],'BANK206' => [//PT AIRPAY INTERNATIONAL
            'owen' => 'IDRBANK206',  // PT AIRPAY INTERNATIONAL
            'cb' => 'AIRPAY INTERNATIONAL',
            'zepay' => '11298',  // Zepay PT AIRPAY INTERNATIONAL
            'toppay' => 'IDN0115',  // Toppay IDN0115
        ],
        'BANK207' => [//PT. BANK VICTORIA INTERNATIONAL
            'owen' => 'IDRBANK207',  // PT. BANK VICTORIA INTERNATIONAL
            'cb' => 'BANK VICTORIA INTERNATIONAL'
        ],
        'BANK208' => [//PT. BANK SULSELBAR UUS
            'owen' => 'IDRBANK208',  // PT. BANK SULSELBAR UUS
            'cb' => 'BANK SULSELBAR SYARIAH',
            'cashy' => '51',  // Cashy Sulselbar Syariah bankId
            'zepay' => '11500',  // Zepay PT. BANK SULSELBAR UUS
        ],
        'BANK209' => [//PT BANK KB BUKOPIN SYARIAH  
            'owen' => 'IDRBANK157',  // PT BANK KB BUKOPIN SYARIAH
            'cb' => 'BANK KB BUKOPIN SYARIAH',
            'cashy' => '23',  // Cashy Bukopin Syariah bankId
            'zepay' => '11255',  // Zepay BANK SYARIAH BUKOPIN (also supports 11501 for PT BANK KB BUKOPIN SYARIAH)
        ],
        'BANK210' => [//PT. BANK COMMONWEALTH
            'owen' => 'IDRBANK210',  // PT. BANK COMMONWEALTH
            'cb' => 'BANK COMMONWEALTH',
            'cashy' => '16',  // Cashy Commonwealth bankId
            'zepay' => '11502',  // Zepay PT. BANK COMMONWEALTH
        ],
        'BANK211' => [//PT. BANK OCBC NISP UUS
            'owen' => 'IDRBANK159',  // PT. BANK OCBC NISP UUS
            'cb' => 'BANK OCBC NISP SYARIAH',
            'cashy' => '85',  // Cashy OCBC NISP Syariah bankId
            'zepay' => '11503',  // Zepay PT. BANK OCBC NISP UUS
        ],
        'BANK212' => [//PT. BANK ACEH SYARIAH
            'owen' => 'IDRBANK212',  // PT. BANK ACEH SYARIAH
            'cb' => 'BANK ACEH SYARIAH',
            'cashy' => '32',  // Pembangunan Daerah Istimewa Aceh
        ],
        'BANK213' => [//PT. ESPAY DEBIT INDONESIA KOE
            'owen' => 'IDRBANK213',  // PT. ESPAY DEBIT INDONESIA KOE
            'cb' => 'ESPAY DEBIT INDONESIA',
            'zepay' => '11505',  // Zepay PT. ESPAY DEBIT INDONESIA KOE
        ],
        'BANK214' => [//PT BPD SULAWESI TENGAH
            'owen' => 'IDRBANK162',  // PT BPD SULAWESI TENGAH
            'cb' => 'BPD SULAWESI TENGAH'
        ],'BANK215' => [//PT BANK AMAR INDONESIA
            'owen' => 'IDRBANK163',  // PT BANK AMAR INDONESIA
            'cb' => 'BANK AMAR INDONESIA',
            'zepay' => '11507',  // Zepay PT BANK AMAR INDONESIA
            'toppay' => 'IDN0097',  // Toppay IDN0097
        ],'BANK216' => [//PT BANK JTRUST INDONESIA, TBK
            'owen' => 'IDRBANK216',  // PT BANK JTRUST INDONESIA, TBK
            'cb' => 'BANK JTRUST INDONESIA',
            'cashy' => '103',  // Cashy JTrust Indonesia bankId,
            'zepay' => '11508',  // Zepay PT BANK JTRUST INDONESIA, TBK
            'toppay' => 'IDN0030',  // Toppay IDN0030
        ],
        'BANK217' => [//PT OKE INDONESIA TBK
            'owen' => 'IDRBANK165',  // PT OKE INDONESIA TBK
            'cb' => 'BANK OKE INDONESIA',
            'zepay' => '11264',  // Zepay BANK OKE INDONESIA, TBK (also supports 11276 for BANK OK INDONESIA and 11509 for PT OKE INDONESIA TBK)
        ],
        'BANK218' => [//PT. BANK MIZUHO INDONESIA
            'owen' => 'IDRBANK218',  // PT. BANK MIZUHO INDONESIA
            'cb' => 'BANK MIZUHO INDONESIA',
            'toppay' => 'IDN0020',  // Toppay IDN0020
            'cashy' => '123',  // Cashy MIZUHO Indonesia bankId
            'zepay' => '11178',  // Zepay Bank Mizuho Indonesia (also supports 11510 for PT. BANK MIZUHO INDONESIA)
        ],
        'BANK219' => [//KC JPMORGAN CHASE BANK, N.A
            'owen' => 'IDRBANK219',  // KC JPMORGAN CHASE BANK, N.A
            'cb' => 'JPMORGAN CHASE BANK',
            'cashy' => '134',  // Cashy JPMorgan Chase Bank, NA bankId
            'zepay' => '11167',  // Zepay JP. Morgan Chase Bank, N.A (also supports 11199 and 11511)
        ],
        'BANK220' => [//BANK OF AMERICA, N.A
            'owen' => 'IDRBANK220',  // BANK OF AMERICA, N.A
            'cb' => 'BANK OF AMERICA',
            'cashy' => '126',  // Cashy Bank of America bankId
            'zepay' => '11512',  // Zepay BANK OF AMERICA, N.A
        ],
        'BANK221' => [//PT. BPD BANTEN, TBK         
            'owen' => 'IDRBANK221',  // PT. BPD BANTEN, TBK
            'cb' => 'BPD BANTEN',
            'cashy' => '87',  // Cashy Pembangunan Daerah Banten bankId
            'zepay' => '11513',  // Zepay PT. BPD BANTEN, TBK
        ],
        'BANK222' => [//PT. BPD KALTIM DAN KALTARA
            'owen' => 'IDRBANK222',  // PT. BPD KALTIM DAN KALTARA
            'cb' => 'BPD KALTIM DAN KALTARA',
            'cashy' => '67',  // Cashy Pembangunan Daerah Kalimantan Timur bankId
            'zepay' => '11514',  // Zepay PT. BPD KALTIM DAN KALTARA (also supports 11525 for PT. BPD KALTIM DAN KALTARA UUS)
        ],
        'BANK223' => [//PT. BANK ALADIN SYARIAH TBK
            'owen' => 'IDRBANK223',  // PT. BANK ALADIN SYARIAH TBK
            'cb' => 'BANK ALADIN SYARIAH',
            'zepay' => '11271',  // Zepay BANK ALADIN SYARIAH (also supports 11515 for PT. BANK ALADIN SYARIAH TBK)
        ],
        'BANK224' => [//PT. BPD BENGKULU
            'owen' => 'IDRBANK224',  // PT. BPD BENGKULU
            'cb' => 'BPD BENGKULU',
            'cashy' => '42',  // Cashy Pembangunan Daerah Bengkulu bankId
            'zepay' => '11516',  // Zepay PT. BPD BENGKULU
        ],
        'BANK225' => [//PT. BANK IBK INDONESIA, TBK
            'owen' => 'IDRBANK225',  // PT. BANK IBK INDONESIA, TBK
            'cb' => 'BANK IBK INDONESIA',
            'zepay' => '11517',  // Zepay PT. BANK IBK INDONESIA, TBK
        ],
        'BANK226' => [//PT. BPD MALUKU DAN MALUKU UTARA
            'owen' => 'IDRBANK226',  // PT. BPD MALUKU DAN MALUKU UTARA
            'cb' => 'BPD MALUKU DAN MALUKU UTARA',
            'zepay' => '11518',  // Zepay PT. BPD MALUKU DAN MALUKU UTARA
        ],
        'BANK227' => [//PT.BPD SUMATERA UTARA UUS
            'owen' => 'IDRBANK227',  // PT.BPD SUMATERA UTARA UUS
            'cb' => 'BPD SUMATERA UTARA SYARIAH',
            'zepay' => '11519',  // Zepay PT.BPD SUMATERA UTARA UUS
        ],
        'BANK228' => [//PT. BPD SUMATERA UTARA
            'owen' => 'IDRBANK228',  // PT. BPD SUMATERA UTARA
            'cb' => 'BPD SUMATERA UTARA',
            'zepay' => '11520',  // Zepay PT. BPD SUMATERA UTARA
        ],
        'BANK229' => [//PT. BANK CHINA CONSTRUCTION, TBK
            'owen' => 'IDRBANK177',  // PT. BANK CHINA CONSTRUCTION, TBK
            'cb' => 'BANK CHINA CONSTRUCTION',
            'zepay' => '11521',  // Zepay PT. BANK CHINA CONSTRUCTION, TBK
        ],
        'BANK230' => [//PT. BANK QNB INDONESIA TBK
            'owen' => 'IDRBANK178',  // PT. BANK QNB INDONESIA TBK
            'cb' => 'BANK QNB INDONESIA',
            'zepay' => '11522',  // Zepay PT. BANK QNB INDONESIA TBK
        ],
        'BANK231' => [//PT. BPD SULAWESI TENGGARA
            'owen' => 'IDRBANK179',  // PT. BPD SULAWESI TENGGARA
            'cb' => 'BPD SULAWESI TENGGARA',
            'zepay' => '11523',  // Zepay PT. BPD SULAWESI TENGGARA
        ],
        'BANK232' => [//PT. BPD SULUT GORONTALO
            'owen' => 'IDRBANK232',  // PT. BPD SULUT GORONTALO
            'cb' => 'BPD SULUT GORONTALO',
            'zepay' => '11524',  // Zepay PT. BPD SULUT GORONTALO
        ],
        'BANK233' => [//PT. BPD KALTIM DAN KALTARA UUS
            'owen' => 'IDRBANK233',  // PT. BPD KALTIM DAN KALTARA UUS
            'cb' => 'BPD KALTIM DAN KALTARA SYARIAH',
            'cashy' => '67',  // Cashy Pembangunan Daerah Kalimantan Timur bankId
            'zepay' => '11525',  // Zepay PT. BPD KALTIM DAN KALTARA UUS
        ],
        'BANK234' => [//PT BANK SHINHAN INDONESIA       
            'owen' => 'IDRBANK234',  // PT BANK SHINHAN INDONESIA
            'cb' => 'BANK SHINHAN INDONESIA',
            'zepay' => '11526',  // Zepay PT BANK SHINHAN INDONESIA
        ],
        'BCA' => [//BCA
            'cashy' => '1',  // Cashy BCA bankId
            'owen' => 'IDRBANK004',  // BCA
            'transafe' => 'BCA',  // Transafe BCA dstCode
            'cb' => 'BANK BCA',
            'zepay' => '10063',  // Zepay BANK BCA (also supports 11262 for BANK CENTRAL ASIA TBK.)
            'toppay' => 'IDN0007',  // Toppay IDN0007
        ],
        'BCAS' => [//BANK CAPITAL INDONESIA, TBK.
            'owen' => 'IDRBANK184',  // BANK CAPITAL INDONESIA, TBK.
            'cb' => 'BANK CAPITAL INDONESIA',
            'cashy' => '140',  // Cashy Capital Indonesia bankId,
            'zepay' => '11149',  // Zepay Bank Capital Indonesia (also supports 11202)
            'toppay' => 'IDN0022',  // Toppay IDN0022
        ],
        'BI' => [//PT. BPD KALIMANTAN TENGAH
            'owen' => 'IDRBANK185',  // PT. BPD KALIMANTAN TENGAH
            'cb' => 'BPD KALIMANTAN TENGAH',
            'zepay' => '11531',  // Zepay PT. BPD KALIMANTAN TENGAH
        ],
        'BI2' => [//MUFG Bank, LTD
            'owen' => 'IDRBANK186',  // MUFG Bank, LTD
            'cb' => 'MUFG BANK',
            'cashy' => '50',  // Cashy Mufg Bank bankId
            'zepay' => '11536',  // Zepay MUFG Bank, LTD
        ],'BII' => [//RESONA PERDANIA
            'owen' => 'IDRBANK187',  // RESONA PERDANIA
            'cb' => 'BANK RESONA PERDANIA',
            'cashy' => '98',  // Cashy Resona Perdania bankId,
            'zepay' => '11187',  // Zepay Bank Resona Perdania
            'toppay' => 'IDN0019',  // Toppay IDN0019
        ],
        'BNI' => [//BNI     
            'owen' => 'IDRBANK003',  // BNI
            'cashy' => '2',  // Cashy BNI bankId
            'transafe' => 'BNI',  // Transafe BNI dstCode
            'cb' => 'BANK BNI',
            'zepay' => '10062',  // Zepay BANK BNI (also supports 11261 for BANK NEGARA INDONESIA (PERSERO) and 11273)
            'toppay' => 'IDN0003',  // Toppay IDN0003
        ],        'BOA' => [//BANK OF AMERICA
            'owen' => 'IDRBANK188',  // BANK OF AMERICA
            'cb' => 'BANK OF AMERICA',
            'cashy' => '126',  // Cashy Bank of America bankId,
            'zepay' => '11103',  // Zepay Bank of America, N.A (also supports 11512 for BANK OF AMERICA, N.A)
            'toppay' => 'IDN0014',  // Toppay IDN0014
        ],
        'BOC' => [//MESTIKA
            'owen' => 'IDRBANK189',  // MESTIKA
            'cb' => 'BANK MESTIKA',
            'cashy' => '54',  // Cashy Mestika Dharma bankId
            'zepay' => '11176',  // Zepay Bank Mestika Dharma
        ],
        'BOC2' => [//PT. BANK OF CHINA (HONG KONG)
            'owen' => 'IDRBANK190',  // PT. BANK OF CHINA (HONG KONG)
            'cb' => 'BANK OF CHINA',
            'zepay' => '11143',  // Zepay Bank OF China (also supports 11533 for PT. BANK OF CHINA (HONG KONG))
            'toppay' => 'IDN0025',  // Toppay IDN0025
            'cashy' => '135',  // Cashy Bank of China Limited bankId
        ],
        'BOCOM' => [//GANESHA
            'owen' => 'IDRBANK191',  // GANESHA
            'cb' => 'BANK GANESHA',
            'cashy' => '92',  // Cashy Ganesha bankId,
            'zepay' => '11159',  // Zepay Bank Ganesha
            'toppay' => 'IDN0071',  // Toppay IDN0071
        ],
        'BRI' => [//BRI
            'owen' => 'IDRBANK002',  // BRI
            'cashy' => '3',  // Cashy BRI bankId
            'transafe' => 'BRI',  // Transafe BRI dstCode
            'cb' => 'BANK BRI',
            'zepay' => '10061',  // Zepay BANK BRI
            'toppay' => 'IDN0001',  // Toppay IDN0001
        ],
        'BRIS' => [//BANK BRI SYARIAH
            'owen' => 'IDRBANK006',  // BANK BRI SYARIAH
            'cashy' => '22',  // Cashy BRI Syariah bankId
            'cb' => 'BANK BRI SYARIAH',
            'zepay' => '11197',  // Zepay BANK BRI SYARIAH
        ],'BRISS' => [//BANK BNP PARIBAS INDONESIA
            'owen' => 'IDRBANK192',  // BANK BNP PARIBAS INDONESIA
            'cb' => 'BANK BNP PARIBAS',
            'cashy' => '101',  // Cashy BNP Paribas Indonesia bankId,
            'zepay' => '11142',  // Zepay Bank BNP Paribas Indonesia
            'toppay' => 'IDN0023',  // Toppay IDN0023
        ],
        'BSI' => [//KOREA EXCHANGE BANK DANAMON
            'owen' => 'IDRBANK193',  // KOREA EXCHANGE BANK DANAMON
            'cb' => 'KOREA EXCHANGE BANK',
            'zepay' => '11114',  // Zepay Korea Exchange Bank Danamon (also supports 11194 for BSI Syariah Indonesia)
            'cashy'=>'8'
        ],
        'BSM' => [//BANK SYARIAH MANDIRI
            'owen' => 'IDRBANK008',  // BANK SYARIAH MANDIRI
            'cashy' => '13',  // Cashy Mandiri Syariah bankId
            'cb' => 'BANK SYARIAH MANDIRI',
            'zepay' => '10067',  // Zepay BANK SYARIAH MANDIRI
        ],
        'BTN' => [//BANK MULTICOR TBK.
            'owen' => 'IDRBANK194',  // BANK MULTICOR TBK.
            'cb' => 'BANK MULTICOR',
            'zepay' => '11146',  // Zepay Bank Tabungan Negara (BTN) (also supports 11200 for BANK MULTICOR TBK. and 11289 for PT. BANK TABUNGAN NEGARA UUS)
        ],'BTPN' => [
            'owen' => 'IDRBANK351',  // BTPN
            'cashy' => '117',  // Cashy BTPN bankId
            'cb' => 'BTPN',
            'zepay' => '11196',  // Zepay BANK BTPN
            'toppay' => 'IDN0076',  // Toppay IDN0076
        ],
        'BTPNS' => [//PT. BANK BTPN SYARIAH TBK     
            'owen' => 'IDRBANK195',  // PT. BANK BTPN SYARIAH TBK
            'cb' => 'BANK BTPN SYARIAH',
            'zepay' => '11257',  // Zepay BANK BTPN SYARIAH (also supports 11532 for PT. BANK BTPN SYARIAH TBK)
        ],
        'BUANA' => [//BUANA IND
            'owen' => 'IDRBANK014',  // BUANA IND
            'cb' => 'BANK BUANA',
            'zepay' => '10073',  // Zepay BANK BUANA IND
        ],
        'BUKOPIN' => [//BUKOPIN
            'owen' => 'IDRBANK237',  // BUKOPIN
            'cashy' => '5',  // Cashy Bukopin bankId
            'transafe' => 'BUKOPIN',  // Transafe BUKOPIN dstCode
            'cb' => 'BANK BUKOPIN',
            'zepay' => '10081',  // Zepay BANK BUKOPIN (also supports 11535 for PT BANK KB BUKOPIN, TBK)
            'toppay' => 'IDN0080',  // Toppay IDN0080
        ],
        'BUMI' => [//JATENG
            'owen' => 'IDRBANK197',  // JATENG
            'cb' => 'BPD JAWA TENGAH',
            'cashy' => '70',  // Cashy Pembangunan Daerah Jawa Tengah bankId
        ],
        'CAPITAL' => [//JATIM
            'owen' => 'IDRBANK198',  // JATIM
            'cb' => 'BPD JAWA TIMUR'
        ],
        'CCB' => [//MASPION
            'owen' => 'IDRBANK077',  // MASPION
            'cb' => 'BANK MASPION',
            'cashy' => '77',  // Cashy Maspion Indonesia bankId
            'zepay' => '11173',  // Zepay Bank Maspion Indonesia (also supports 11274 for BANK CCB INDONESIA)
            'toppay' => 'IDN0070',  // Toppay IDN0070
        ],
        'CIMB' => [//BANK CIMB NIAGA
            'owen' => 'IDRBANK012',  // BANK CIMB NIAGA
            'cashy' => '6',  // Cashy CIMB Niaga bankId
            'transafe' => 'CIMB',  // Transafe CIMB dstCode
            'cb' => 'BANK CIMB NIAGA',
            'zepay' => '10071',  // Zepay BANK CIMB NIAGA
            'toppay' => 'IDN0010',  // Toppay IDN0010
        ],
        'CITIBANK' => [//CITIBANK
            'owen' => 'IDRBANK017',  // CITIBANK
            'cashy' => '24',  // Cashy Citibank bankId
            'transafe' => 'CITIBANK',  // Transafe CITIBANK dstCode
            'cb' => 'CITIBANK',
            'zepay' => '10076',  // Zepay CITIBANK
            'toppay' => 'IDN0013',  // Toppay IDN0013
        ],
        'CMB' => [//WINDU KENTJANA
            'owen' => 'IDRBANK200',  // WINDU KENTJANA
            'cb' => 'BANK WINDU KENTJANA',
            'zepay' => '11150',  // Zepay Bank Windu Kentjana
            'toppay' => 'IDN0015',  // Toppay IDN0015
        ],
        'DANAMON' => [//DANAMON
            'owen' => 'IDRBANK007',  // DANAMON
            'cashy' => '7',  // Cashy Danamon bankId
            'transafe' => 'DANAMON',  // Transafe DANAMON dstCode
            'cb' => 'BANK DANAMON',
            'zepay' => '10066',  // Zepay BANK DANAMON (also supports 11287 for PT. BANK DANAMON INDONESIA UUS)
            'toppay' => 'IDN0004',  // Toppay IDN0004
        ],'DBS' => [//BANK DBS INDONESIA
            'owen' => 'IDRBANK250',  // BANK DBS INDONESIA
            'cashy' => '122',  // Cashy DBS Indonesia bankId
            'transafe' => 'DBS_INDONESIA',  // Transafe DBS_INDONESIA dstCode
            'cb' => 'BANK DBS INDONESIA',
            'zepay' => '10077',  // Zepay BANK DBS INDONESIA
            'toppay' => 'IDN0018',  // Toppay IDN0018
        ],
        'FAMA' => [//IFI
            'owen' => 'IDRBANK201',  // IFI
            'cb' => 'BANK IFI',
            'zepay' => '11121',  // Zepay Bank IFI
        ],
        'HARDA' => [//ANZ PANIN BANK
            'owen' => 'IDRBANK202',  // ANZ PANIN BANK
            'cb' => 'ANZ PANIN BANK',
            'zepay' => '11160',  // Zepay Bank Harda (also supports 11204 for ANZ PANIN BANK)
        ],
        'HSBC' => [//HSBC
            'owen' => 'IDRBANK246',  // HSBC
            'cashy' => '19',  // Cashy HSBC bankId
            'cb' => 'HSBC',
            'zepay' => '11161',  // Zepay The Hongkong & Shanghai B.C. (Bank HSBC)
            'toppay' => 'IDN0027',  // Toppay IDN0027
        ],
        'ICBC' => [
            'owen' => 'IDRBANK364',  // ICBC Indonesia
            'cashy' => '132',  // Cashy ICBC Indonesia bankId
            'cb' => 'ICBC Indonesia',
            'zepay' => '11162',  // Zepay Halim Indonesia Bank (Bank ICBC Indonesia)
            'toppay' => 'IDN0072',  // Toppay IDN0072
        ],
        'INDEX' => [//ANTARDAERAH
            'owen' => 'IDRBANK204',  // ANTARDAERAH
            'cb' => 'BANK ANTARDAERAH',
            'zepay' => '11108',  // Zepay Bank Antardaerah
            'toppay' => 'IDN0028',  // Toppay IDN0028
        ],
        'ING' => [//ING INDONESIA BANK
            'owen' => 'IDRBANK205',  // ING INDONESIA BANK
            'cb' => 'ING INDONESIA BANK',
            'zepay' => '11124',  // Zepay ING Indonesia Bank
        ],
        'JATENG' => [
            'owen' => 'IDRBANK309',  // Pembangunan Daerah Jawa Tengah
            'cashy' => '70',  // Cashy Pembangunan Daerah Jawa Tengah bankId
            'cb' => 'BANK JATENG',  // 修复：从 'Pembangunan Daerah Jawa Tengah' 改为 'BANK JATENG',
            'zepay' => '11125',  // Zepay Bank Jateng (also supports 11292 for PT. BPD JAWA TENGAH UUS)
            'toppay' => 'IDN0035',  // Toppay IDN0035
        ],
        'JATIM' => [
            'owen' => 'IDRBANK313',  // Pembangunan Daerah Jawa Timur
            'cashy' => '75',  // Cashy Pembangunan Daerah Jawa Timur bankId
            'cb' => 'BANK JATIM',  // 修复：从 'Pembangunan Daerah Jawa Timur' 改为 'BANK JATIM'
            'transafe' => 'BANGKOK',  // Transafe BPD_Jawa_Timur dstCode,
            'zepay' => '11126',  // Zepay Bank Jatim (also supports 11294 for PT. BPD JAWA TIMUR UUS)
            'toppay' => 'IDN0036',  // Toppay IDN0036
        ],
        'JPMORGAN' => [
            'owen' => 'IDRBANK366',  // JPMorgan Chase Bank, NA
            'cashy' => '134',  // Cashy JPMorgan Chase Bank, NA bankId
            'cb' => 'JPMorgan Chase Bank, NA'
        ],
        'KB' => [//PT. BPD JAMBI UUS
            'owen' => 'IDRBANK209',  // PT. BPD JAMBI UUS
            'cb' => 'BPD JAMBI SYARIAH',
            'zepay' => '11529',  // Zepay PT. BPD JAMBI UUS
        ],
        'KB2' => [//BANK INDONESIA
            'owen' => 'IDRBANK242',  // BANK INDONESIA
            'cb' => 'BANK INDONESIA',
            'zepay' => '11534',  // Zepay BANK INDONESIA ID
        ],
        'LIPPO' => [//LIPPO
            'owen' => 'IDRBANK015',  // LIPPO
            'cb' => 'BANK LIPPO',
            'zepay' => '10074',  // Zepay BANK LIPPO
        ],
        'MANDIRI' => [//MANDIRI
            'owen' => 'IDRBANK001',  // MANDIRI
            'cashy' => '4',  // Cashy Mandiri bankId
            'transafe' => 'MANDIRI',  // Transafe MANDIRI dstCode
            'cb' => 'BANK MANDIRI',
            'zepay' => '10060',  // Zepay MANDIRI
            'toppay' => 'IDN0002',  // Toppay IDN0002
        ],
        'MAYBANK' => [//BANK MAYBANK
            'owen' => 'IDRBANK010',  // BANK MAYBANK
            'cashy' => '17',  // Cashy Maybank bankId
            'cb' => 'BANK MAYBANK',
            'zepay' => '10069',  // Zepay BANK MAYBANK
            'toppay' => 'IDN0008',  // Toppay IDN0008
        ],
        'MEGA' => [//MEGA
            'owen' => 'IDRBANK240',  // MEGA
            'cashy' => '9',  // Cashy Mega bankId
            'transafe' => 'MEGA',  // Transafe MEGA dstCode
            'cb' => 'BANK MEGA',
            'zepay' => '10080',  // Zepay BANK MEGA
            'toppay' => 'IDN0079',  // Toppay IDN0079
        ],
        'MUAMALAT' => [//MUAMALAT
            'owen' => 'IDRBANK247',  // MUAMALAT
            'cashy' => '20',  // Cashy Muamalat Indonesia bankId
            'cb' => 'BANK MUAMALAT',
            'zepay' => '11198',  // Zepay BANK MUAMALAT
            'toppay' => 'IDN0066',  // Toppay IDN0066
        ],'MUFG' => [
            'owen' => 'IDRBANK332',  // The Bank of Tokyo Mitsubishi UFJ
            'cashy' => '98',  // Cashy The Bank of Tokyo Mitsubishi UFJ bankId
            'cb' => 'The Bank of Tokyo Mitsubishi UFJ',
            'zepay' => '11136',  // Zepay The Bank of Tokyo Mitsubishi UFJ LTD (also supports 11536 for MUFG Bank, LTD)
            'toppay' => 'IDN0017',  // Toppay IDN0017
        ],
        'MUFG2' => [//PT BANK KB BUKOPIN, TBK
            'owen' => 'IDRBANK243',  // PT BANK KB BUKOPIN, TBK
            'cb' => 'BANK KB BUKOPIN'
        ],
        'MULTI' => [//EKONOMI
            'owen' => 'IDRBANK214',  // EKONOMI
            'cb' => 'BANK EKONOMI',
            'zepay' => '11115',  // Zepay Bank Ekonomi
        ],
        'NISP' => [//NISP
            'owen' => 'IDRBANK016',  // NISP
            'cb' => 'BANK NISP',
            'zepay' => '10075',  // Zepay BANK NISP (也支持10088)
        ],
        'OCBC' => [//BANK OCBC - INDONESIA
            'owen' => 'IDRBANK251',  // BANK OCBC - INDONESIA
            'cashy' => '10',  // Cashy OCBC NISP bankId
            'cb' => 'BANK OCBC - INDONESIA',
            'zepay' => '11181',  // Zepay Bank OCBC NISP
            'toppay' => 'IDN0012',  // Toppay IDN0012
        ],
        'PANIN' => [//PANIN
            'owen' => 'IDRBANK011',  // PANIN
            'cb' => 'BANK PANIN',
            'zepay' => '10070',  // Zepay BANK PANIN
            'toppay' => 'IDN0009',  // Toppay IDN0009
            'cashy' => '15',  // Cashy Panin bankId
        ],
        'PERMATA' => [//PERMATA BANK
            'owen' => 'IDRBANK009',  // PERMATA BANK
            'cashy' => '11',  // Cashy Permata bankId
            'cb' => 'PERMATA BANK',
            'zepay' => '10068',  // Zepay PERMATA BANK (also supports 11290 for PT. BANK PERMATA,TBK UUS)
            'toppay' => 'IDN0005',  // Toppay IDN0005
        ],
        'PRIMA' => [//PRIMA MASTER BANK
            'owen' => 'IDRBANK316',  // PRIMA MASTER BANK
            'cashy' => '78',  // Cashy Prima Master Bank bankId
            'transafe' => 'PRIMA_MASTER',  // Transafe PRIMA_MASTER dstCode
            'cb' => 'PRIMA MASTER BANK',
            'toppay' => 'IDN0093',  // Toppay IDN0093
        ],
        'PURBA' => [//PURBA DANARTA
            'owen' => 'IDRBANK352',  // PURBA DANARTA
            'cashy' => '119',  // Cashy Bumi Arta bankId
            'cb' => 'PURBA DANARTA'
        ],'SHINHAN' => [
            'owen' => 'IDRBANK348',  // Bank Shinhan Indonesia
            'cashy' => '114',  // Cashy Bank Shinhan Indonesia bankId
            'cb' => 'Bank Shinhan Indonesia',
            'toppay' => 'IDN0068',  // Toppay IDN0068
        ],
        'SHINHAN2' => [//SHINHAN BANK
            'owen' => 'IDRBANK348',  // SHINHAN BANK
            'cashy' => '114',  // Cashy Bank Shinhan Indonesia bankId
            'cb' => 'SHINHAN BANK'
        ],
        'SINARMAS' => [//SINARMAS
            'owen' => 'IDRBANK236',  // SINARMAS
            'cashy' => '12',  // Cashy Sinarmas bankId
            'cb' => 'BANK SINARMAS',
            'toppay' => 'IDN0069',  // Toppay IDN0069
        ],
        'SINARMAS2' => [//BANK WOORI INDONESIA
            'owen' => 'IDRBANK039',  // BANK WOORI INDONESIA
            'cashy' => '39',  // Cashy MIZUHO Indonesia bankId
            'cb' => 'BANK WOORI INDONESIA',
            'zepay' => '11137',  // Zepay Bank Woori Indonesia
            'toppay' => 'IDN0075',  // Toppay IDN0075
        ],
        'STANDARD' => [//STANDARD CHARTERED BANK
            'owen' => 'IDRBANK252',  // STANDARD CHARTERED BANK
            'cashy' => '100',  // Cashy Standard Chartered bankId
            'cb' => 'STANDARD CHARTERED BANK',
            'zepay' => '11191',  // Zepay Standard Chartered Bank
            'toppay' => 'IDN0021',  // Toppay IDN0021
        ],
        'SUMUT' => [
            'owen' => 'IDRBANK297',  // Pembangunan Daerah Sumatera Utara
            'cashy' => '129',  // Cashy Sumitomo Mitsui Indonesia
            'cb' => 'Pembangunan Daerah Sumatera Utara',
            'zepay' => '11207',  // Zepay BANK SUMUT (also supports 11278 for BPD SUMATERA UTARA, 11519 for PT.BPD SUMATERA UTARA UUS and 11520 for PT. BPD SUMATERA UTARA)
        ],
        'UOB' => [//BANK UOB INDONESIA
            'owen' => 'IDRBANK005',  // BANK UOB INDONESIA
            'cashy' => '18',  // Cashy UOB bankId
            'cb' => 'BANK UOB INDONESIA',
            'zepay' => '10064',  // Zepay BANK UOB INDONESIA
            'toppay' => 'IDN0011',  // Toppay IDN0011
        ],
        'VICTORIA' => [//VICTORIA INTERNATIONAL
            'owen' => 'IDRBANK345',  // VICTORIA INTERNATIONAL
            'cashy' => '111',  // Cashy Victoria International bankId
            'cb' => 'VICTORIA INTERNATIONAL',
            'toppay' => 'IDN0107',  // Toppay IDN0107
        ],
        'VICTORIA2' => [//VICTORIA SYARIAH
            'owen' => 'IDRBANK328',  // VICTORIA SYARIAH
            'cashy' => '93',  // Cashy Victoria Syariah bankId
            'cb' => 'VICTORIA SYARIAH',
            'toppay' => 'IDN0077',  // Toppay IDN0077
        ],
         // 电子钱包映射
         'OVO' => [//OVO钱包对应MANDIRI银行
            'owen' => 'IDRBANK253',  // OVO钱包对应MANDIRI银行
            'cashy' => '261',  // Cashy OVO bankId
            'cb' => 'OVO',
            'zepay' => '1002107',  // Zepay OVO
             'toppay' => 'IDNOVO',  // Toppay IDNOVO
        ],
        'DANA' => [//DANA钱包对应BRI银行    
            'owen' => 'IDRBANK254',  // DANA钱包对应BRI银行
            'cashy' => '257',  // Cashy DANA bankId
            'cb' => 'DANA',
            'zepay' => '1002106',  // Zepay DANA
            'toppay' => 'IDNDANA',  // Toppay IDNDANA
        ],
        'LINKAJA' => [//LINKAJA钱包对应BNI银行
            'owen' => 'IDRBANK255',  // LINKAJA钱包对应BNI银行
            'cashy' => '260',  // Cashy LINKAJA bankId
            'cb' => 'LINKAJA',
            'toppay' => 'IDNLINKAJA',  // Toppay IDNLINKAJA
            'zepay' => '1002102',  // Zepay linkaja
        ],
        'SHOPEEPAY' => [//SHOPEEPAY钱包对应
            'owen' => 'IDRBANK256',  // SHOPEEPAY钱包
            'cashy' => '262',  // Cashy SHOPEEPAY bankId
            'cb' => 'SHOPEEPAY',
            'toppay' => 'IDNSHOPEEPAY',  // Toppay IDNSHOPEEPAY
            'zepay' => '1002103',  // Zepay shopeepay
        ],
        'GOPAY' => [//GOPAY钱包对应UOB银行
            'owen' => 'IDRBANK257',  // GOPAY钱包对应UOB银行
            'cashy' => '258',  // Cashy GOPAY bankId
            'cb' => 'GOPAY',
            'zepay' => '1002105',  // Zepay GOPAY
            'toppay' => 'IDNGOPAY',  // Toppay IDNGOPAY
        ],'MESTIKA' => [//MESTIKA DHARMA
            'owen' => 'IDRBANK295',  // MESTIKA DHARMA
            'cashy' => '54',  // Cashy Mestika Dharma bankId
            'cb' => 'MESTIKA DHARMA',

            'toppay' => 'IDN0067',  // Toppay IDN0067
        ],

        // 添加缺失的银行映射
        'BLU' => [
            'owen' => 'null',  // 需要确认 owen 编码
            'cb' => 'BLU',
            'cashy' => '95',  // Cashy Blu bankId
        ],
        'RBS' => [
            'owen' => 'null',  // 需要确认 owen 编码
            'cb' => 'THE ROYAL BANK OF SCOTLAND N.V.',
            'cashy' => '124',  // Cashy The Royal Bank of SCOTLAND N.V. bankId
        ],
        'ABN_AMRO' => [//BANK ABN AMRO
            'owen' => 'IDRBANK367',  // BANK ABN AMRO
            'cb' => 'BANK ABN AMRO',
            'zepay' => '11104',  // Zepay Bank ABN Amro
        ],
        'ARTHA_GRAHA' => [//BANK ARTHA GRAHA
            'owen' => 'IDRBANK368',  // BANK ARTHA GRAHA
            'cb' => 'BANK ARTHA GRAHA',
            'cashy' => '27',  // Cashy Artha Graha bankId
            'zepay' => '11101',  // Zepay Bank Artha Graha Internasional
            'toppay' => 'IDN0016',  // Toppay IDN0016
        ],
        'BUMI_ARTA' => [//BANK BUMI ARTA
            'owen' => 'IDRBANK369',  // BANK BUMI ARTA
            'cb' => 'BANK BUMI ARTA',
            'zepay' => '11148',  // Zepay Bank Bumi Arta
            'toppay' => 'IDN0026',  // Toppay IDN0026
        ],
        'CREDIT_AGRICOLE' => [//BANK CREDIT AGRICOLE INDOSUEZ
            'owen' => 'IDRBANK370',  // BANK CREDIT AGRICOLE INDOSUEZ
            'cb' => 'BANK CREDIT AGRICOLE INDOSUEZ',
            'zepay' => '11112',  // Zepay Bank Credit Agricole Indosuez
        ],
        'DEUTSCHE_BANK' => [//DEUTSCHE BANK AG.
            'owen' => 'IDRBANK371',  // DEUTSCHE BANK AG.
            'cb' => 'DEUTSCHE BANK AG.',
            'cashy' => '102',  // Cashy Deutsche Bank AG bankId
            'zepay' => '11154',  // Zepay Deutsche Bank AG.
        ],
        'KEPPEL' => [//BANK KEPPEL TATLEE BUANA
            'owen' => 'IDRBANK372',  // BANK KEPPEL TATLEE BUANA
            'cb' => 'BANK KEPPEL TATLEE BUANA',
            'zepay' => '11127',  // Zepay Bank Keppel Tatlee Buana
        ],
        'MAYAPADA' => [//BANK MAYAPADA
            'owen' => 'IDRBANK373',  // BANK MAYAPADA
            'cb' => 'BANK MAYAPADA',
            'cashy' => '139',  // Cashy Mayapada bankId
            'zepay' => '10078',  // Zepay BANK MAYAPADA
            'toppay' => 'IDN0031',  // Toppay IDN0031
        ],
        'METRO_EXPRESS' => [//BANK METRO EXPRESS
            'owen' => 'IDRBANK374',  // BANK METRO EXPRESS
            'cb' => 'BANK METRO EXPRESS',
            'zepay' => '11190',  // Zepay Bank Metro Express (Bank Shinhan Indonesia)
        ],
        'RIAU' => [//BANK RIAU
            'owen' => 'IDRBANK375',  // BANK RIAU
            'cb' => 'BANK RIAU',
            'zepay' => '11188',  // Zepay Bank Riau
            'toppay' => 'IDN0043',  // Toppay IDN0043
        ],
        'SUMITOMO' => [//BANK SUMITOMO MITSUI INDONESIA
            'owen' => 'IDRBANK376',  // BANK SUMITOMO MITSUI INDONESIA
            'cb' => 'BANK SUMITOMO MITSUI INDONESIA',
            'zepay' => '11177',  // Zepay Bank Sumitomo Mitsui Indonesia
        ],
        'RABOBANK' => [//RABOBANK INTERNASIONAL INDONESIA
            'owen' => 'IDRBANK377',  // RABOBANK INTERNASIONAL INDONESIA
            'cb' => 'RABOBANK INTERNASIONAL INDONESIA',
            'cashy' => '120',  // Cashy Rabobank International Indonesia bankId
            'zepay' => '11203',  // Zepay RABOBANK INTERNASIONAL INDONESIA
            'toppay' => 'IDN0029',  // Toppay IDN0029
        ],
        'BANGKOK_BANK' => [//THE BANGKOK BANK COMP. LTD
            'owen' => 'IDRBANK378',  // THE BANGKOK BANK COMP. LTD
            'transafe' => 'BANGKOK',  // Transafe BANGKOK dstCode (已在 JATIM 中使用)
            'cb' => 'THE BANGKOK BANK COMP. LTD',
            'cashy' => '127',  // Cashy The Bangkok Bank PCL bankId
            'zepay' => '11113',  // Zepay The Bangkok Bank Comp. LTD (also supports 11201)
        ],

        // 修复名称不匹配的银行 - 添加额外的映射键
        'DKI' => [//BANK DKI (补充映射，与 ANTAR 区分)
            'owen' => 'IDRBANK047',  // DKI Jakarta
            'cb' => 'BANK DKI',
            'cashy' => '122',  // Cashy DKI Jakarta bankId
            'zepay' => '11155',  // Zepay Bank DKI (also supports 11293 for PT. BANK DKI UUS)
        ],
        'HAGA' => [//BANK HAGA (补充映射，与 ABC/HAGAKITA 区分)
            'owen' => 'IDRBANK078',  // HAGA
            'cb' => 'BANK HAGA'
        ],
        'SUMUT_BANK' => [//BANK SUMUT (补充映射，与 SUMUT 区分)
            'owen' => 'IDRBANK053',  // SUMUT
            'cb' => 'BANK SUMUT',
            'cashy' => '56',  // Cashy Pembangunan Daerah Sumatera Utara bankId
        ],
        'SEAB' => [ //BANK SEABANK INDONESIA
            'owen' => 'IDRBANK158',  // BANK SEABANK INDONESIA
            'cb' => 'BANK SEABANK INDONESIA',
            'cashy' => '110',  // Cashy Sea Bank bankId,
            'zepay' => '11256',  // Zepay BANK SEABANK INDONESIA
            'toppay' => 'IDN0098',  // Toppay IDN0098
        ],
        'KESEJAHTERAAN_EKONOMI' => [ //BUKOPIN
            'owen' => 'IDRBANK038',  // BUKOPIN
            'cb' => 'BUKOPIN',
            'cashy' => '5',  // Cashy Bukopin bankId
        ],
        'PTBANKJAGO' => [//PT. BANK JAGO TBK UUS
            'owen' => 'IDRBANK140',  // PT. BANK JAGO TBK UUS
            'cb' => 'BANK JAGO SYARIAH',
            'zepay' => '11284',  // Zepay PT. BANK JAGO TBK UUS
        ],
        'BNIAIDJA' => [ //BUKOPIN
            'owen' => 'IDRBANK038',  // BUKOPIN
            'cb' => 'BUKOPIN',
            'cashy' => '5',  // Cashy Bukopin bankId
        ],

    ];

   /**
     * 转换银行编码
     * 
     * @param string $platformBankCode 平台银行编码
     * @param string $supplier 供应商
     * @return string|null 供应商银行编码，如果不存在则返回 null
     */
    public static function convert($platformBankCode, $supplier)
    {
        if (!isset(self::$bankMapping[$platformBankCode])) {
            return null;  // 兼容模式：返回 null
        }
        
        $supplierCode = self::$bankMapping[$platformBankCode][$supplier] ?? null;
        
        if ($supplierCode === null) {
            return null;  // 兼容模式：返回 null
        }
        
        return $supplierCode;
    }

     /**
     * 获取支持的银行列表     * bankMapping动态生成，确保数据一致     * 
     * @return array
     */
    public static function getSupportedBanks()
    {
        $banks = [];
        
      
        foreach (self::$bankMapping as $bankCode => $suppliers) {
          
            foreach ($suppliers as $supplier => $supplierCode) {
                if ($supplierCode !== null) {
                  
                    $bankName = self::generateBankName($bankCode);
                    $banks[$bankCode] = $bankName;
                    break;
                }
            }
        }
        
        return $banks;
    }

    /**
     * 银行编码 -名称对照
     * 
     * @param string $bankCode
     * @return string
     */
    private static function generateBankName($bankCode)
    {
        $bankNames = [
            'ABC' => 'BANK HAGAKITA',
            'ANAK' => 'BANK ARTA NIAGA KENCANA',
            'ANTAR' => 'BANK DKI Jakarta',
            'ANZ' => 'ANZ PANIN BANK',
            'ARTHA' => 'BPD DIY',
            'ARTOS' => 'BANK OF CHINA LIMITED',
            'BANK051' => 'BPD JAMBI',
            'BANK052' => 'BPD ACEH',
            'BANK053' => 'SUMUT',
            'BANK054' => 'NAGARI',
            'BANK055' => 'RIAU',
            'BANK056' => 'SUMSEL',
            'BANK057' => 'LAMPUNG',
            'BANK058' => 'BPD KALSEL',
            'BANK059' => 'BPD KALIMANTAN BARAT',
            'BANK060' => 'BPD KALTIM',
            'BANK061' => 'BPD KALTENG',
            'BANK062' => 'BPD SULSEL',
            'BANK063' => 'SULUT',
            'BANK064' => 'BPD NTB',
            'BANK065' => 'BPD BALI',
            'BANK066' => 'NTT',
            'BANK067' => 'MALUKU',
            'BANK068' => 'BPD PAPUA',
            'BANK069' => 'BENGKULU',
            'BANK070' => 'BPD SULAWESI TENGAH',
            'BANK071' => 'SULTRA',
            'BANK072' => 'NUSANTARA PARAHYANGAN',
            'BANK073' => 'SWADESI',
            'BANK074' => 'MUAMALAT',
            'BANK081' => 'BANK HARMONI INTERNATIONAL',
            'BANK082' => 'KESAWAN',
            'BANK083' => 'BANK TABUNGAN NEGARA (PERSERO)',
            'BANK084' => 'BANK HIMPUNAN SAUDARA 1906, TBK.',
            'BANK085' => 'TABUNGAN PENSIUNAN NASIONAL',
            'BANK086' => 'SWAGUNA',
            'BANK087' => 'MEGA',
            'BANK088' => 'BUKOPIN',
            'BANK089' => 'BISNIS INTERNASIONAL',
            'BANK090' => 'JASA JAKARTA',
            'BANK091' => 'BUMIPUTERA',  
            'BANK092' => 'YUDHA BHAKTI',
            'BANK093' => 'MITRANIAGA',
            'BANK094' => 'AGRO NIAGA',
            'BANK095' => 'INDOMONEX',
            'BANK096' => 'ROYAL INDONESIA',
            'BANK097' => 'BANK SYARIAH MEGA',
            'BANK098' => 'INA PERDANA',
            'BANK099' => 'PRIMA MASTER BANK',
            'BANK100' => 'BANK PERSYARIKATAN INDONESIA',
            'BANK101' => 'BANK AKITA',
            'BANK102' => 'BANK DIPO INTERNATIONAL',
            'BANK103' => 'BANK NOBU',
            'BANK104' => 'BANK KESEJAHTERAAN EKONOMI',
            'BANK105' => 'BANK ARTOS IND',
            'BANK106' => 'BANK PURBA DANARTA',
            'BANK107' => 'BANK MULTI ARTA SENTOSA',
            'BANK108' => 'BANK MAYORA',
            'BANK109' => 'BANK INDEX SELINDO',
            'BANK110' => 'BANK VICTORIA INTERNATIONAL',
            'BANK111' => 'BANK EKSEKUTIF',
            'BANK112' => 'BANK CENTRATAMA NASIONAL BANK',
            'BANK113' => 'BANK FAMA INTERNASIONAL',
            'BANK114' => 'BANK SINAR HARAPAN BALI',
            'BANK115' => 'BANK HARDA',
            'BANK116' => 'BANK FINCONESIA',
            'BANK117' => 'BANK MERINCORP',
            'BANK118' => 'BANK MAYBANK INDOCORP',
            'BANK120' => 'BANK CHINA TRUST INDONESIA',
            'BANK121' => 'BANK COMMONWEALTH',
            'BANK122' => 'BANK BJB SYARIAH',
            'BANK123' => 'BANK BCA SYARIAH',
            'BANK124' => 'BANK BNI SYARIAH',
            'BANK125' => 'BANK ANDARA',
            'BANK126' => 'BANK PANIN DUBAI SYARIAH',
            'BANK128' => 'BANK SINARMAS',
            'BANK129' => 'BANK JABAR BANTEN',
            'BANK130' => 'BANK DINAR INDONESIA',
            'BANK131' => 'BANK HANA',
            'BANK132' => 'BANK ICBC',
            'BANK133' => 'BANK JTRUST',
            'BANK134' => 'BANK EKSPOR INDONESIA',
            'BANK135' => 'BANK PERMATA SYARIAH',
            'BANK136' => 'BANK JAMBI SYARIAH',
            'BANK137' => 'BANK ACEH SYARIAH',
            'BANK138' => 'BANK RIAU SYARIAH',
            'BANK139' => 'BANK SUMSEL BABEL SYARIAH',
            'BANK140' => 'BANK KALBAR',
            'BANK141' => 'BANK SULSELBAR',
            'BANK142' => 'BANK NTB SYARIAH',
            'BANK143' => 'BANK SULTENG',
            'BANK144' => 'BANTEN',
            'BANK145' => 'BANK OF INDIA INDONESIA',
            'BANK146' => 'BANK SHINHAN',
            'BANK147' => 'BANK QNB INDONESIA',
            'BANK148' => 'BANK BTN',
            'BANK149' => 'BANK BTPN',
            'BANK150' => 'BANK VICTORIA SYARIAH',
            'BANK151' => 'BANK SYARIAH INDONESIA',
            'BANK152' => 'BANK MNC INTERNATIONAL',
            'BANK153' => 'BANK RAKYAT INDONESIA AGRONIAGA',
            'BANK154' => 'BANK SBI INDONESIA (INDOMONEX)',
            'BANK155' => 'BANK PANIN SYARIAH',
            'BANK156' => 'BANK SYARIAH BUKOPIN',
            'BANK157' => 'BANK SAHABAT SAMPOERNA',
            'BANK158' => 'BANK SEABANK INDONESIA',
            'BANK159' => 'BANK BTPN SYARIAH',
            'BANK160' => 'BANK MULTIARTA SENTOSA',
            'BANK161' => 'BANK CNB',
            'BANK162' => 'BANK MANTAP',
            'BANK163' => 'BANK BPR KS',
            'BANK164' => 'BANK IBK',
            'BANK165' => 'BANK CTBC INDONESIA',
            'BANK166' => 'BANK NEGARA INDONESIA (PERSERO)',
            'BANK167' => 'BANK CENTRAL ASIA TBK.',
            'BANK168' => 'BANK IBK INDONESIA TBK',
            'BANK169' => 'BANK MANDIRI TASPEN',
            'BANK170' => 'BANK NATIONALNOBU',
            'BANK171' => 'BANK OKE INDONESIA, TBK',
            'BANK172' => 'PEMBANGUNAN DAERAH BALI',
            'BANK173' => 'PEMBANGUNAN DAERAH KALSEL',
            'BANK174' => 'PEMBANGUNAN DAERAH SUMATERA BARAT',
            'BANK175' => 'BPD BENGKULU',
            'BANK176' => 'PEMBANGUNAN DAERAH PAPUA',
            'BANK177' => 'Pembangunan Daerah (BPD DIY)',
            'BANK178' => 'BANK ALADIN SYARIAH',
            'BANK179' => 'NEO COMMERCE',
            'BANK180' => 'BANK NEGARA INDONESIA',
            'BANK181' => 'BANK CCB INDONESIA',
            'BANK182' => 'NATIONALNOBU',
            'BANK183' => 'BANK OK INDONESIA',
            'BANK184' => 'PT. BANK SINAR HARAPAN BALI',
            'BANK185' => 'BPD BJB',
            'BANK186' => 'BPD SUMATERA UTARA',
            'BANK187' => 'BPD SUMBAR',
            'BANK188' => 'BPD NUSA TENGGARA BARAT',
            'BANK189' => 'BPD NUSA TENGGARA TIMUR',
            'BANK190' => 'BPD SULAWESI TENGGARA',
            'BANK191' => 'PT. BPD KALIMANTAN BARAT UUS',
            'BANK192' => 'PT. BANK JAGO TBK UUS',
            'BANK193' => 'PT. BPD KALIMANTAN SELATAN UUS',
            'BANK194' => 'PT BPD DIY - UUS',
            'BANK195' => 'PT. BANK DANAMON INDONESIA UUS',
            'BANK196' => 'PT. BANK SINARMAS TBK. - UUS',
            'BANK197' => 'PT. BANK TABUNGAN NEGARA UUS',
            'BANK198' => 'PT. BANK PERMATA,TBK UUS',
            'BANK199' => 'PT. BPD RIAU KEPRI SYARIAH',
            'BANK200' => 'PT. BPD JAWA TENGAH UUS',
            'BANK201' => 'PT. BANK DKI UUS',
            'BANK202' => 'PT. BPD JAWA TIMUR UUS',
            'BANK203' => 'PT. KSEI',
            'BANK204' => 'PT. BANK SYARIAH INDONESIA',
            'BANK205' => 'PT. BANK PANIN DUBAI SYARIAH',
            'BANK206' => 'PT AIRPAY INTERNATIONAL',
            'BANK207' => 'PT. BANK VICTORIA INTERNATIONAL',
            'BANK208' => 'PT. BANK SULSELBAR UUS',
            'BANK209' => 'PT BANK KB BUKOPIN SYARIAH',
            'BANK210' => 'PT. BANK COMMONWEALTH',
            'BANK211' => 'PT. BANK OCBC NISP UUS',
            'BANK212' => 'PT. BANK ACEH SYARIAH',
            'BANK213' => 'PT. ESPAY DEBIT INDONESIA KOE',
            'BANK214' => 'PT BPD SULAWESI TENGGARA',
            'BANK215' => 'PT BANK AMAR INDONESIA',
            'BANK216' => 'PT BANK JTRUST INDONESIA, TBK',
            'BANK217' => 'PT OKE INDONESIA TBK',
            'BANK218' => 'PT. BANK MIZUHO INDONESIA',
            'BANK219' => 'KC JPMORGAN CHASE BANK, N.A',
            'BANK220' => 'BANK OF AMERICA, N.A',
            'BANK221' => 'PT. BPD BANTEN, TBK',
            'BANK222' => 'PT. BPD KALTIM DAN KALTARA',
            'BANK223' => 'PT. BANK ALADIN SYARIAH TBK', 
            'BANK224' => 'PT. BPD BENGKULU',
            'BANK225' => 'PT. BANK IBK INDONESIA, TBK',
            'BANK226' => 'PT. BPD MALUKU DAN MALUKU UTARA',
            'BANK227' => 'PT.BPD SUMATERA UTARA UUS',
            'BANK228' => 'PT. BPD SUMATERA UTARA',
            'BANK229' => 'PT. BANK CHINA CONSTRUCTION, TBK',
            'BANK230' => 'PT. BANK QNB INDONESIA TBK',
            'BANK231' => 'PT. BPD SULAWESI TENGGARA',   
            'BANK232' => 'PT. BPD SULUT GORONTALO',
            'BANK233' => 'PT. BPD KALTIM DAN KALTARA UUS',
            'BANK234' => 'PT BANK SHINHAN INDONESIA',
            'BCA' => 'BANK BCA',
            'BCAS' => 'BANK CAPITAL INDONESIA, TBK.',
            'BI' => 'PT. BPD KALIMANTAN TENGAH',
            'BI2' => 'MUFG Bank, LTD',
            'BII' => 'RESONA PERDANIA',
            'BNI' => 'BANK BNI',
            'BOA' => 'BANK OF AMERICA, N.A',
            'BOC' => 'BANK MESTIKA',
            'BOC2' => 'PT. BANK OF CHINA (HONG KONG)',
            'BOCOM' => 'BANK GANESHA',
            'BRI' => 'BANK BNP PARIBAS INDONESIA',
            'BRIS' => 'BANK BRI SYARIAH',
            'BRISS' => 'BANK BNP PARIBAS INDONESIA',
            'BSI' => 'KOREA EXCHANGE BANK DANAMON',
            'BSM' => 'BANK SYARIAH MANDIRI',
            'BTN' => 'BANK MULTICOR TBK.',
            'BTPN' => 'ARTHA GRAHA',
            'BTPNS' => 'PT. BANK BTPN SYARIAH TBK',
            'BUANA' => 'BUANA IND',
            'BUKOPIN' => 'KEPPEL TATLEE BUANA',
            'BUMI' => 'JATENG',
            'CAPITAL' => 'JATIM',
            'CCB' => 'MASPION',
            'CIMB' => 'BANK CIMB NIAGA',
            'CITIBANK' => 'CITIBANK',
            'CMB' => 'WINDU KENTJANA',  
            'DANAMON' => 'DANAMON',
            'DBS' => 'BANK DBS INDONESIA',
            'FAMA' => 'IFI',
            'HARDA' => 'ANZ PANIN BANK',
            'HSBC' => 'Hongkong and Shanghai Banking Corporation (HSBC)',
            'ICBC' => 'METRO EXPRESS',
            'INDEX' => 'ANTARDAERAH',
            'ING' => 'ING INDONESIA BANK',      
            'JATENG' => 'THE BANK OF TOKYO MITSUBISHI UFJ LTD',
            'JATIM' => 'THE BANGKOK BANK COMP. LTD',
            'JPMORGAN' => 'JPMORGAN CHASE BANK',
            'KB' => 'PT. BPD JAMBI UUS',
            'KB2' => 'BANK INDONESIA',
            'LIPPO' => 'LIPPO',
            'MANDIRI' => 'MANDIRI',
            'MAYBANK' => 'BANK MAYBANK',
            'MEGA' => 'BANK CREDIT AGRICOLE INDOSUEZ',
            'MESTIKA' => 'DEUTSCHE BANK AG.',
            'MUAMALAT' => 'ABN AMRO',
            'MUFG' => 'PT. BPD JAMBI',
            'MUFG2' => 'PT BANK KB BUKOPIN, TBK',
            'MULTI' => 'EKONOMI',
            'NISP' => 'NISP',
            'OCBC' => 'BANK OCBC - INDONESIA',
            'PANIN' => 'BANK PANIN',
            'PERMATA' => 'PERMATA BANK',
            'PRIMA' => 'MAYAPADA',
            'PURBA' => 'BUMI ARTA',
            'SHINHAN' => 'PT BPD LAMPUNG',
            'SINARMA2' => 'SHINHAN',
            'SINARMAS' => 'BANK MIZUHO INDONESIA',
            'SINARMAS2' => 'BANK WOORI INDONESIA',
            'STANDARD' => 'STANDARD CHARTERED BANK',
            'SUMUT' => 'BANK SUMITOMO MITSUI INDONESIA',
            'UOB' => 'BANK UOB INDONESIA',
            'VICTORIA' => 'RABOBANK INTERNASIONAL INDONESIA',
            'VICTORIA2' => 'BANK HAGA',
            'OVO' => 'OVO',
            'DANA' => 'DANA',
            'LINKAJA' => 'LINKAJA',
            'SHOPEEPAY' => 'SHOPEEPAY',
            'GOPAY' => 'GOPAY',
            'MESTIKA' => 'MESTIKA DHARMA',
        ];

        return $bankNames[$bankCode] ?? $bankCode;
    }

    /**
     * 检查银行编码是否被支持
     * 
     * @param string $platformBankCode
     * @return bool
     */
    public static function isSupported($platformBankCode)
    {
        return isset(self::$bankMapping[$platformBankCode]);
    }
    
    /**
     * 获取银行编码在指定供应商的支持银行?     * 
     * @param string $platformBankCode
     * @param string $supplier
     * @return bool
     */
    public static function isSupportedBySupplier($platformBankCode, $supplier)
    {
        if (!self::isSupported($platformBankCode)) {
            return false;
        }
        
        return isset(self::$bankMapping[$platformBankCode][$supplier]) 
            && self::$bankMapping[$platformBankCode][$supplier] !== null;
    }

    
    
   
   
}
