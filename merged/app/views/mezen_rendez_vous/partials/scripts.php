<script src="<?= BASE_URL ?>/js/mezen_rendez_vous/theme.js"></script>
<script src="<?= BASE_URL ?>/js/mezen_rendez_vous/sidebar.js"></script>
<script src="<?= BASE_URL ?>/js/thamer_vaccination/sweetalert2.all.min.js?v=<?= filemtime(ROOT . '/public/js/thamer_vaccination/sweetalert2.all.min.js') ?>"></script>
<script src="<?= BASE_URL ?>/js/mezen_rendez_vous/validation.js?v=<?= filemtime(ROOT . '/public/js/mezen_rendez_vous/validation.js') ?>"></script>
<?php if (!empty($extraScripts)): ?>
<?= $extraScripts ?>
<?php endif; ?>
</body>
</html>
