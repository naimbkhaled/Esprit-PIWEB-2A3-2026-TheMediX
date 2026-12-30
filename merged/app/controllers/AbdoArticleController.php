<?php
/* Site public : flux d'articles + page d'un article */
class AbdoArticleController extends AbdoController {
  private AbdoArticleRepository $articles;
  private AbdoCategoryRepository $categories;

  public function __construct() { $this->articles = new AbdoArticleRepository; $this->categories = new AbdoCategoryRepository; }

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
      'sections'    => self::sections($a['contenu']),
      'related'     => $this->articles->related($a),
    ]);
  }

  private static function sections(string $contenu): array {
    $out = [];
    foreach (preg_split('/\R/u', $contenu) as $line) {
      $line = trim($line);
      if ($line === '') continue;
      if (str_starts_with($line, '- ') && $out) { $out[array_key_last($out)]['liste'][] = trim(substr($line, 2)); continue; }
      if (str_starts_with($line, '> ') && $out) { $out[array_key_last($out)]['astuce'] = trim(substr($line, 2)); continue; }
      $p = explode('|', $line, 2);
      if (count($p) === 2) $out[] = ['titre' => trim($p[0]), 'texte' => trim($p[1]), 'liste' => [], 'astuce' => ''];
    }
    return $out;
  }
}
