<?php
/* Forms in dialogs. Each error message is printed under the exact field (fld). Needs $open, $old, $errors, $here, $carnetOptions */
$val = fn($d, $k) => $open === $d ? h($old[$k] ?? '') : '';
$er = fn($d) => $open === $d ? $errors : [];
$auto = fn($d) => $open === $d ? 'data-autoopen' : '';
$gOpts = fn($d) => implode('', array_map(fn($g) => '<option' . ($val($d, 'groupe') === $g ? ' selected' : '') . '>' . $g . '</option>', ThamerCarnetController::GROUPES));
$head = fn($t, $s) => '<header><div><h3>' . $t . '</h3><p>' . $s . '</p></div><button type="button" class="ib" data-close aria-label="Fermer">' . icon('x') . '</button></header>';
$newMode = $open === 'dlg-carnet' && !empty($old['new_patient']);
$hidden = fn($act, $id = 0) => csrf() . '<input type="hidden" name="action" value="' . $act . '"><input type="hidden" name="back" value="' . h(preg_replace('/&?edit_(vac|carnet)=\d+/', '', $here)) . '">' . ($id ? '<input type="hidden" name="id" value="' . (int) $id . '">' : '');
?>
<dialog id="dlg-carnet" class="dlg" <?= $auto('dlg-carnet') ?>>
<form method="post" action="<?= h($here) ?>" data-v novalidate>
    <?= $head('Nouveau carnet', 'Choisissez un patient existant ou créez-en un.') . $hidden('add_carnet') ?>
    <input type="hidden" name="new_patient" id="newflag" value="<?= $newMode ? 1 : '' ?>">
    <div id="findblock" <?= $newMode ? 'hidden' : '' ?>>
        <?= fld('patient_id', 'Patient', '<div class="ac"><span class="ico">' . icon('search') . '</span><input type="text" name="pq" id="pq" placeholder="Tapez un nom… (ex : Sami)" autocomplete="off" value="' . $val('dlg-carnet', 'pq') . '"><input type="hidden" name="patient_id" id="pid" value="' . $val('dlg-carnet', 'patient_id') . '"><div class="ac-list" hidden></div></div>', $er('dlg-carnet')) ?>
        <button type="button" class="link" id="newp"><?= icon('plus') ?> Le patient n'existe pas ? Le créer</button>
    </div>
    <div id="newblock" <?= $newMode ? '' : 'hidden' ?>>
        <div class="g2"><?= fld('nom', 'Nom', '<input name="nom" value="' . $val('dlg-carnet', 'nom') . '">', $er('dlg-carnet')) . fld('prenom', 'Prénom', '<input name="prenom" value="' . $val('dlg-carnet', 'prenom') . '">', $er('dlg-carnet')) ?></div>
        <div class="g2"><?= fld('naissance', 'Date de naissance', '<input type="date" name="naissance" value="' . $val('dlg-carnet', 'naissance') . '">', $er('dlg-carnet')) . fld('telephone', 'Téléphone', '<input name="telephone" placeholder="8 chiffres" value="' . $val('dlg-carnet', 'telephone') . '">', $er('dlg-carnet')) ?></div>
        <button type="button" class="link" id="backp">← Choisir un patient existant</button>
    </div>
    <div class="g2"><?= fld('groupe', 'Groupe sanguin', '<select name="groupe"><option value="">Choisir…</option>' . $gOpts('dlg-carnet') . '</select>', $er('dlg-carnet'))
        . fld('allergies', 'Allergies (facultatif)', '<input name="allergies" placeholder="ex : Pénicilline" value="' . $val('dlg-carnet', 'allergies') . '">', $er('dlg-carnet')) ?></div>
    <footer><button type="button" class="btn" data-close>Annuler</button><button class="btn pri">Créer le carnet</button></footer>
</form>
</dialog>

