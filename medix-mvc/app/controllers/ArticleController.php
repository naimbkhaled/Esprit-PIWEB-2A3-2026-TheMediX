<?php
/* Site public : flux d'articles + page d'un article */
class ArticleController extends Controller {
  private Article $articles;
  private Category $categories;

  public function __construct() { $this->articles = new Article; $this->categories = new Category; }

  public function index(): void {
    $cats   = $this->categories->all();
    $catId  = (int)($_GET['cat'] ?? 0);
    if (!in_array($catId, array_map('intval', array_column($cats, 'id')), true)) $catId = 0;   // liste blanche
    $q      = mb_substr(trim($_GET['q'] ?? ''), 0, 100);
    $tri    = ($_GET['tri'] ?? '') === 'populaires' ? 'populaires' : 'recents';

    $list = $this->articles->search(['category_id' => $catId, 'q' => $q], true, $tri);

    $this->render('public/articles/index', [
      'title'    => 'Articles de santé & prévention – MediX',
      'css'      => ['article-template.css', 'articles-feed.css'],
      'active'   => 'articles',
      'burger'   => true,
      'list'     => $list,
      'cats'     => $cats,
      'catId'    => $catId,
      'q'        => $q,
      'tri'      => $tri,
    ]);
  }

  public function show(): void {
    $id = (int)($_GET['id'] ?? 0);
    $a  = $id > 0 ? $this->articles->find($id) : null;

    if (!$a || $a['statut'] !== 'pub') {
      http_response_code(404);
      $this->render('errors/404', ['title' => 'Article introuvable – MediX', 'css' => ['article-template.css', 'articles-feed.css'], 'active' => 'articles', 'burger' => true]);
      return;
    }

    $this->render('public/articles/show', [
      'title'       => $a['titre'] . ' – MediX',
      'description' => $a['chapeau'],
      'css'         => ['article-template.css', 'articles-feed.css'],
      'active'      => 'articles',
      'burger'      => true,
      'a'           => $a,
      'sections'    => Article::sections($a['contenu']),
      'related'     => $this->articles->related($a),
    ]);
  }
}
