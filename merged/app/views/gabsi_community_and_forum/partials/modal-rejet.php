<div id="modalRejet" class="modal-bg hidden" role="dialog" aria-modal="true">
  <div class="modal-card">
    <div class="card-h" style="margin-bottom:.75rem;">
      <h3 style="color:var(--bad);display:flex;align-items:center;gap:.45rem;">
        <svg class="ic"><use href="#i-alert"/></svg> Rejeter le groupe
      </h3>
      <button type="button" class="ib" onclick="fermerRejet()"><svg class="ic"><use href="#i-x"/></svg></button>
    </div>

    <form id="formRejet" method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-reject')) ?>"
          onsubmit="return validateAndConfirm(this, validerRejet, 'Confirmation', 'Confirmer le rejet de ce groupe avec ce motif ?', 'Rejeter')"
          novalidate>
      <?= gabsi_community_and_forum_csrf_field() ?>
      <input type="hidden" name="id" id="rejet-id" value="">
      <input type="hidden" name="redirect" id="rejet-redirect" value="admin-groupes">

      <p style="color:var(--mu);font-size:13px;margin-bottom:.85rem;">
        Groupe : <strong id="rejet-nom" style="color:var(--fg);"></strong>
      </p>

      <div class="field">
        <label class="f-lbl" for="motif">Cause / Motif du rejet (obligatoire)</label>
        <textarea id="motif" name="motif" rows="3" class="f-ctrl" placeholder="Ex: Description insuffisante, thème doublon ou non conforme à la charte..."></textarea>
        <div class="err-msg" id="err-motif"></div>
      </div>

      <div class="acts" style="justify-content:flex-end;">
        <button type="button" class="btn" onclick="fermerRejet()">Annuler</button>
        <button type="submit" class="btn bad">Confirmer le rejet</button>
      </div>
    </form>
  </div>
</div>

<script>
function ouvrirRejet(id, nom, redirect) {
  document.getElementById('rejet-id').value = id;
  document.getElementById('rejet-nom').textContent = nom || ('#' + id);
  document.getElementById('rejet-redirect').value = redirect || 'admin-groupes';
  document.getElementById('motif').value = '';
  var err = document.getElementById('err-motif');
  if (err) err.textContent = '';
  document.getElementById('modalRejet').classList.remove('hidden');
}

function fermerRejet() {
  document.getElementById('modalRejet').classList.add('hidden');
}
</script>
