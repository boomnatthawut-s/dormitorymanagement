        </main>
        <footer class="app-footer">
            © <?= date('Y') + 543 ?> <?= e(setting('dorm_name', APP_NAME)) ?> · โทร <?= e(setting('dorm_phone')) ?>
        </footer>
    </div>
</div>
<nav class="bottom-nav d-lg-none no-print" aria-label="เมนูด่วน">
    <?php foreach ($menu as $item): if ($item[1] === null || !isset($tabs[$item[0]])) continue; ?>
        <a href="<?= e($item[1]) ?>"<?= $active === $item[0] ? ' class="active" aria-current="page"' : '' ?>>
            <i class="bi <?= e($item[2]) ?>"></i><?= e($tabs[$item[0]]) ?>
            <?php if ($item[4] > 0): ?><span class="nav-count"><?= $item[4] ?></span><?php endif; ?>
        </a>
    <?php endforeach; ?>
    <button type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar"><i class="bi bi-list"></i>เมนูอื่น</button>
</nav>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
<?php if (!empty($pageScripts)) echo $pageScripts; ?>
</body>
</html>
