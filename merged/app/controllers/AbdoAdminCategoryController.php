<?php
/* Back office : gestion des catégories (ajout, renommage, suppression) */
class AbdoAdminCategoryController extends AbdoController {
  private AbdoCategoryRepository $categories;

  public function __construct() { $this->categories = new AbdoCategoryRepository; }

  public function index(string $newName = '', ?string $error = null, int $editId = 0, string $editName = ''): void {
    if (!$this->requireAdmin()) return;
    $this->render('admin/categories/index', [
      'title'    => 'Catégories | MediX admin',
      'css'      => ['admin.css'],
      'active'   => 'categories',
      'rows'     => $this->categories->allWithCount(),
      'newName'  => $newName,
      'error'    => $error,
      'editId'   => $editId,
      'editName' => $editName,
    ], 'admin');
  }

  public function store(): void {
    if (!$this->requireAdmin()) return;
    $this->checkPost('admin/categories');
    [$nom, $err] = AbdoValidator::category($_POST['nom'] ?? '', $this->categories);
    if ($err) { $this->index((string)($_POST['nom'] ?? ''), $err); return; }
    $this->categories->create($nom);
    abdo_article_flash_set('Catégorie « ' . $nom . ' » ajoutée');
    abdo_article_redirect(abdo_article_url('admin/categories'));
  }

  public function update(): void {
    if (!$this->requireAdmin()) return;
    $this->checkPost('admin/categories');
    $id = (int)($_POST['id'] ?? 0);
    if (!$this->categories->find($id)) { abdo_article_flash_set('Catégorie introuvable.', 'bad'); abdo_article_redirect(abdo_article_url('admin/categories')); }
    [$nom, $err] = AbdoValidator::category($_POST['nom'] ?? '', $this->categories, $id);
    if ($err) { $this->index('', $err, $id, (string)($_POST['nom'] ?? '')); return; }
    $this->categories->rename($id, $nom);
    abdo_article_flash_set('Catégorie renommée');
    abdo_article_redirect(abdo_article_url('admin/categories'));
  }

  public function delete(): void {
    if (!$this->requireAdmin()) return;
    $this->checkPost('admin/categories');
    $id = (int)($_POST['id'] ?? 0);
    if (!$this->categories->find($id)) { abdo_article_flash_set('Catégorie introuvable.', 'bad'); abdo_article_redirect(abdo_article_url('admin/categories')); }
    $n = $this->categories->countArticles($id);
    if ($n > 0) {
      abdo_article_flash_set("Suppression impossible : $n article" . ($n > 1 ? 's utilisent' : ' utilise') . ' cette catégorie.', 'bad');
    } else {
      $this->categories->delete($id);
      abdo_article_flash_set('Catégorie supprimée');
    }
    abdo_article_redirect(abdo_article_url('admin/categories'));
  }
}
