<?php

namespace Tests\Support\Database\Seeds;

use CodeIgniter\Database\Seeder;

// 宣告 ExampleSeeder 類別，將此元件的設定與操作集中在同一處。
class ExampleSeeder extends Seeder
{
    // 由終端指令呼叫，執行此作業的主要流程。
    public function run(): void
    {
        // 整理 $factories使用的欄位與值。
        $factories = [
            [
                'name'    => 'Test Factory',
                'uid'     => 'test001',
                'class'   => 'Factories\Tests\NewFactory',
                'icon'    => 'fas fa-puzzle-piece',
                'summary' => 'Longer sample text for testing',
            ],
            [
                'name'    => 'Widget Factory',
                'uid'     => 'widget',
                'class'   => 'Factories\Tests\WidgetPlant',
                'icon'    => 'fas fa-puzzle-piece',
                'summary' => 'Create widgets in your factory',
            ],
            [
                'name'    => 'Evil Factory',
                'uid'     => 'evil-maker',
                'class'   => 'Factories\Evil\MyFactory',
                'icon'    => 'fas fa-book-dead',
                'summary' => 'Abandon all hope, ye who enter here',
            ],
        ];

        // 取得本步驟後續使用的查詢產生器。
        $builder = $this->db->table('factories');

        // 依序處理 $factories 中的資料。
        foreach ($factories as $factory) {
            // 新增符合欄位規則的記錄。
            $builder->insert($factory);
        }
    }
}
