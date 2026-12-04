<footer class="footer">
    <span>&copy; <?= date('Y') ?> Medix - The Medix</span>
    <div class="footer-links">
        <?php if (isLoggedIn()): ?>
            <a href="<?= e(url(roleDashboardPage((string) ($_SESSION['role'] ?? 'patient')))) ?>">Tableau de bord</a>
            <a href="<?= e(url('profile')) ?>">Mon profil</a>
        <?php endif; ?>
    </div>
</footer>
