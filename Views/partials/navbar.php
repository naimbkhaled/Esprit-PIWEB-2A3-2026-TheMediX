<!-- ===== NAVBAR PATIENT ($currentPage) ===== -->
<nav class="navbar navbar-expand-lg top sticky-top shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= e(url('groupes')) ?>">
      <i class="bi bi-heart-pulse text-hc fs-4"></i>
      <span>THE MEDIX</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#medixNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="medixNav">
      <ul class="navbar-nav me-auto ms-lg-4 gap-2">
        <li class="nav-item">
          <a class="nav-link<?= ($currentPage ?? '') === 'groupes' ? ' active fw-semibold' : '' ?>" href="<?= e(url('groupes')) ?>">
            <i class="bi bi-people"></i> Groupes de soutien
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link<?= ($currentPage ?? '') === 'groupe-form' ? ' active fw-semibold' : '' ?>" href="<?= e(url('groupe-form')) ?>">
            <i class="bi bi-plus-circle"></i> Créer un groupe
          </a>
        </li>
      </ul>
      <div class="d-flex align-items-center gap-3 mt-3 mt-lg-0">
        <span class="badge bg-light text-dark border py-2 px-3 d-flex align-items-center gap-2">
          <i class="bi bi-person-circle text-hc"></i>
          <span><?= e($user ? $user->getNomComplet() : 'Espace Patient') ?></span>
        </span>
        <button id="themeToggle" class="btn btn-sm btn-outline-light" type="button" title="Basculer le thème clair/sombre"></button>
      </div>
    </div>
  </div>
</nav>
