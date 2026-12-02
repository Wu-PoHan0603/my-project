<?php
/**
 * Controller 傳入的送餐員與餐線資料。
 *
 * @var array $staff
 * @var array $routes
 * @var array $selectedRouteIds
 */

// 整理資料，確保收到的格式正確。
$staff = is_array($staff ?? null) ? $staff : [];
$routes = is_array($routes ?? null) ? $routes : [];
$selectedRouteIds = is_array($selectedRouteIds ?? null)
    ? array_map('intval', $selectedRouteIds)
    : [];

$staffId = (int) ($staff['id'] ?? 0);

// 取得登入者資訊。
$currentUsername = session()->get('username') ?? '未取得帳號';
$currentDisplayName = session()->get('display_name') ?: $currentUsername;

$roleLabels = [
    'admin'  => '系統管理員',
    'staff'  => '工作人員',
    'viewer' => '唯讀使用者',
];

$currentRole = session()->get('role') ?? '';
$currentRoleLabel = $roleLabels[$currentRole] ?? '未設定角色';
$canManageStaff = in_array($currentRole, ['admin', 'staff'], true);

// 取得驗證錯誤與一般錯誤訊息。
$errors = session()->getFlashdata('errors') ?? [];
$errors = is_array($errors) ? $errors : [];
$errorMessage = session()->getFlashdata('error') ?? '';

// 驗證失敗時保留表單中的啟用狀態。
$activeValue = (string) old('is_active', $staff['is_active'] ?? '1');

// 保留使用者送出的餐線；第一次開啟時使用資料庫現有餐線。
$hasSubmittedRoutes = old('route_ids_submitted') === '1';
$oldRouteIds = old('route_ids');

$checkedRouteIds = $hasSubmittedRoutes
    ? (is_array($oldRouteIds) ? array_map('intval', $oldRouteIds) : [])
    : $selectedRouteIds;
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= esc(base_url('css/style.css')) ?>">
    <title>修改送餐員資料｜暖途 CareRoute</title>
</head>

