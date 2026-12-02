<?php /** @var int|null $route_no */ ?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>新增案主結果</title>
<?php /* 連結本頁需要使用的樣式資源。 */ ?>
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">    
</head>

<body>
    <div class="layout">

        <?= view('layout/sidebar', [], ['saveData' => false]) ?>

<?php /* 主要頁面內容由 main 包住，供閱讀器和鍵盤導覽快速定位。 */ ?>
        <main class="content">
            <?= view('layout/breadcrumb', [], ['saveData' => false]) ?>
            <h1>接收到的案主資料</h1>

            <p>案主姓名：<?= esc($ct_name ?? '') ?></p>
            <p>案主地址：<?= esc($ct_addr ?? '') ?></p>
            <p>路線編號：<?= esc($route_no ?? '') ?></p>

            <a href="<?= base_url('clients/create') ?>">返回新增畫面</a>
        </main>

    </div>
</body>

</html>