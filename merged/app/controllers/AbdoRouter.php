<?php
class AbdoRouter {
  public function __construct(private array $routes) {}

  public function ramez_glycimie_dispatch(): void {
    $route  = trim($_GET['r'] ?? '', '/');
    $method = $_SERVER['REQUEST_METHOD'] === 'POST' ? 'POST' : 'GET';

    if ($route === '') abdo_article_redirect(abdo_article_url('articles'));

    $target = $this->routes["$method:$route"] ?? null;
    if (!$target) {
      http_response_code(404);
      $admin = str_starts_with($route, 'admin');
      AbdoView::render('errors/404', ['title' => 'Page introuvable – MediX', 'css' => ['article-template.css', 'articles-feed.css'], 'active' => ''], $admin ? 'admin' : 'public');
      return;
    }
    [$class, $action] = $target;
    (new $class())->$action();
  }
}
