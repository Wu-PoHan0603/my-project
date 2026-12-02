<?= $this->include('operations/header') ?>
<div class="page-actions">
    <a href="<?= site_url('route-planner') ?>" class="btn btn-secondary">開啟餐線規劃地圖</a>
</div>
<?php /* 用區段整理同一主題的內容，與相鄰的操作區分開。 */ ?>
<section>
    <div class="page-actions"><label>案主餐線 <select data-client-route><option value="">全部餐線</option></select></label></div>
<?php /* 地圖容器的資料屬性提供即時配送與案主站點兩個查詢網址。 */ ?>
    <div class="map" data-live="<?= esc(site_url('operations/live'), 'attr') ?>" data-client-locations="<?= esc(site_url('operations/map/clients'), 'attr') ?>" aria-label="配送即時地圖"></div>
    <p data-client-count role="status"></p>
    <ul data-live-list aria-label="配送定位狀態"></ul>
</section>
</main>
</div>
</body>
</html>
