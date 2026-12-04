<?php
abstract class Controller {
    protected $space;
    function __construct($space) { $this->space = $space; }
    protected function render($view, $data = []) {
        extract($data);
        $f = ROOT . "/views/{$this->space}/$view.php";
        $content = is_file($f) ? $f : ROOT . "/views/shared/$view.php";
        require ROOT . "/views/{$this->space}/layout.php";
    }
    protected function redirect($u) { header('Location: ' . $u); exit; }
    protected function id() { return (int)($_GET['id'] ?? 0); }
    protected function notFound() { http_response_code(404); exit('Introuvable'); }
    protected function post() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Méthode POST requise'); }
    }
}
