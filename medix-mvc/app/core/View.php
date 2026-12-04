<?php
class View {
  /* Affiche une vue (app/views/$view.php) à l'intérieur d'un gabarit (app/views/layouts/$layout.php) */
  public static function render(string $view, array $data = [], string $layout = 'public'): void {
    extract($data, EXTR_SKIP);
    ob_start();
    require ROOT . "/app/views/$view.php";
    $content = ob_get_clean();
    require ROOT . "/app/views/layouts/$layout.php";
  }
}
