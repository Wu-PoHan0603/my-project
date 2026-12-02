<!doctype html>
<html lang="zh-TW">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>資源回收桶｜暖途 CareRoute</title>
<?php /* 連結本頁需要使用的樣式資源。 */ ?>
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
</head>
<body>
<div class="layout">
    <?= view('layout/sidebar', [], ['saveData' => false]) ?>
<?php /* 主要頁面內容由 main 包住，供閱讀器和鍵盤導覽快速定位。 */ ?>
    <main class="content">
        <?= view('layout/breadcrumb', [], ['saveData' => false]) ?>
        <h1>資源回收桶</h1>
        <?php foreach (['success', 'error'] as $kind): ?>
            <?php if ($message = session()->getFlashdata($kind)): ?><p class="message-<?= $kind ?>" role="<?= $kind === 'error' ? 'alert' : 'status' ?>"><?= esc($message) ?></p><?php endif ?>
        <?php endforeach ?>
        <?php foreach (['clients' => ['案主', $clients, 'ct_name', 'd_date'], 'delivery_staff' => ['送餐員', $staff, 'staff_name', 'deleted_at']] as $type => [$label, $records, $nameField, $dateField]): ?>
<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
            <section class="delivery-staff-card">
                <h2><?= esc($label) ?></h2>
                <?php if (!$records): ?><p>目前沒有已移除的<?= esc($label) ?>。</p><?php else: ?>
                    <div class="delivery-staff-table-wrap">
<?php /* 使用表格呈現可按欄位對照的資料。 */ ?>
                        <table class="client-table">
<?php /* 表頭定義各欄位名稱，供視覺及輔助工具識別。 */ ?>
                            <thead><tr><th>編號</th><th>姓名</th><th>移除時間</th><?php if ($canManage): ?><th>操作</th><?php endif ?></tr></thead>
<?php /* 表身放置查詢結果或空資料提示。 */ ?>
                            <tbody>
                            <?php foreach ($records as $record):
                                $url = site_url('trash/' . $type . '/' . $record['id']);
                                $removed = \CodeIgniter\I18n\Time::parse($record[$dateField], config('App')->appTimezone)->setTimezone('Asia/Taipei');
                            ?>
                                <tr>
                                    <td><?= (int) $record['id'] ?></td><td><?= esc($record[$nameField]) ?></td><td><?= esc($removed->format('Y-m-d H:i:s')) ?></td>
                                    <?php if ($canManage): ?><td>
<?php /* 此動作會修改資料，使用 POST 並在表單內附上防偽權杖。 */ ?>
                                        <form action="<?= $url ?>/restore" class="action-form" method="post"><?= csrf_field() ?><button class="btn btn-secondary">還原</button></form>
                                        <a href="<?= $url ?>/confirm" class="btn btn-danger">永久刪除</a>
                                    </td><?php endif ?>
                                </tr>
                            <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif ?>
            </section>
        <?php endforeach ?>
    </main>
</div>
</body>
</html>