<dialog id="dlg-edit-carnet" class="dlg" <?= $auto('dlg-edit-carnet') ?>>
<form method="post" action="<?= h($here) ?>" data-v novalidate>
    <?= $head('Modifier le carnet', 'Informations patient, groupe sanguin et allergies.') . $hidden('edit_carnet', $open === 'dlg-edit-carnet' ? ($old['id'] ?? 0) : 0) ?>
    <div class="g2"><?= fld('nom', 'Nom', '<input name="nom" value="' . $val('dlg-edit-carnet', 'nom') . '">', $er('dlg-edit-carnet')) . fld('prenom', 'Prénom', '<input name="prenom" value="' . $val('dlg-edit-carnet', 'prenom') . '">', $er('dlg-edit-carnet')) ?></div>
    <div class="g2"><?= fld('naissance', 'Date de naissance', '<input type="date" name="naissance" value="' . $val('dlg-edit-carnet', 'naissance') . '">', $er('dlg-edit-carnet')) . fld('telephone', 'Téléphone', '<input name="telephone" placeholder="8 chiffres" value="' . $val('dlg-edit-carnet', 'telephone') . '">', $er('dlg-edit-carnet')) ?></div>
    <div class="g2"><?= fld('groupe', 'Groupe sanguin', '<select name="groupe"><option value="">Choisir…</option>' . $gOpts('dlg-edit-carnet') . '</select>', $er('dlg-edit-carnet'))
        . fld('allergies', 'Allergies', '<input name="allergies" value="' . $val('dlg-edit-carnet', 'allergies') . '">', $er('dlg-edit-carnet')) ?></div>
    <footer><button type="button" class="btn" data-close>Annuler</button><button class="btn pri">Enregistrer</button></footer>
</form>
</dialog>

<?php foreach ([['dlg-vac', 'add_vac', 'Nouvelle vaccination', 'Ajoutée au carnet du patient.'], ['dlg-edit-vac', 'edit_vac', 'Modifier la vaccination', 'Le carnet ne change pas.']] as [$d, $act, $t, $s]):
    $sel = $d === 'dlg-vac' ? ($open === $d ? ($old['carnet_id'] ?? '') : (($page ?? '') === 'carnet' ? ($_GET['id'] ?? '') : '')) : ''; ?>
<dialog id="<?= $d ?>" class="dlg" <?= $auto($d) ?>>
<form method="post" action="<?= h($here) ?>" enctype="multipart/form-data" data-v novalidate>
    <?= $head($t, $s) . $hidden($act, $d === 'dlg-edit-vac' && $open === $d ? ($old['id'] ?? 0) : 0) ?>
    <?php if ($d === 'dlg-vac'): ?>
        <?= fld('carnet_id', 'Carnet (patient)', '<select name="carnet_id"><option value="">Choisir un patient…</option>' . implode('', array_map(fn($c) => '<option value="' . $c['id'] . '"' . ($sel == $c['id'] ? ' selected' : '') . '>' . h($c['prenom'] . ' ' . $c['nom']) . '</option>', $carnetOptions)) . '</select>', $er($d)) ?>
    <?php endif; ?>
    <div class="g2"><?= fld('vaccin', 'Vaccin', '<input name="vaccin" placeholder="ex : Tétanos" value="' . $val($d, 'vaccin') . '">', $er($d)) . fld('dose', 'N° de dose', '<input type="number" name="dose" placeholder="1 à 5" value="' . $val($d, 'dose') . '">', $er($d)) ?></div>
    <div class="g2"><?= fld('date_vaccin', 'Date de vaccination', '<input type="date" name="date_vaccin" value="' . $val($d, 'date_vaccin') . '">', $er($d)) . fld('prochaine', 'Prochaine dose (facultatif)', '<input type="date" name="prochaine" value="' . $val($d, 'prochaine') . '">', $er($d)) ?></div>
    <?= fld('preuve', 'Justificatif (PDF, JPG, PNG · 2 Mo max)', '<input type="file" name="preuve">', $er($d)) ?>
    <?php if ($d === 'dlg-edit-vac' && !empty($old['preuve'])): ?><label class="check"><input type="checkbox" name="remove_preuve" value="1"> Supprimer le justificatif actuel</label><?php endif; ?>
    <label class="check"><input type="checkbox" name="fait" <?= $val($d, 'fait') ? 'checked' : '' ?>> Déjà effectuée</label>
    <footer><button type="button" class="btn" data-close>Annuler</button><button class="btn pri"><?= $d === 'dlg-vac' ? 'Ajouter' : 'Enregistrer' ?></button></footer>
</form>
</dialog>
<?php endforeach; ?>
