<main class="pg" style="max-width:760px;margin:3rem auto;text-align:center;">
  <div style="display:flex;justify-content:flex-end;">
    <button class="ib" id="theme" type="button" title="Mode clair / sombre">
      <svg class="ic m"><use href="#i-moon"/></svg>
      <svg class="ic s"><use href="#i-sun"/></svg>
    </button>
  </div>
  <section class="card" style="padding:2.5rem;">
    <span class="logo" style="width:3.5rem;height:3.5rem;margin:0 auto 1rem;">
      <svg class="ic" style="width:1.8rem;height:1.8rem;"><use href="#i-pulse"/></svg>
    </span>
    <h1 style="font-size:1.8rem;margin-bottom:.5rem;">THE MEDIX</h1>
    <p style="color:var(--mu);margin-bottom:1.75rem;">
      Rejoignez des groupes thématiques, échangez avec d’autres patients, posez des questions et partagez vos conseils.
    </p>
    <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupes')) ?>" class="btn pri">
      <svg class="ic"><use href="#i-users"/></svg> Accéder aux groupes de soutien
    </a>
  </section>
</main>
