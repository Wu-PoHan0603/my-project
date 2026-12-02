<?php

namespace App\Models;

use CodeIgniter\Model;

// 對應送餐員資料表
class DeliveryStaffModel extends Model
{
    // 指定要操作的資料表
    protected $table = 'delivery_staff';

    // 指定資料表主鍵
    protected $primaryKey = 'id';

    // 查詢結果以陣列形式回傳
    protected $returnType = 'array';
    // 定義 useSoftDeletes 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $useSoftDeletes = true;
    // 定義 deletedField 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $deletedField = 'deleted_at';

    // 允許新增或修改的欄位
    protected $allowedFields = [
        'user_id',
        'staff_name',
        'gender',
        'age',
        'phone',
        'address',
        'hire_date',
        'is_active',
    ];

    // 集中定義可派送帳號，須啟用、未移除且具有送餐員角色。
    public function activeCouriers(): \CodeIgniter\Database\BaseBuilder
    {
        return $this->db->table('delivery_staff s')
            // 指定本次查詢需要的欄位。
            ->select('s.id, s.staff_name')
            // 把關聯表的資料接入此次查詢。
            ->join('users u', 'u.id = s.user_id')
            // 追加查詢條件，縮小符合的記錄範圍。
            ->where(['s.is_active' => 1, 's.deleted_at' => null, 'u.role' => 'courier']);
    }

    // 新增或修改時自動更新時間欄位
    protected $useTimestamps = true;

    // 指定建立時間欄位
    protected $createdField = 'created_at';

    // 指定修改時間欄位
    protected $updatedField = 'updated_at';

    // 指定資料庫時間格式
    protected $dateFormat = 'datetime';
}