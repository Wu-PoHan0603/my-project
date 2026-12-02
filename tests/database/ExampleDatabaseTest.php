<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\Database\Seeds\ExampleSeeder;
use Tests\Support\Models\ExampleModel;

/**
 * @internal
 */
final class ExampleDatabaseTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    // 定義 seed 的初始值，供目前元件使用或讓部署設定覆寫。
    protected $seed = ExampleSeeder::class;

    // 定義 testModelFindAll 操作，這裡的參數描述呼叫時要提供的輸入。
    public function testModelFindAll(): void
    {
        // 建立 ExampleModel，作為後續操作的資料表模型。
        $model = new ExampleModel();

        // Get every row created by ExampleSeeder
        $objects = $model->findAll();

        // Make sure the count is as expected
        $this->assertCount(3, $objects);
    }

    // 定義 testSoftDeleteLeavesRow 操作，這裡的參數描述呼叫時要提供的輸入。
    public function testSoftDeleteLeavesRow(): void
    {
        // 建立 ExampleModel，作為後續操作的資料表模型。
        $model = new ExampleModel();
        $this->setPrivateProperty($model, 'useSoftDeletes', true);
        $this->setPrivateProperty($model, 'tempUseSoftDeletes', true);

        /** @var stdClass $object */
        $object = $model->first();
        // 依模型或查詢設定移除符合條件的資料。
        $model->delete($object->id);

        // The model should no longer find it
        $this->assertNull($model->find($object->id));

        // ... but it should still be in the database
        $result = $model->builder()->where('id', $object->id)->get()->getResult();

        $this->assertCount(1, $result);
    }
}