<body>
<div class="layout">

    <!-- 系統側邊導覽 -->
    <?= view('layout/sidebar', [], ['saveData' => false]) ?>

    <!-- 修改表單主要內容 -->
    <main class="content">
        <?= view('layout/breadcrumb', [], ['saveData' => false]) ?>

        <h1>修改送餐員資料：<?= esc($staff['staff_name'] ?? '') ?></h1>

        <!-- 顯示操作或欄位錯誤 -->
        <?php if ($errorMessage !== ''): ?>
            <div class="detail-alert detail-alert-error" role="alert">
                <?= esc($errorMessage) ?>
            </div>
        <?php endif; ?>

        <?php if (! empty($errors)): ?>
            <div class="detail-alert detail-alert-error" role="alert">
                <p>請檢查以下欄位：</p>
                <ul>
                    <?php foreach ($errors as $message): ?>
                        <li><?= esc($message) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <section class="delivery-staff-card" aria-labelledby="edit-staff-title">
            <h2 id="edit-staff-title">送餐員資料</h2>

            <form
                action="<?= esc(base_url('delivery_staff/update/' . $staffId)) ?>"
                method="post"
                class="client-detail-form"
            >
                <?= csrf_field() ?>

                <div class="client-detail-form-grid">
                    <div class="client-detail-form-field">
                        <label for="username">APP 帳號</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="<?= esc(old('username', $staff['app_account'] ?? ''), 'attr') ?>"
                            pattern="A[0-9]{2}-[0-9]{3}"
                            maxlength="7"
                            placeholder="例如：A10-111"
                            required
                        >
                    </div>

                    <div class="client-detail-form-field">
                        <label for="staff_name">送餐員姓名</label>
                        <input
                            type="text"
                            id="staff_name"
                            name="staff_name"
                            value="<?= esc(old('staff_name', $staff['staff_name'] ?? ''), 'attr') ?>"
                            maxlength="100"
                            required
                        >
                    </div>

                    <div class="client-detail-form-field">
                        <label for="gender">性別</label>
                        <?php $genderValue = old('gender', $staff['gender'] ?? ''); ?>
                        <select id="gender" name="gender">
                            <option value="">請選擇</option>
                            <option value="男" <?= $genderValue === '男' ? 'selected' : '' ?>>男</option>
                            <option value="女" <?= $genderValue === '女' ? 'selected' : '' ?>>女</option>
                            <option value="其他" <?= $genderValue === '其他' ? 'selected' : '' ?>>其他</option>
                        </select>
                    </div>

                    <div class="client-detail-form-field">
                        <label for="age">年齡</label>
                        <input
                            type="number"
                            id="age"
                            name="age"
                            value="<?= esc(old('age', $staff['age'] ?? ''), 'attr') ?>"
                            min="0"
                            max="120"
                        >
                    </div>

                    <div class="client-detail-form-field">
                        <label for="phone">執行手機</label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            value="<?= esc(old('phone', $staff['phone'] ?? ''), 'attr') ?>"
                            maxlength="30"
                        >
                    </div>

                    <div class="client-detail-form-field">
                        <label for="address">地址</label>
                        <input
                            type="text"
                            id="address"
                            name="address"
                            value="<?= esc(old('address', $staff['address'] ?? ''), 'attr') ?>"
                            maxlength="255"
                        >
                    </div>

                    <div class="client-detail-form-field">
                        <label for="hire_date">到職日</label>
                        <input
                            type="date"
                            id="hire_date"
                            name="hire_date"
                            value="<?= esc(old('hire_date', $staff['hire_date'] ?? ''), 'attr') ?>"
                        >
                    </div>

                    <div class="client-detail-form-field">
                        <label for="password">重設登入密碼</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            minlength="8"
                            maxlength="255"
                            autocomplete="new-password"
                        >
                        <small>不修改密碼時請留空。</small>
                    </div>

                    <div class="client-detail-form-field">
                        <label for="is_active">送餐員啟用狀態</label>
                        <div class="staff-status-toggle">
                            <input type="hidden" name="is_active" value="0">

                            <input
                                type="checkbox"
                                id="is_active"
                                name="is_active"
                                value="1"
                                class="staff-switch-input"
                                role="switch"
                                aria-label="送餐員啟用狀態"
                                <?= $activeValue === '1' ? 'checked' : '' ?>
                            >

                            <label class="staff-switch-label" for="is_active">
                                <span class="staff-switch-track" aria-hidden="true">
                                    <span class="staff-switch-knob"></span>
                                </span>
                                <span class="staff-switch-text">
                                    <span class="staff-switch-on">啟用</span>
                                    <span class="staff-switch-off">停用</span>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- 提供目前未指派或已屬於這位送餐員的餐線 -->
                <fieldset class="delivery-route-choice">
                    <legend>負責餐線</legend>
                    <p class="delivery-route-help">勾選要指派給這位送餐員的餐線。</p>

                    <!-- 讓表單能辨識「已送出但未勾選餐線」 -->
                    <input type="hidden" name="route_ids_submitted" value="1">

                    <?php if (! empty($routes)): ?>
                        <div class="delivery-route-checkbox-grid">
                            <?php foreach ($routes as $route): ?>
                                <?php
                                $routeId = (int) ($route['id'] ?? 0);
                                $routeNo = $route['route_no'] ?? '';
                                $isRouteChecked = in_array(
                                    $routeId,
                                    $checkedRouteIds,
                                    true
                                );
                                ?>

                                <label class="delivery-route-checkbox">
                                    <input
                                        type="checkbox"
                                        name="route_ids[]"
                                        value="<?= esc((string) $routeId, 'attr') ?>"
                                        <?= $isRouteChecked ? 'checked' : '' ?>
                                    >
                                    <span>路線 <?= esc((string) $routeNo) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="delivery-route-empty">目前沒有可指派的餐線。</p>
                    <?php endif; ?>
                </fieldset>

                <div class="client-detail-form-actions">
                    <button type="submit" class="btn btn-primary">
                        儲存修改
                    </button>

                    <a
                        href="<?= esc(base_url('delivery_staff')) ?>"
                        class="btn btn-secondary"
                    >
                        取消
                    </a>
                </div>
            </form>
        </section>
    </main>
</div>
</body>
</html>