<!doctype html>
<html lang="zh-TW">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title) ?>｜暖途 CareRoute</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/operations.css') ?>">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
    <script src="<?= base_url('js/operations.js') ?>" defer></script>
</head>
<body>
<div class="layout">
    <?= view('layout/sidebar', [], ['saveData' => false]) ?>
<main class="content operations-content">
    <?= view('layout/breadcrumb', ['title' => $title, 'client' => $client ?? null], ['saveData' => false]) ?>
    <h1><?= esc($title) ?></h1>
    <?php if ($error = session()->getFlashdata('error')): ?><p class="error" role="alert"><?= esc($error) ?></p><?php endif ?>
    <?php if ($success = session()->getFlashdata('success')): ?><p role="status"><?= esc($success) ?></p><?php endif ?>
