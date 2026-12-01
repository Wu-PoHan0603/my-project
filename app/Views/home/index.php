<?php
/**
 * Controller 傳入首頁 View 的變數。
 *
 * @var string $greeting
 * @var string $username
 * @var string $displayName
 * @var string $roleLabel
 */

// 管理功能只對管理員與工作人員顯示。
// 後端路由仍會再次檢查權限。
$canManage = in_array(
    $roleLabel ?? '',
    ['系統管理員', '工作人員'],
    true
);
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">

    <title>系統首頁</title>
</head>

<body>
    <div class="layout">

        <aside class="sidebar">
            <h2>案主管理系統</h2>

            <nav aria-label="主要導覽">
                <a class="home-nav-current" href="<?= base_url('/') ?>">
                    首頁
                </a>

                <details class="sidebar-menu-group">
                    <summary>案主管理</summary>

                    <div class="sidebar-submenu">
                        <a href="<?= base_url('clients') ?>">案主資料</a>

                        <?php if ($canManage): ?>
                            <a href="<?= base_url('clients/create') ?>">新增案主</a>
                            <a href="<?= base_url('clients/import') ?>">匯入案主資料</a>
                            <a href="<?= base_url('clients/export') ?>">匯出案主資料</a>
                        <?php endif; ?>
                    </div>
                </details>

                <details class="sidebar-menu-group">
                    <summary>送餐員管理</summary>

                    <div class="sidebar-submenu">
                        <a href="<?= base_url('delivery_staff') ?>">送餐員資料</a>

                        <?php if ($canManage): ?>
                            <a href="<?= base_url('delivery-routes') ?>">路線指派</a>
                            <a href="<?= base_url('route-planner') ?>">地圖總覽</a>
                        <?php endif; ?>
                    </div>
                </details>

                <a href="<?= base_url('clients/trash') ?>">資源回收桶</a>
            </nav>

            <div class="sidebar-footer">
                <details class="sidebar-settings">
                    <summary class="sidebar-settings-trigger">個人設定</summary>

                    <div class="sidebar-settings-panel">
                        <p class="sidebar-account-row">
                            <span class="sidebar-account-label">登入帳號</span>
                            <strong class="sidebar-account-value">
                                <?= esc($username ?? '未取得帳號') ?>
                            </strong>
                        </p>

                        <p class="sidebar-account-row">
                            <span class="sidebar-account-label">顯示名稱</span>
                            <strong class="sidebar-account-value">
                                <?= esc($displayName ?? '') ?>
                            </strong>
                        </p>

                        <p class="sidebar-account-row">
                            <span class="sidebar-account-label">角色</span>
                            <strong class="sidebar-account-value">
                                <?= esc($roleLabel ?? '未設定角色') ?>
                            </strong>
                        </p>

                        <a
                            href="<?= base_url('change-password') ?>"
                            class="sidebar-settings-link"
                        >
                            更新密碼
                        </a>

                        <form
                            action="<?= base_url('logout') ?>"
                            method="post"
                            class="sidebar-logout-form"
                        >
                            <?= csrf_field() ?>

                            <button type="submit" class="sidebar-logout-button">
                                登出
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        </aside>

        <main class="content">
            <nav class="page-breadcrumb" aria-label="麵包屑導覽">
                <span aria-current="page">首頁</span>
            </nav>

            <section class="home-welcome">
                <h1>
                    <?= esc($greeting ?? '您好') ?>，
                    <?= esc($displayName ?? '') ?>
                </h1>

                <p>歡迎回到案主管理系統，請選擇下方功能開始工作。</p>
            </section>

            <section class="home-actions-section">
                <h2>案主管理</h2>
                <p>查詢、建立及整理案主資料。</p>

                <div class="home-actions">
                    <a class="home-action" href="<?= base_url('clients') ?>">
                        <h3>案主資料</h3>
                        <p>查詢案主名單，查看個案資料。</p>
                        <span>前往案主資料 →</span>
                    </a>

                    <?php if ($canManage): ?>
                        <a
                            class="home-action home-action-add"
                            href="<?= base_url('clients/create') ?>"
                        >
                            <h3>新增案主</h3>
                            <p>建立一筆新的案主基本資料。</p>
                            <span>新增案主 →</span>
                        </a>

                        <a class="home-action" href="<?= base_url('clients/import') ?>">
                            <h3>匯入案主資料</h3>
                            <p>使用 Excel 匯入案主資料。</p>
                            <span>前往資料匯入 →</span>
                        </a>

                        <a class="home-action" href="<?= base_url('clients/export') ?>">
                            <h3>匯出案主資料</h3>
                            <p>將案主資料匯出為 Excel。</p>
                            <span>匯出資料 →</span>
                        </a>
                    <?php endif; ?>

                    <a class="home-action" href="<?= base_url('clients/trash') ?>">
                        <h3>資源回收桶</h3>
                        <p>查看已移除的案主資料，並進行還原。</p>
                        <span>查看回收桶 →</span>
                    </a>
                </div>
            </section>

            <section class="home-actions-section">
                <h2>送餐員與路線管理</h2>
                <p>查看送餐員資料、維護路線指派及檢視地圖。</p>

                <div class="home-actions">
                    <a class="home-action" href="<?= base_url('delivery_staff') ?>">
                        <h3>送餐員資料</h3>
                        <p>查看送餐員名單、基本資料及負責餐線。</p>
                        <span>前往送餐員資料 →</span>
                    </a>

                    <?php if ($canManage): ?>
                        <a class="home-action" href="<?= base_url('delivery-routes') ?>">
                            <h3>路線指派</h3>
                            <p>管理送餐員負責的路線。</p>
                            <span>管理路線指派 →</span>
                        </a>

                        <a class="home-action" href="<?= base_url('route-planner') ?>">
                            <h3>地圖總覽</h3>
                            <p>依縣市和餐線查看案主位置與送餐路線。</p>
                            <span>開啟地圖總覽 →</span>
                        </a>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
</body>
</html>