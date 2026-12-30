<?php
abstract class AbdoController {
  protected function render(string $view, array $data = [], string $layout = 'public'): void {
    AbdoView::render($view, $data, $layout);
  }

  /* Vérifie le jeton CSRF (et la taille du POST) ; sinon retour à la page indiquée */
  protected function checkPost(string $backRoute, array $params = []): void {
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
      abdo_article_flash_set('Fichier trop volumineux pour le serveur (limite post_max_size).', 'bad');
      abdo_article_redirect(abdo_article_url($backRoute, $params));
    }
    if (!abdo_article_csrf_ok()) {
      abdo_article_flash_set('Session expirée : rechargez la page et réessayez.', 'bad');
      abdo_article_redirect(abdo_article_url($backRoute, $params));
    }
  }

  protected function requireDoctor(): ?int {
    $id = filter_var($_SESSION['doctor_id'] ?? null, FILTER_VALIDATE_INT);
    if ($id && $id > 0) return $id;
    http_response_code(403);
    $this->render('errors/403', ['title' => 'Accès médecin requis – MediX', 'css' => ['admin.css', 'doctor.css']], 'doctor');
    return null;
  }

  protected function requireAdmin(): bool {
    $id = filter_var($_SESSION['admin_id'] ?? null, FILTER_VALIDATE_INT);
    if ($id && $id > 0) return true;
    http_response_code(403);
    $this->render('errors/403', ['title' => 'Accès administrateur requis – MediX', 'css' => ['admin.css']], 'admin');
    return false;
  }
}
