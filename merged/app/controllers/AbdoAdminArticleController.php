<?php
/* Back office : gestion des articles (liste + formulaire "nouvel article" / "modifier") */
class AbdoAdminArticleController extends AbdoController {
  private AbdoArticleRepository $articles;
  private AbdoCategoryRepository $categories;

  public function __construct() { $this->articles = new AbdoArticleRepository; $this->categories = new AbdoCategoryRepository; }

  /* Page 1 : « Gestion des articles » */
  public function index(): void {
    if (!$this->requireAdmin()) return;
    $cats  = $this->categories->all();
    $catId = (int)($_GET['cat'] ?? 0);
    if (!in_array($catId, array_map('intval', array_column($cats, 'id')), true)) $catId = 0;
    $q = mb_substr(trim($_GET['q'] ?? ''), 0, 100);

    $this->render('admin/articles/index', [
      'title'  => 'Gestion des articles | MediX admin',
      'css'    => ['admin.css'],
      'active' => 'articles',
      'rows'   => $this->articles->search(['category_id' => $catId, 'q' => $q], false, 'id'),
      'cats'   => $cats,
      'catId'  => $catId,
      'q'      => $q,
    ], 'admin');
  }

  public function review(): void {
    if (!$this->requireAdmin()) return;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $this->reviewDecision();
      return;
    }
    $this->render('admin/articles/review', [
      'title' => 'Validation des articles | MediX admin',
      'css' => ['admin.css'],
      'active' => 'review',
      'rows' => $this->articles->pending(),
    ], 'admin');
  }

  public function reviewDecision(): void {
    if (!$this->requireAdmin()) return;
    $this->checkPost('admin/articles/review');
    $id = (int)($_POST['id'] ?? 0);
    $decision = (string)($_POST['decision'] ?? '');
    $article = $id > 0 ? $this->articles->find($id) : null;
    if (!$article || $article['statut'] !== 'pending') {
      abdo_article_flash_set('Article en attente introuvable.', 'bad');
    } elseif (!in_array($decision, ['approve', 'reject'], true)) {
      abdo_article_flash_set('Décision invalide.', 'bad');
    } else {
      $this->articles->setReviewStatus($id, $decision === 'approve' ? 'pub' : 'draft');
      abdo_article_flash_set($decision === 'approve' ? 'Article publié.' : 'Article renvoyé en brouillon.');
    }
    abdo_article_redirect(abdo_article_url('admin/articles/review'));
  }

  /* Page 2 : « Nouvel article » */
  public function create(): void {
    if (!$this->requireAdmin()) return;
    $this->form(['statut' => 'pub', 'date_publication' => date('Y-m-d')], [], null);
  }

  public function edit(): void {
    if (!$this->requireAdmin()) return;
    $id = (int)($_GET['id'] ?? 0);
    $a  = $id > 0 ? $this->articles->find($id) : null;
    if (!$a) { abdo_article_flash_set('Article introuvable.', 'bad'); abdo_article_redirect(abdo_article_url('admin/articles')); }
    $this->form($a, [], $id);
  }

  public function store(): void {
    if (!$this->requireAdmin()) return;
    $this->checkPost('admin/articles/create');
    $this->save(null);
  }

  public function update(): void {
    if (!$this->requireAdmin()) return;
    $id = (int)($_POST['id'] ?? 0);
    $this->checkPost('admin/articles/edit', ['id' => $id]);
    $this->save($id);
  }

  public function delete(): void {
    if (!$this->requireAdmin()) return;
    $this->checkPost('admin/articles');
    $id = (int)($_POST['id'] ?? 0);
    if ($a = $this->articles->find($id)) {
      AbdoUpload::delete($a['image']);
      $this->articles->delete($id);
      abdo_article_flash_set('Article supprimé');
    }
    abdo_article_redirect(abdo_article_url('admin/articles'));
  }

  /* ----- interne ----- */
  private function save(?int $id): void {
    $cats = $this->categories->all();
    [$data, $errors] = AbdoValidator::article($_POST, array_column($cats, 'id'));

    $current = '';
    if ($id !== null) {
      $existing = $this->articles->find($id);
      if (!$existing) { abdo_article_flash_set('Article introuvable.', 'bad'); abdo_article_redirect(abdo_article_url('admin/articles')); }
      $current = $existing['image'];
    }

    [$upload, $imgErr] = AbdoUpload::validate($_FILES['image'] ?? null);
    if ($imgErr) $errors['image'] = $imgErr;

    $img = $current;
    if (!$errors) {
      if ($upload) {
        $img = AbdoUpload::save($upload);
        if ($img === null) $errors['image'] = "Impossible d'enregistrer l'image (vérifiez les droits du dossier public/uploads).";
        else AbdoUpload::delete($current);
      } elseif (!empty($_POST['remove_image'])) {
        AbdoUpload::delete($current);
        $img = '';
      }
    }

    if (!$errors) {
      $data['image'] = $img;
      $id === null ? $this->articles->create($data) : $this->articles->update($id, $data);
      abdo_article_flash_set('Article enregistré');
      abdo_article_redirect(abdo_article_url('admin/articles'));
    }
    $data['image'] = $current;      // on réaffiche la saisie avec ses erreurs
    $this->form($data, $errors, $id);
  }

  private function form(array $article, array $errors, ?int $editId): void {
    $this->render('admin/articles/form', [
      'title'      => ($editId ? "Modifier l'article" : 'Nouvel article') . ' | MediX admin',
      'css'        => ['admin.css'],
      'active'     => $editId ? 'articles' : 'article-new',
      'article'    => $article,
      'errors'     => $errors,
      'editId'     => $editId,
      'categories' => $this->categories->all(),
    ], 'admin');
  }
}
