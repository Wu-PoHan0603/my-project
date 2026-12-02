<?= $this->include('operations/header') ?>
<div class="page-actions">
    <a href="<?= site_url('route-planner') ?>" class="btn btn-secondary">開啟餐線規劃地圖</a>
</div>
<section>
    <div class="map" data-live="<?= esc(site_url('operations/live'), 'attr') ?>" aria-label="配送即時地圖"></div>
    <ul data-live-list aria-label="配送定位狀態"></ul>
</section>
</main>
</div>
</body>
</html>
