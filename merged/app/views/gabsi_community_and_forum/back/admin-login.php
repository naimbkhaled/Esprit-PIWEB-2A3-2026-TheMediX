<main class="pg" style="max-width:460px;margin:4rem auto;">
  <div style="display:flex;justify-content:space-between;align-items:center;">
    <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupes')) ?>" class="lnk">
      <svg class="ic"><use href="#i-arrow-left"/></svg> Espace Patient
    </a>
    <button class="ib" id="theme" type="button" title="Mode clair / sombre">
      <svg class="ic m"><use href="#i-moon"/></svg>
      <svg class="ic s"><use href="#i-sun"/></svg>
    </button>
  </div>

  <section class="card" style="padding:2rem;">
    <div style="display:flex;align-items:center;gap:.85rem;margin-bottom:1.25rem;">
      <span class="logo"><svg class="ic"><use href="#i-shield"/></svg></span>
      <div>
        <small class="eyebrow">Back-Office · THE MEDIX</small>
        <h1 style="font-size:1.3rem;">Connexion Administrateur</h1>
      </div>
    </div>

    <form id="admin-login-form" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-login')) ?>" method="post">
      <?= gabsi_community_and_forum_csrf_field() ?>
      <?= gabsi_community_and_forum_champ('login', 'Identifiant', 'input', $old, $errors, 'Ex: admin') ?>
      <?= gabsi_community_and_forum_champ('mdp', 'Mot de passe', 'password', [], $errors, '••••••••') ?>
      <button type="submit" class="btn pri" style="width:100%;margin-top:.5rem;">
        <svg class="ic"><use href="#i-lock"/></svg> Se connecter
      </button>
    </form>

    <div class="nextbox" style="margin-top:1.25rem;font-size:12px;">
      <svg class="ic"><use href="#i-users"/></svg>
      <span>Compte démo : <strong>admin</strong> · Mot de passe : <strong>admin123</strong></span>
    </div>
  </section>
</main>
