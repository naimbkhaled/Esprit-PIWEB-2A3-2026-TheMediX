<?php
$nbCarnets = (int)($summary['carnets'] ?? 0);
$nbMesures = (int)($summary['mesures'] ?? 0);
$cible = (int)($summary['cible'] ?? 0);
$horsCible = (int)($summary['basse'] ?? 0) + (int)($summary['elevee'] ?? 0);
$pctCible = $nbMesures ? (int)round(100 * $cible / $nbMesures) : 0;
?>
<div class="g">
  <div class="c12 kpis4">
    <div class="card kpi">
      <span class="kic"><svg class="ic"><use href="#i-book"/></svg></span>
      <div><small>Carnets</small><b><?= $nbCarnets ?></b><em>actifs</em></div>
    </div>
    <div class="card kpi">
      <span class="kic"><svg class="ic"><use href="#i-pulse"/></svg></span>
      <div><small>Mesures</small><b><?= $nbMesures ?></b><em>enregistrées</em></div>
    </div>
    <div class="card kpi ok">
      <span class="kic"><svg class="ic"><use href="#i-check"/></svg></span>
      <div><small>Dans la cible</small><b><?= $pctCible ?>%</b><em><?= $cible ?> mesure(s)</em></div>
    </div>
    <div class="card kpi <?= $horsCible > 0 ? 'bad' : '' ?>">
      <span class="kic"><svg class="ic"><use href="#i-alert"/></svg></span>
      <div><small>Hors cible</small><b><?= $horsCible ?></b><em>à surveiller</em></div>
    </div>
  </div>

  <?php if (!$carnets): ?>
    <section class="card c12 center" style="padding:2.5rem">
      <h2 style="margin-bottom:.5rem">Aucun carnet glycémique</h2>
      <p style="color:var(--mu);margin-bottom:1.25rem">Créez votre premier carnet patient pour suivre les glycémies.</p>
      <a class="btn pri" href="<?= FRONT ?>&c=carnet&a=create">
        <svg class="ic"><use href="#i-plus"/></svg>Créer un carnet
      </a>
    </section>
  <?php else: ?>
    <?php foreach ($carnets as $c):
      $nb = (int)$c['nb'];
      $ok = (int)($c['nb_cible'] ?? 0);
      $pct = $nb ? (int)round(100 * $ok / $nb) : 0;
      $typeCls = $c['type_diabete'] === 'Type 1' ? 'prog' : ($c['type_diabete'] === 'Type 2' ? 'fait' : 'warn');
    ?>
      <article class="card c4 carnet-card">
        <div class="carnet-top">
          <span class="av big" style="--h:<?= ramez_glycimie_avatarHue($c['patient_nom']) ?>"><?= ramez_glycimie_e(ramez_glycimie_initials($c['patient_nom'])) ?></span>
          <div style="min-width:0;flex:1">
            <h3 style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= ramez_glycimie_e($c['patient_nom']) ?></h3>
            <span class="chip <?= $typeCls ?>"><i></i><?= ramez_glycimie_e($c['type_diabete']) ?></span>
          </div>
        </div>

        <div class="carnet-meta">
          <div><small>Mesures</small><b><?= $nb ?></b></div>
          <div><small>Moyenne</small><b><?= $c['moyenne'] !== null ? ramez_glycimie_e($c['moyenne']) . ' g/L' : '—' ?></b></div>
          <div><small>Cible</small><b><?= $nb ? $pct . '%' : '—' ?></b></div>
        </div>

        <small>Objectif : <?= ramez_glycimie_e($c['objectif_min']) ?> – <?= ramez_glycimie_e($c['objectif_max']) ?> g/L</small>

        <div class="carnet-foot">
          <a class="btn pri" href="<?= FRONT ?>&c=carnet&a=show&id=<?= (int)$c['id'] ?>">Ouvrir le carnet</a>
          <div class="acts">
            <a class="ib" href="<?= FRONT ?>&c=carnet&a=edit&id=<?= (int)$c['id'] ?>" title="Modifier">
              <svg class="ic"><use href="#i-edit"/></svg>
            </a>
            <form method="post" action="<?= FRONT ?>&c=carnet&a=delete&id=<?= (int)$c['id'] ?>" data-confirm="Supprimer le carnet de <?= ramez_glycimie_e($c['patient_nom']) ?> ?">
              <button type="submit" class="ib bad" title="Supprimer">
                <svg class="ic"><use href="#i-trash"/></svg>
              </button>
            </form>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
