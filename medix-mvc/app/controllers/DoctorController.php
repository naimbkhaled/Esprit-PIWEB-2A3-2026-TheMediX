<?php
class DoctorController extends Controller {
  private DoctorPortal $portal;
  private Article $articles;
  private Category $categories;
  private Mesure $mesures;

  public function __construct() {
    $this->portal = new DoctorPortal;
    $this->articles = new Article;
    $this->categories = new Category;
    $this->mesures = new Mesure;
  }

  public function articles(): void {
    $doctorId = $this->requireDoctor();
    if (!$doctorId) return;
    $doctor = $this->portal->doctor($doctorId);
    if (!$doctor) { $this->denyDoctor(); return; }
    $this->render('doctor/articles/index', [
      'title' => 'Mes articles – MediX',
      'css' => ['admin.css', 'doctor.css'],
      'doctor' => $doctor,
      'active' => 'articles',
      'rows' => $this->articles->searchOwn($doctorId),
    ], 'doctor');
  }

  public function createArticle(): void {
    $doctorId = $this->requireDoctor();
    if (!$doctorId) return;
    $this->articleForm($doctorId, [
      'date_publication' => date('Y-m-d'),
      'statut' => 'draft',
      'image' => '',
    ], [], null);
  }

  public function storeArticle(): void {
    $doctorId = $this->requireDoctor();
    if (!$doctorId) return;
    $this->checkPost('doctor/articles/create');
    $this->saveArticle($doctorId, null);
  }

  public function editArticle(): void {
    $doctorId = $this->requireDoctor();
    if (!$doctorId) return;
    $id = (int)($_GET['id'] ?? 0);
    $article = $id > 0 ? $this->articles->findOwn($id, $doctorId) : null;
    if (!$article) { flash_set('Article introuvable.', 'bad'); redirect(url('doctor/articles')); }
    if ($article['statut'] === 'pub') $article['statut'] = 'pending';
    $this->articleForm($doctorId, $article, [], $id);
  }

  public function updateArticle(): void {
    $doctorId = $this->requireDoctor();
    if (!$doctorId) return;
    $id = (int)($_POST['id'] ?? 0);
    $this->checkPost('doctor/articles/edit', ['id' => $id]);
    $article = $id > 0 ? $this->articles->findOwn($id, $doctorId) : null;
    if (!$article) { flash_set('Article introuvable.', 'bad'); redirect(url('doctor/articles')); }
    $this->saveArticle($doctorId, $id, $article);
  }

  public function patients(): void {
    $doctorId = $this->requireDoctor();
    if (!$doctorId) return;
    $doctor = $this->portal->doctor($doctorId);
    if (!$doctor) { $this->denyDoctor(); return; }
    $rows = $this->portal->patientsForDoctor($doctorId);
    foreach ($rows as &$patient) $patient['status'] = $this->status($patient['latest_mg'], $patient['min_mg'], $patient['max_mg']);
    unset($patient);
    $this->render('doctor/patients/index', [
      'title' => 'Mes patients – MediX',
      'css' => ['admin.css', 'doctor.css'],
      'doctor' => $doctor,
      'active' => 'patients',
      'rows' => $rows,
    ], 'doctor');
  }

  public function alerts(): void {
    $doctorId = $this->requireDoctor();
    if (!$doctorId) return;
    $doctor = $this->portal->doctor($doctorId);
    if (!$doctor) { $this->denyDoctor(); return; }
    $rows = $this->portal->alerts($doctorId);
    foreach ($rows as &$row) $row['status'] = $this->status($row['mg'], $row['min_mg'], $row['max_mg']);
    unset($row);
    $this->render('doctor/patients/alerts', [
      'title' => 'Alertes glycémie – MediX',
      'css' => ['admin.css', 'doctor.css'],
      'doctor' => $doctor,
      'active' => 'alerts',
      'rows' => $rows,
    ], 'doctor');
  }

  public function patient(): void {
    $doctorId = $this->requireDoctor();
    if (!$doctorId) return;
    $patientId = (int)($_GET['id'] ?? 0);
    $patient = $this->portal->patient($patientId, $doctorId);
    if (!$patient) { http_response_code(404); $this->render('errors/404', ['title' => 'Patient introuvable – MediX', 'css' => ['admin.css', 'doctor.css']], 'doctor'); return; }

    $last = $this->mesures->latestForPatient($patientId);
    $series = $this->patientSeries($patientId, $last);
    $this->render('doctor/patients/show', [
      'title' => $patient['nom_complet'] . ' – MediX',
      'css' => ['admin.css', 'doctor.css'],
      'headExtra' => '<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>',
      'doctor' => $this->portal->doctor($doctorId),
      'active' => 'patients',
      'patient' => $patient,
      'last' => $last,
      'series' => $series,
      'measures' => $this->mesures->recentForPatient($patientId),
      'notes' => $this->portal->notes($patientId, $doctorId),
      'recommendations' => $this->portal->recommendations($patientId, $doctorId),
      'articles' => $this->portal->publishedArticles(),
      'old' => [],
      'errors' => [],
    ], 'doctor');
  }

