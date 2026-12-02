<!doctype html>
<html lang="zh-TW">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>確認永久刪除｜暖途 CareRoute</title>
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
</head>
<body>
<div class="layout">
    <?= view('layout/sidebar', [], ['saveData' => false]) ?>
    <main class="content">
        <?= view('layout/breadcrumb', [], ['saveData' => false]) ?>
        <h1>確認永久刪除</h1>
        <section class="delivery-staff-card">
            <h2><?= esc($type === 'clients' ? '案主' : '送餐員') ?> · <?= esc($name) ?>（#<?= (int) $id ?>）</h2>
            <?php if ($blocked): ?>
                <p>此筆資料已有配送或錨點紀錄，必須保留在資源回收桶。</p>
            <?php else: ?>
                <p>永久刪除後無法還原。</p>
                <form method="post" action="<?= site_url('trash/' . $type . '/' . $id . '/purge') ?>">
                    <?= csrf_field() ?>
                    <p><label><input type="checkbox" name="confirm" value="yes" required> 我確認要永久刪除這筆資料</label></p>
                    <button class="btn btn-danger">確認永久刪除</button>
                </form>
            <?php endif ?>
            <p><a class="btn btn-secondary" href="<?= site_url('trash') ?>">返回資源回收桶</a></p>
        </section>
    </main>
</div>
</body>
</html>
