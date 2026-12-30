<div class="card" style="text-align:center; padding:2.5rem 1.5rem;">
    <div class="eyebrow">Erreur 403</div>
    <h2 style="font-size:1.75rem; margin:.35rem 0 .6rem;">Accès refusé</h2>
    <p class="muted" style="max-width:440px; margin:0 auto 1.5rem;">
        Vous n'avez pas les autorisations nécessaires pour accéder à cette page ou à cette ressource.
    </p>
    <?php if (mezen_rendez_vous_isLoggedIn()): ?>
        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url(mezen_rendez_vous_roleDashboardPage((string) ($_SESSION['role'] ?? 'patient')))) ?>" class="btn pri">Retour au tableau de bord</a>
    <?php else: ?>
        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('login')) ?>" class="btn pri">Se connecter</a>
    <?php endif; ?>
</div>
