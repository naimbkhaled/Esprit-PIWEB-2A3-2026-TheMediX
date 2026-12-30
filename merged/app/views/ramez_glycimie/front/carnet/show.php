<?php
$nb = (int)($stats['nb'] ?? 0);
$cible = (int)($stats['cible'] ?? 0);
$basse = (int)($stats['basse'] ?? 0);
$elevee = (int)($stats['elevee'] ?? 0);
$pct = $nb ? (int)round(100 * $cible / $nb) : 0;

if ($nb === 0) {
    $tierClass = 'silver';
    $tierLabel = 'En attente';
    $tierDesc = 'Ajoutez une première mesure pour calculer votre score.';
} elseif ($pct >= 70) {
    $tierClass = 'gold';
    $tierLabel = 'Or · Optimal';
    $tierDesc = "$cible mesure(s) sur $nb dans la cible.";
} elseif ($pct >= 40) {
    $tierClass = 'silver';
    $tierLabel = 'Argent · Modéré';
    $tierDesc = "$cible mesure(s) sur $nb dans la cible.";
} else {
    $tierClass = 'bronze';
    $tierLabel = 'Bronze · À surveiller';
    $tierDesc = "$cible mesure(s) sur $nb dans la cible.";
}

$lastMesure = $mesures[0] ?? null;
$chartRows = array_map(function ($m) use ($carnet) {
    return [
        'label' => date('d/m H:i', strtotime($m['date_mesure'])),
        'total' => (float)$carnet['objectif_max'],
        'done'  => (float)$m['valeur'],
    ];
}, array_reverse(array_slice($mesures, 0, 12)));
?>
<div class="crumb">
  <a href="<?= FRONT ?>&c=carnet">← Tous les carnets</a>
</div>

