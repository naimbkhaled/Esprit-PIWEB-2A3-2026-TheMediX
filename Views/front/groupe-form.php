<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h3 mb-0"><?= $id ? 'Modifier mon groupe' : 'Créer un nouveau groupe' ?></h1>
      <a href="<?= e($id ? url('groupe-detail', ['id' => $id]) : url('groupes')) ?>" class="text-muted text-decoration-none small">
        &larr; Retour
      </a>
    </div>

    <form action="<?= e(url('groupe-save')) ?>" method="post" class="panel p-4 shadow-sm" onsubmit="return validerGroupe()" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)$id ?>">

      <?= champ('nom', 'Nom du groupe', 'input', $old, $errors, 'Ex: Vivre avec le diabète, Cuisine équilibrée...') ?>
      <div class="form-text mt-n2 mb-3 small">Entre 3 et 50 caractères. Un titre clair et engageant.</div>

      <?= champ('description', 'Description du groupe', 'area', $old, $errors, 'Présentez la mission du groupe, les objectifs et les sujets d’échange abordés...') ?>
      <div class="form-text mt-n2 mb-3 small">Entre 10 et 300 caractères. Résumez à qui s’adresse ce groupe.</div>

      <?= champ('regles', 'Règles de bienveillance et de modération', 'area', $old, $errors, 'Ex: Respect mutuel, confidentialité des échanges, aucun conseil médical sans avis médical officiel...') ?>
      <div class="form-text mt-n2 mb-3 small">Entre 10 et 500 caractères. Définissez les règles que chaque membre devra respecter.</div>

      <div class="alert alert-info d-flex align-items-center gap-2 small mb-4">
        <i class="bi bi-shield-check fs-5"></i>
        <span>En tant que créateur et propriétaire du groupe, vous pourrez modérer les adhésions et gérer les discussions.</span>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-hc">
          <i class="bi bi-check-lg"></i> <?= $id ? 'Enregistrer les modifications' : 'Créer le groupe' ?>
        </button>
        <a href="<?= e($id ? url('groupe-detail', ['id' => $id]) : url('groupes')) ?>" class="btn btn-outline-secondary">
          Annuler
        </a>
      </div>
    </form>
  </div>
</div>
