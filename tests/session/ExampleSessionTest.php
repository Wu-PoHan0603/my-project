<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ExampleSessionTest extends CIUnitTestCase
{
    // 定義 testSessionSimple 操作，這裡的參數描述呼叫時要提供的輸入。
    public function testSessionSimple(): void
    {
        $session = service('session');

        $session->set('logged_in', 123);
        // 執行組好的查詢。
        $this->assertSame(123, $session->get('logged_in'));
    }
}
