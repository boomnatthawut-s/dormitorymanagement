        </main>
        <footer class="app-footer">
            © <?= date('Y') + 543 ?> <?= e(setting('dorm_name', APP_NAME)) ?> · โทร <?= e(setting('dorm_phone')) ?>
        </footer>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
<?php if (!empty($pageScripts)) echo $pageScripts; ?>
</body>
</html>
