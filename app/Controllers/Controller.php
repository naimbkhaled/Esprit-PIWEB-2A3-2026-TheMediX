<?php

declare(strict_types=1);

namespace App\Controllers;

abstract class Controller
{
    protected string $page = 'dashboard';
    protected string $title = 'Medix';

    protected function render(string $view, array $data = [], ?string $scriptsView = null): void
    {
        $content = $this->capture(__DIR__ . '/../Views/pages/' . $view . '.php', $data);
        $extraScripts = $scriptsView ? $this->capture(__DIR__ . '/../Views/pages/' . $scriptsView . '.php', $data) : '';
        $title = $this->title;
        $currentPage = $this->page;
        require_once __DIR__ . '/../Views/layout.php';
    }

    protected function renderAuth(string $view, array $data = [], ?string $scriptsView = null): void
    {
        $content = $this->capture(__DIR__ . '/../Views/pages/' . $view . '.php', $data);
        $extraScripts = $scriptsView ? $this->capture(__DIR__ . '/../Views/pages/' . $scriptsView . '.php', $data) : '';
        $title = $this->title;
        $currentPage = $this->page;
        require_once __DIR__ . '/../Views/layout_auth.php';
    }

    private function capture(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