  public function saveNote(): void {
    $doctorId = $this->requireDoctor();
    if (!$doctorId) return;
    $patientId = (int)($_POST['patient_id'] ?? 0);
    $this->checkPost('doctor/patient', ['id' => $patientId]);
    if (!$this->portal->patient($patientId, $doctorId)) { http_response_code(404); return; }

    $note = clean_multiline($_POST['note'] ?? '');
    $measureId = (int)($_POST['measure_id'] ?? 0);
    $visibility = (string)($_POST['visibility'] ?? 'doctor');
    $from = trim((string)($_POST['period_start'] ?? ''));
    $to = trim((string)($_POST['period_end'] ?? ''));
    $errors = [];
    if ($note === '' || str_len($note) > 2000) $errors[] = 'La note doit contenir entre 1 et 2 000 caractères.';
    if (!in_array($visibility, ['doctor', 'patient'], true)) $errors[] = 'Visibilité invalide.';

    $periodStart = $periodEnd = null;
    if ($measureId > 0) {
      if ($from !== '' || $to !== '') $errors[] = 'Choisissez une mesure ou une période, pas les deux.';
    } else {
      $periodStart = $this->validDate($from);
      $periodEnd = $this->validDate($to);
      if (!$periodStart || !$periodEnd || $periodStart > $periodEnd) $errors[] = 'La période doit contenir deux dates valides, dans l’ordre.';
    }

    if ($errors) { flash_set(implode(' ', $errors), 'bad'); redirect(url('doctor/patient', ['id' => $patientId])); }
    $ok = $this->portal->createNote($patientId, $doctorId, $measureId > 0 ? $measureId : null, $periodStart, $periodEnd, $note, $visibility);
    flash_set($ok ? 'Note enregistrée.' : 'La mesure ne correspond pas à ce patient.', $ok ? 'ok' : 'bad');
    redirect(url('doctor/patient', ['id' => $patientId]));
  }

  public function saveTarget(): void {
    $doctorId = $this->requireDoctor();
    if (!$doctorId) return;
    $patientId = (int)($_POST['patient_id'] ?? 0);
    $this->checkPost('doctor/patient', ['id' => $patientId]);
    $min = filter_var($_POST['min_mg'] ?? null, FILTER_VALIDATE_FLOAT);
    $max = filter_var($_POST['max_mg'] ?? null, FILTER_VALIDATE_FLOAT);
    if (!$this->portal->patient($patientId, $doctorId)) { http_response_code(404); return; }
    if ($min === false || $max === false || $min < 20 || $max > 600 || $min >= $max) {
      flash_set('La plage doit respecter 20 ≤ minimum < maximum ≤ 600 mg/dL.', 'bad');
    } elseif (!$this->portal->setTarget($patientId, $doctorId, (float)$min, (float)$max)) {
      flash_set('Impossible d’enregistrer la plage cible.', 'bad');
    } else {
      flash_set('Plage cible mise à jour.');
    }
    redirect(url('doctor/patient', ['id' => $patientId]));
  }

  public function recommend(): void {
    $doctorId = $this->requireDoctor();
    if (!$doctorId) return;
    $patientId = (int)($_POST['patient_id'] ?? 0);
    $this->checkPost('doctor/patient', ['id' => $patientId]);
    $articleId = (int)($_POST['article_id'] ?? 0);
    $note = clean($_POST['note'] ?? '');
    if (!$this->portal->patient($patientId, $doctorId)) { http_response_code(404); return; }
    if (str_len($note) > 300) {
      flash_set('Le commentaire ne doit pas dépasser 300 caractères.', 'bad');
    } elseif (!$this->portal->recommend($doctorId, $patientId, $articleId, $note)) {
      flash_set('Choisissez un article publié.', 'bad');
    } else {
      flash_set('Article recommandé au patient.');
    }
    redirect(url('doctor/patient', ['id' => $patientId]));
  }

  public function exportCsv(): void {
    $doctorId = $this->requireDoctor();
    if (!$doctorId) return;
    $patientId = (int)($_GET['id'] ?? 0);
    $patient = $this->portal->patient($patientId, $doctorId);
    if (!$patient) { http_response_code(404); return; }
    $rows = $this->mesures->forPatient($patientId);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="medix-patient-' . $patientId . '-mesures.csv"');
    $out = fopen('php://output', 'w');
    if ($out === false) throw new RuntimeException('Unable to open CSV output.');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Patient', 'Valeur', 'Unité', 'Valeur mg/dL', 'Horodatage', 'Source']);
    foreach ($rows as $row) {
      fputcsv($out, [
        $this->csvSafe($patient['nom_complet']),
        $row['valeur'],
        $row['unite'],
        round((float)$row['mg'], 2),
        $row['horodatage'],
        $this->csvSafe($row['source']),
      ]);
    }
    fclose($out);
  }

