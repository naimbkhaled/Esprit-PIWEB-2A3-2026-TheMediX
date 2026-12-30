<footer class="footer">
    <span>&copy; <?= date('Y') ?> Medix - The Medix</span>
    <div class="footer-links">
        <?php if (mezen_rendez_vous_isLoggedIn()): ?>
            <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url(mezen_rendez_vous_roleDashboardPage((string) ($_SESSION['role'] ?? 'patient')))) ?>">Tableau de bord</a>
            <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('profile')) ?>">Mon profil</a>
        <?php endif; ?>
    </div>
</footer>
