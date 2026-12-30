<?php
/* Back office : mesures de glycémie */
class AbdoAdminGlycemieController extends AbdoController {
  private AbdoMesureRepository $mesures;

  public function __construct() { $this->mesures = new AbdoMesureRepository; }

  public function index(array $old = [], array $errors = []): void {
    if (!$this->requireAdmin()) return;
    $rows = $this->mesures->all();
    $mg   = array_map('floatval', array_column($rows, 'mg'));
    $this->render('admin/glycemie/index', [
      'title'  => 'Glycémie | MediX admin',
      'css'    => ['admin.css'],
      'active' => 'glycemie',
      'rows'   => $rows,
      'kpi'    => [
        'n'   => count($mg),
        'min' => $mg ? round(min($mg)) : '–',
        'max' => $mg ? round(max($mg)) : '–',
        'avg' => $mg ? round(array_sum($mg) / count($mg)) : '–',
      ],
      'old'    => $old,
      'errors' => $errors,
    ], 'admin');
  }

  public function store(): void {
    if (!$this->requireAdmin()) return;
    $this->checkPost('admin/glycemie');
    [$data, $errors] = AbdoValidator::mesure($_POST);
    if ($errors) { $this->index($data, $errors); return; }
    $this->mesures->create($data);
    abdo_article_flash_set('Mesure enregistrée');
    abdo_article_redirect(abdo_article_url('admin/glycemie'));
  }

  public function delete(): void {
    if (!$this->requireAdmin()) return;
    $this->checkPost('admin/glycemie');
    $this->mesures->delete((int)($_POST['id'] ?? 0));
    abdo_article_flash_set('Mesure supprimée');
    abdo_article_redirect(abdo_article_url('admin/glycemie'));
  }
}
