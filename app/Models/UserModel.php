<?php

namespace App\Models;

use CodeIgniter\Model;

// 宣告 UserModel 類別，將此元件的設定與操作集中在同一處。
class UserModel extends Model
{
    // 這個 Model 操作 users 資料表
    protected $table            = 'users';

    // users 資料表的主鍵欄位
    protected $primaryKey       = 'id';
    // 定義 useAutoIncrement 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $useAutoIncrement = true;

    // 查詢結果以關聯陣列形式回傳
    protected $returnType       = 'array';
    // 定義 useSoftDeletes 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $useSoftDeletes   = false;
    // 定義 protectFields 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $protectFields    = true;

    // 只允許 Model 寫入這兩個欄位
    protected $allowedFields    = [
        'username',
        'password_hash',
        'display_name',
    ];

    // 定義 allowEmptyInserts 的初始值，供目前元件使用或讓部署設定覆寫。
    protected bool $allowEmptyInserts = false;
    // 定義 updateOnlyChanged 的初始值，供目前元件使用或讓部署設定覆寫。
    protected bool $updateOnlyChanged = true;

    // 定義 casts 的初始值，供目前元件使用或讓部署設定覆寫。
    protected array $casts = [];
    // 定義 castHandlers 的初始值，供目前元件使用或讓部署設定覆寫。
    protected array $castHandlers = [];

    // Dates
    // 新增時自動寫入 created_at，更新時自動寫入 updated_at
    protected $useTimestamps = true;
    // 定義 dateFormat 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $dateFormat    = 'datetime';
    // 定義 createdField 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $createdField  = 'created_at';
    // 定義 updatedField 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $updatedField  = 'updated_at';
    // 定義 deletedField 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [];
    // 定義 validationMessages 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $validationMessages   = [];
    // 定義 skipValidation 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $skipValidation       = false;
    // 定義 cleanValidationRules 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    // 定義 beforeInsert 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $beforeInsert   = [];
    // 定義 afterInsert 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $afterInsert    = [];
    // 定義 beforeUpdate 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $beforeUpdate   = [];
    // 定義 afterUpdate 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $afterUpdate    = [];
    // 定義 beforeFind 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $beforeFind     = [];
    // 定義 afterFind 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $afterFind      = [];
    // 定義 beforeDelete 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $beforeDelete   = [];
    // 定義 afterDelete 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $afterDelete    = [];
}
