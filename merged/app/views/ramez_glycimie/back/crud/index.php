<section class="card">
  <div class="card-h">
    <h2><?= ramez_glycimie_e($title) ?></h2>
    <a class="btn pri" href="<?= ADMIN ?>&c=<?= ramez_glycimie_e($route) ?>&a=create">
      <svg class="ic"><use href="#i-plus"/></svg>Ajouter
    </a>
  </div>

  <div class="scroll">
    <table class="tbl">
      <thead>
        <tr>
          <th>#</th>
          <?php foreach ($cols as $l): ?>
            <th><?= ramez_glycimie_e($l) ?></th>
          <?php endforeach; ?>
          <th style="text-align:right">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $r): ?>
          <tr>
            <td><?= (int)$r['id'] ?></td>
            <?php foreach ($cols as $k => $l): ?>
              <td>
                <?php
                $cell = $r[$k] ?? '—';
                if ($k === 'date_mesure' && $cell !== '—') $cell = ramez_glycimie_fdate($cell);
                if ($k === 'type_diabete'):
                  $tc = $cell === 'Type 1' ? 'prog' : ($cell === 'Type 2' ? 'fait' : 'warn');
                ?>
                  <span class="chip <?= $tc ?>"><i></i><?= ramez_glycimie_e($cell) ?></span>
                <?php elseif ($k === 'valeur' && isset($r['objectif_min'], $r['objectif_max'])):
                  $v = (float)$cell;
                  $vc = $v < $r['objectif_min'] ? 'warn' : ($v > $r['objectif_max'] ? 'retard' : 'fait');
                ?>
                  <span class="chip <?= $vc ?>"><i></i><?= ramez_glycimie_e($cell) ?> g/L</span>
                <?php else: ?>
                  <?= ramez_glycimie_e(mb_strimwidth((string)$cell, 0, 60, '…')) ?>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
            <td class="act">
              <div class="acts">
                <a class="ib" href="<?= ADMIN ?>&c=<?= ramez_glycimie_e($route) ?>&a=edit&id=<?= (int)$r['id'] ?>" title="Modifier">
                  <svg class="ic"><use href="#i-edit"/></svg>
                </a>
                <form method="post" action="<?= ADMIN ?>&c=<?= ramez_glycimie_e($route) ?>&a=delete&id=<?= (int)$r['id'] ?>" data-confirm="<?= ramez_glycimie_e($deletePrompt) ?>">
                  <button type="submit" class="ib bad" title="Supprimer">
                    <svg class="ic"><use href="#i-trash"/></svg>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$items): ?>
          <tr><td colspan="99" style="color:var(--mu);text-align:center;padding:2rem">Aucune donnée.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