<div class="g">
  <aside class="c4 stack">
    <section class="card prof">
      <span class="av big" style="--h:<?= ramez_glycimie_avatarHue($carnet['patient_nom']) ?>"><?= ramez_glycimie_e(ramez_glycimie_initials($carnet['patient_nom'])) ?></span>
      <h2><?= ramez_glycimie_e($carnet['patient_nom']) ?></h2>
      <p><?= ramez_glycimie_e($carnet['type_diabete']) ?> · créé le <?= ramez_glycimie_fdate($carnet['date_creation'], false) ?></p>
      <dl>
        <dt>Objectif cible</dt><dd><span class="chip prog"><i></i><?= ramez_glycimie_e($carnet['objectif_min']) ?> – <?= ramez_glycimie_e($carnet['objectif_max']) ?> g/L</span></dd>
        <dt>Moyenne</dt><dd><?= $stats['moy'] !== null ? ramez_glycimie_e($stats['moy']) . ' g/L' : '—' ?></dd>
        <dt>Min / Max</dt><dd><?= $nb ? ramez_glycimie_e($stats['mini']) . ' / ' . ramez_glycimie_e($stats['maxi']) . ' g/L' : '—' ?></dd>
        <dt>Remarques</dt><dd><?= $carnet['remarques'] ? ramez_glycimie_e($carnet['remarques']) : 'Aucune' ?></dd>
      </dl>
      <div class="acts wrapx">
        <a class="btn pri" href="#form-mesure"><svg class="ic"><use href="#i-plus"/></svg>Mesure</a>
        <a class="btn" href="<?= FRONT ?>&c=carnet&a=edit&id=<?= (int)$carnet['id'] ?>"><svg class="ic"><use href="#i-edit"/></svg>Modifier</a>
        <button class="btn" type="button" onclick="window.print()"><svg class="ic"><use href="#i-print"/></svg>Imprimer</button>
        <form method="post" action="<?= FRONT ?>&c=carnet&a=delete&id=<?= (int)$carnet['id'] ?>" data-confirm="Supprimer ce carnet et ses mesures ?">
          <button class="btn bad" type="submit"><svg class="ic"><use href="#i-trash"/></svg>Supprimer</button>
        </form>
      </div>
    </section>

    <section class="card shieldcard <?= $tierClass ?>">
      <div class="rg" id="carnet-ring"></div>
      <div>
        <small class="eyebrow">Équilibre glycémique</small>
        <h3><?= ramez_glycimie_e($tierLabel) ?></h3>
        <p><?= ramez_glycimie_e($tierDesc) ?></p>
      </div>
    </section>

    <?php if ($nb > 0): ?>
      <section class="card center">
        <div class="card-h"><h2>Répartition des mesures</h2></div>
        <div class="rg xl" id="carnet-donut"></div>
        <ul class="leg">
          <li><i class="dotc sg-ok"></i>Dans la cible <b><?= $cible ?></b></li>
          <li><i class="dotc sg-warn"></i>Basse (&lt; <?= ramez_glycimie_e($carnet['objectif_min']) ?>) <b><?= $basse ?></b></li>
          <li><i class="dotc sg-bad"></i>Élevée (&gt; <?= ramez_glycimie_e($carnet['objectif_max']) ?>) <b><?= $elevee ?></b></li>
        </ul>
      </section>
    <?php endif; ?>
  </aside>

  <div class="c8 stack">
    <?php if ($nb > 0): ?>
      <section class="card">
        <div class="card-h">
          <h2>Évolution glycémique (g/L)</h2>
          <div class="legend">
            <span><i class="dot l1"></i>Seuil max (<?= ramez_glycimie_e($carnet['objectif_max']) ?>)</span>
            <span><i class="dot l2"></i>Glycémie mesurée</span>
          </div>
        </div>
        <div id="carnet-line"></div>
      </section>
    <?php endif; ?>

    <section class="card" id="form-mesure">
      <div class="card-h">
        <h2>Nouvelle mesure glycémique</h2>
        <span class="chip prog"><i></i>Saisie directe</span>
      </div>
      <?php
      $fields = RamezMesureGlycemiqueRepository::$fields;
      $item = array_merge(['carnet_id' => $carnet['id']], $mesureOld ?? []);
      $errors = $mesureErrors ?? [];
      $hidden = ['carnet_id'];
      $url = FRONT . '&c=mesure&a=store';
      $submit = 'Ajouter la mesure';
      $cancel = null;
      $heading = null;
      $inline = true;
      include ROOT . '/app/views/ramez_glycimie/shared/form.php';
      ?>
    </section>

    <section class="card">
      <div class="card-h">
        <h2>Historique des mesures</h2>
        <span class="chip <?= $pct >= 70 ? 'fait' : ($pct >= 40 ? 'prog' : 'retard') ?>"><i></i><?= $pct ?>% dans la cible</span>
      </div>
      <div class="bar"><i style="width:<?= $pct ?>%"></i></div>

      <?php if ($lastMesure):
        $lv = (float)$lastMesure['valeur'];
        $lStatus = $lv < $carnet['objectif_min'] ? 'Basse (hypoglycémie)' : ($lv > $carnet['objectif_max'] ? 'Élevée (hyperglycémie)' : 'Dans la cible');
      ?>
        <div class="nextbox">
          <svg class="ic"><use href="#i-clock"/></svg>
          <span>Dernière mesure : <b><?= ramez_glycimie_e($lastMesure['valeur']) ?> g/L</b> (<?= ramez_glycimie_e($lastMesure['moment']) ?>) — <?= $lStatus ?></span>
        </div>
      <?php endif; ?>

      <?php if (!$mesures): ?>
        <p style="color:var(--mu);margin-top:1rem">Aucune mesure enregistrée pour ce carnet.</p>
      <?php else: ?>
        <ol class="tl">
          <?php foreach ($mesures as $m):
            $v = (float)$m['valeur'];
            if ($v < $carnet['objectif_min']) {
                [$liCls, $chipCls, $lbl, $ico] = ['warn', 'warn', 'Basse', '#i-alert'];
            } elseif ($v > $carnet['objectif_max']) {
                [$liCls, $chipCls, $lbl, $ico] = ['retard', 'retard', 'Élevée', '#i-alert'];
            } else {
                [$liCls, $chipCls, $lbl, $ico] = ['fait', 'fait', 'Dans la cible', '#i-check'];
            }
          ?>
            <li class="<?= $liCls ?>">
              <span class="node"><svg class="ic"><use href="<?= $ico ?>"/></svg></span>
              <div class="tl-b">
                <div class="tl-h">
                  <b><?= ramez_glycimie_e($m['valeur']) ?> g/L</b>
                  <small><?= ramez_glycimie_e($m['moment']) ?></small>
                  <span class="chip <?= $chipCls ?>"><i></i><?= $lbl ?></span>
                </div>
                <p><?= ramez_glycimie_fdate($m['date_mesure']) ?><?= $m['commentaire'] ? ' · ' . ramez_glycimie_e($m['commentaire']) : '' ?></p>
              </div>
              <div class="acts">
                <a class="ib" href="<?= FRONT ?>&c=mesure&a=edit&id=<?= (int)$m['id'] ?>" title="Modifier">
                  <svg class="ic"><use href="#i-edit"/></svg>
                </a>
                <form method="post" action="<?= FRONT ?>&c=mesure&a=delete&id=<?= (int)$m['id'] ?>" data-confirm="Supprimer cette mesure de <?= ramez_glycimie_e($m['valeur']) ?> g/L ?">
                  <button class="ib bad" type="submit" title="Supprimer">
                    <svg class="ic"><use href="#i-trash"/></svg>
                  </button>
                </form>
              </div>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </section>
  </div>
</div>

<script>
window.addEventListener('DOMContentLoaded', () => {
  renderRing(document.getElementById('carnet-ring'), <?= $pct ?>, 'score');
  <?php if ($nb > 0): ?>
  renderDonut(document.getElementById('carnet-donut'), [
    ['Dans la cible', <?= $cible ?>, 'sg-ok'],
    ['Basse', <?= $basse ?>, 'sg-warn'],
    ['Élevée', <?= $elevee ?>, 'sg-bad']
  ], <?= $nb ?>);
  renderLineChart(document.getElementById('carnet-line'), <?= json_encode($chartRows, JSON_UNESCAPED_UNICODE) ?>, {
    decimal: true,
    l1Label: 'Seuil max (g/L)',
    l2Label: 'Glycémie (g/L)',
    ariaLabel: 'Évolution glycémique'
  });
  <?php endif; ?>
});
</script>
