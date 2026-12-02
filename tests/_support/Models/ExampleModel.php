<?php

namespace Tests\Support\Models;

use CodeIgniter\Model;

// 宣告 ExampleModel 類別，將此元件的設定與操作集中在同一處。
class ExampleModel extends Model
{
    // 定義 table 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $table          = 'factories';
    // 定義 primaryKey 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $primaryKey     = 'id';
    // 定義 returnType 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $returnType     = 'object';
    // 定義 useSoftDeletes 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $useSoftDeletes = false;
    // 定義 allowedFields 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $allowedFields  = [
        'name',
        'uid',
        'class',
        'icon',
        'summary',
    ];
    // 定義 useTimestamps 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $useTimestamps      = true;
    // 定義 validationRules 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $validationRules    = [];
    // 定義 validationMessages 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $validationMessages = [];
    // 定義 skipValidation 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $skipValidation     = false;
}
