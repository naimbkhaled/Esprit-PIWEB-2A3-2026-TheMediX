<?php
$hidden = $hidden ?? [];
$extraHidden = $extraHidden ?? [];
$errors = $errors ?? [];
$inline = $inline ?? false;
?>
<?php if (!$inline && !empty($heading)): ?>
  <section class="card">
    <div class="card-h">
      <h2><?= e($heading) ?> — <?= e($title ?? '') ?></h2>
      <?php if (!empty($cancel)): ?><a class="lnk" href="<?= e($cancel) ?>">← Retour</a><?php endif; ?>
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
  <div class="flash err" style="margin-bottom:1rem">
    <svg class="ic"><use href="#i-alert"/></svg>
    <span>Veuillez vérifier les champs signalés ci-dessous.</span>
  </div>
<?php endif; ?>

<form method="post" action="<?= e($url) ?>" class="form" novalidate data-validate="1">
  <?php foreach ($extraHidden as $hk => $hv): ?>
    <input type="hidden" name="<?= e($hk) ?>" value="<?= e($hv) ?>">
  <?php endforeach; ?>

  <div class="form-grid">
  <?php foreach ($fields as $k => $f):
    $val = $item[$k] ?? ($f['default'] ?? '');
    if ($val === 'now') $val = date('Y-m-d H:i');
    if ($val === 'today') $val = date('Y-m-d');
    if ($f['type'] === 'datetime' && strlen((string)$val) >= 16) {
        $val = str_replace('T', ' ', substr((string)$val, 0, 16));
    }
    if (in_array($k, $hidden, true)) {
        echo '<input type="hidden" name="' . e($k) . '" value="' . e($val) . '">';
        continue;
    }

    $req = !empty($f['required']);
    $ferr = $errors[$k] ?? '';
    $isFull = in_array($f['type'], ['textarea'], true) || $k === 'commentaire' || $k === 'patient_nom';
    $vattrs = 'data-vtype="' . e($f['type']) . '" data-label="' . e($f['label']) . '"';
    if ($req) $vattrs .= ' data-required="1"';
    if (isset($f['min'])) $vattrs .= ' data-min="' . e($f['min']) . '"';
    if (isset($f['max'])) $vattrs .= ' data-max="' . e($f['max']) . '"';
    if (isset($f['minlen'])) $vattrs .= ' data-minlen="' . e($f['minlen']) . '"';
    if (isset($f['maxlen'])) $vattrs .= ' data-maxlen="' . e($f['maxlen']) . '"';
    if ($k === 'patient_nom') $vattrs .= ' data-pattern="name"';
    if (!empty($f['options'])) $vattrs .= ' data-options="' . e(implode('||', $f['options'])) . '"';
    $ph = !empty($f['placeholder']) ? ' placeholder="' . e($f['placeholder']) . '"' : '';
  ?>
    <div class="field <?= $isFull ? 'full' : '' ?> <?= $ferr ? 'has-err' : '' ?>">
      <label class="field-lbl" for="f-<?= e($k) ?>">
        <?= e($f['label']) ?><?php if ($req): ?><span class="req">*</span><?php endif; ?>
      </label>

      <?php if ($f['type'] === 'textarea'): ?>
        <textarea id="f-<?= e($k) ?>" name="<?= e($k) ?>" rows="3" class="inp" <?= $vattrs ?><?= $ph ?>><?= e($val) ?></textarea>
      <?php elseif ($f['type'] === 'select' || $f['type'] === 'fk'):
        if ($f['type'] === 'fk') { $cls = $f['fk']; $opts = $cls::options(); }
        else { $opts = array_combine($f['options'], $f['options']); }
      ?>
        <select id="f-<?= e($k) ?>" name="<?= e($k) ?>" class="inp" <?= $vattrs ?>>
          <option value="">— Choisir —</option>
          <?php foreach ($opts as $ov => $ol): ?>
            <option value="<?= e($ov) ?>" <?= (string)$val === (string)$ov ? 'selected' : '' ?>><?= e($ol) ?></option>
          <?php endforeach; ?>
        </select>
      <?php else: ?>
        <input id="f-<?= e($k) ?>" type="text" name="<?= e($k) ?>" value="<?= e($val) ?>" class="inp" <?= $vattrs ?><?= $ph ?>>
      <?php endif; ?>

      <div class="field-err" data-err-for="<?= e($k) ?>"><?= e($ferr) ?></div>
    </div>
  <?php endforeach; ?>
  </div>

  <div class="form-actions">
    <button type="submit" class="btn pri">
      <svg class="ic"><use href="#i-check"/></svg><?= e($submit ?? 'Enregistrer') ?>
    </button>
    <?php if (!empty($cancel)): ?>
      <a class="btn" href="<?= e($cancel) ?>">Annuler</a>
    <?php endif; ?>
  </div>
</form>

<?php if (!$inline && !empty($heading)): ?>
  </section>
<?php endif; ?>
