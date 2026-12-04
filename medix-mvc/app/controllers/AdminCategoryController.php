<?php
/* Back office : gestion des catégories (ajout, renommage, suppression) */
class AdminCategoryController extends Controller {
  private Category $categories;

  public function __construct() { $this->categories = new Category; }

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
    [$nom, $err] = Validator::category($_POST['nom'] ?? '', $this->categories);
    if ($err) { $this->index((string)($_POST['nom'] ?? ''), $err); return; }
    $this->categories->create($nom);
    flash_set('Catégorie « ' . $nom . ' » ajoutée');
    redirect(url('admin/categories'));
  }

  public function update(): void {
    if (!$this->requireAdmin()) return;
    $this->checkPost('admin/categories');
    $id = (int)($_POST['id'] ?? 0);
    if (!$this->categories->find($id)) { flash_set('Catégorie introuvable.', 'bad'); redirect(url('admin/categories')); }
    [$nom, $err] = Validator::category($_POST['nom'] ?? '', $this->categories, $id);
    if ($err) { $this->index('', $err, $id, (string)($_POST['nom'] ?? '')); return; }
    $this->categories->rename($id, $nom);
    flash_set('Catégorie renommée');
    redirect(url('admin/categories'));
  }

  public function delete(): void {
    if (!$this->requireAdmin()) return;
    $this->checkPost('admin/categories');
    $id = (int)($_POST['id'] ?? 0);
    if (!$this->categories->find($id)) { flash_set('Catégorie introuvable.', 'bad'); redirect(url('admin/categories')); }
    $n = $this->categories->countArticles($id);
    if ($n > 0) {
      flash_set("Suppression impossible : $n article" . ($n > 1 ? 's utilisent' : ' utilise') . ' cette catégorie.', 'bad');
    } else {
      $this->categories->delete($id);
      flash_set('Catégorie supprimée');
    }
    redirect(url('admin/categories'));
  }
}