  private function articleForm(int $doctorId, array $article, array $errors, ?int $editId): void {
    $doctor = $this->portal->doctor($doctorId);
    if (!$doctor) { $this->denyDoctor(); return; }
    $this->render('doctor/articles/form', [
      'title' => ($editId ? 'Modifier mon article' : 'Nouvel article') . ' – MediX',
      'css' => ['admin.css', 'doctor.css'],
      'doctor' => $doctor,
      'active' => 'articles',
      'article' => $article,
      'errors' => $errors,
      'editId' => $editId,
      'categories' => $this->categories->all(),
    ], 'doctor');
  }

  private function saveArticle(int $doctorId, ?int $id, array $existing = []): void {
    $cats = $this->categories->all();
    [$data, $errors] = Validator::doctorArticle($_POST, array_column($cats, 'id'));
    $currentImage = (string)($existing['image'] ?? '');
    [$upload, $imageError] = Upload::validate($_FILES['image'] ?? null);
    if ($imageError) $errors['image'] = $imageError;
    $image = $currentImage;
    if (!$errors && $upload) {
      $image = Upload::save($upload);
      if ($image === null) $errors['image'] = "Impossible d'enregistrer l'image (vérifiez les droits du dossier public/uploads).";
    } elseif (!$errors && !empty($_POST['remove_image'])) {
      Upload::delete($currentImage);
      $image = '';
    }

    if (!$errors) {
      $data['image'] = $image;
      $data['doctor_id'] = $doctorId;
      if ($id === null) $this->articles->create($data);
      else $this->articles->updateOwn($id, $doctorId, $data);
      if ($upload && $image !== $currentImage) Upload::delete($currentImage);
      flash_set($data['statut'] === 'pending' ? 'Article envoyé pour validation.' : 'Brouillon enregistré.');
      redirect(url('doctor/articles'));
    }
    $data['image'] = $currentImage;
    $this->articleForm($doctorId, $data, $errors, $id);
  }

  private function patientSeries(int $patientId, ?array $last): array {
    $empty = ['labels' => [], 'values' => [], 'min' => '–', 'max' => '–', 'avg' => '–'];
    $series = ['jour' => $empty, 'semaine' => $empty, 'mois' => $empty];
    if (!$last) return $series;

    $anchor = new DateTimeImmutable($last['horodatage']);
    $day = $anchor->format('Y-m-d');
    $rows = $this->mesures->forPatient($patientId, "$day 00:00:00", "$day 23:59:59");
    $series['jour'] = $this->summary($rows, array_map(fn($r) => substr($r['horodatage'], 11, 5), $rows), array_map(fn($r) => round((float)$r['mg']), $rows));

    $start = $anchor->modify('-6 days');
    $rows = $this->mesures->forPatient($patientId, $start->format('Y-m-d') . ' 00:00:00', "$day 23:59:59");
    $labels = $values = [];
    for ($i = 0; $i < 7; $i++) {
      $d = $start->modify("+$i days");
      $labels[] = $d->format('d/m');
      $dayRows = array_filter($rows, fn($r) => substr($r['horodatage'], 0, 10) === $d->format('Y-m-d'));
      $values[] = $dayRows ? (int)round(array_sum(array_column($dayRows, 'mg')) / count($dayRows)) : null;
    }
    $series['semaine'] = $this->summary($rows, $labels, $values);

    $start = $anchor->modify('-27 days');
    $rows = $this->mesures->forPatient($patientId, $start->format('Y-m-d') . ' 00:00:00', "$day 23:59:59");
    $labels = $values = [];
    for ($week = 0; $week < 4; $week++) {
      $from = $start->modify('+' . ($week * 7) . ' days');
      $to = $start->modify('+' . ($week * 7 + 6) . ' days');
      $labels[] = 'S' . ($week + 1);
      $weekRows = array_filter($rows, fn($r) => substr($r['horodatage'], 0, 10) >= $from->format('Y-m-d') && substr($r['horodatage'], 0, 10) <= $to->format('Y-m-d'));
      $values[] = $weekRows ? (int)round(array_sum(array_column($weekRows, 'mg')) / count($weekRows)) : null;
    }
    $series['mois'] = $this->summary($rows, $labels, $values);
    return $series;
  }

  private function summary(array $rows, array $labels, array $values): array {
    $mg = array_map('floatval', array_column($rows, 'mg'));
    return [
      'labels' => $labels,
      'values' => $values,
      'min' => $mg ? (int)round(min($mg)) : '–',
      'max' => $mg ? (int)round(max($mg)) : '–',
      'avg' => $mg ? (int)round(array_sum($mg) / count($mg)) : '–',
    ];
  }

  private function status($value, $min, $max): array {
    if ($value === null) return ['empty', 'Aucune mesure'];
    if ((float)$value < (float)$min) return ['lo', 'Bas'];
    if ((float)$value > (float)$max) return ['hi', 'Élevé'];
    return ['ok', 'Normal'];
  }

  private function validDate(string $value): ?string {
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $value : null;
  }

  private function csvSafe(string $value): string {
    return preg_match('/^[\s]*[=+\-@]/u', $value) ? "'" . $value : $value;
  }

  private function denyDoctor(): void {
    http_response_code(403);
    $this->render('errors/403', ['title' => 'Accès médecin requis – MediX', 'css' => ['admin.css', 'doctor.css']], 'doctor');
  }
}
