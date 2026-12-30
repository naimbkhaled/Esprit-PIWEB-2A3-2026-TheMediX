<h1>Médecins et patients</h1>
<p class="sub">Créez les profils puis rattachez chaque patient à son médecin.</p>

<?php if ($error): ?><div class="flash bad"><?= abdo_article_h($error) ?></div><?php endif; ?>

<div class="two">
  <section class="card">
    <h2>Créer un profil médecin</h2>
    <p class="hint">Le compte de connexion sera associé lors de l'intégration de l'authentification.</p>
    <form method="post" action="<?= abdo_article_url('admin/doctors/create') ?>" class="grid" novalidate data-abdo-validate="doctor">
      <?= abdo_article_csrf_field() ?>
      <div class="full"><label for="doctor-name">Nom complet</label>
        <input id="doctor-name" name="nom_complet" value="<?= abdo_article_h($doctorName) ?>">
        <div class="hint">Saisissez le nom sans le préfixe « Dr. ».</div></div>
      <div class="full"><label for="doctor-email">Adresse e-mail</label>
        <input id="doctor-email" name="email" type="text" value="<?= abdo_article_h($doctorEmail) ?>"></div>
      <div class="full"><button class="btn" type="submit">Créer le profil</button></div>
    </form>
  </section>

  <section class="card">
    <h2>Créer un patient</h2>
    <form method="post" action="<?= abdo_article_url('admin/patients/create') ?>" class="grid" novalidate data-abdo-validate="patient">
      <?= abdo_article_csrf_field() ?>
      <div class="full"><label for="patient-name">Nom complet</label>
        <input id="patient-name" name="nom_complet" value="<?= abdo_article_h($patientName) ?>"></div>
      <div class="full"><label for="birth-date">Date de naissance (facultative)</label>
        <input id="birth-date" name="date_naissance" type="date" value="<?= abdo_article_h($birthDate) ?>"></div>
      <div class="full"><label for="doctor-id">Médecin responsable</label>
        <select id="doctor-id" name="doctor_id">
          <option value="">— Choisir —</option>
<?php foreach ($doctors as $doctor): ?>
          <option value="<?= (int)$doctor['id'] ?>">Dr. <?= abdo_article_h($doctor['nom_complet']) ?> (<?= abdo_article_h($doctor['email']) ?>)</option>
<?php endforeach; ?>
        </select></div>
      <div class="full"><button class="btn" type="submit"<?= !$doctors ? ' disabled' : '' ?>>Créer le patient</button></div>
    </form>
  </section>
</div>

<section class="card">
  <h2>Profils médecins</h2>
<?php if (!$doctors): ?><div class="empty-state">Aucun profil médecin.</div>
<?php else: ?>
  <div class="tw"><table><thead><tr><th>Nom</th><th>E-mail</th></tr></thead><tbody>
<?php foreach ($doctors as $doctor): ?>
    <tr><td>Dr. <?= abdo_article_h($doctor['nom_complet']) ?></td><td><?= abdo_article_h($doctor['email']) ?></td></tr>
<?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
</section>

<section class="card">
  <h2>Patients enregistrés</h2>
<?php if (!$patients): ?><div class="empty-state">Aucun patient n'a encore été créé.</div>
<?php else: ?>
  <div class="tw"><table><thead><tr><th>Patient</th><th>Date de naissance</th><th>Médecin responsable</th></tr></thead><tbody>
<?php foreach ($patients as $patient): ?>
    <tr>
      <td><?= abdo_article_h($patient['nom_complet']) ?></td>
      <td><?= $patient['date_naissance'] ? abdo_article_h(date('d/m/Y', strtotime($patient['date_naissance']))) : '—' ?></td>
      <td>
        <form method="post" action="<?= abdo_article_url('admin/patients/reassign') ?>" class="cat-add">
          <?= abdo_article_csrf_field() ?><input type="hidden" name="patient_id" value="<?= (int)$patient['id'] ?>">
          <select name="doctor_id" aria-label="Médecin responsable">
<?php foreach ($doctors as $doctor): ?>
            <option value="<?= (int)$doctor['id'] ?>"<?= abdo_article_sel($patient['doctor_id'] ?? '', $doctor['id']) ?>>Dr. <?= abdo_article_h($doctor['nom_complet']) ?></option>
<?php endforeach; ?>
          </select>
          <button class="btn sm ghost" type="submit">Réassigner</button>
        </form>
      </td>
    </tr>
<?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
</section>
