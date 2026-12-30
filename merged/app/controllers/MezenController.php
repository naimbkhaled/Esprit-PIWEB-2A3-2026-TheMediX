<?php





abstract class MezenController
{
    protected string $page = 'dashboard';
    protected string $title = 'Medix';

    protected function render(string $view, array $data = [], ?string $scriptsView = null): void
    {
        $content = $this->capture(ROOT . '/app/views/mezen_rendez_vous/pages/' . $view . '.php', $data);
        $extraScripts = $scriptsView ? $this->capture(ROOT . '/app/views/mezen_rendez_vous/pages/' . $scriptsView . '.php', $data) : '';
        $title = $this->title;
        $currentPage = $this->page;
        require_once ROOT . '/app/views/mezen_rendez_vous/layout.php';
    }

    protected function renderAuth(string $view, array $data = [], ?string $scriptsView = null): void
    {
        $content = $this->capture(ROOT . '/app/views/mezen_rendez_vous/pages/' . $view . '.php', $data);
        $extraScripts = $scriptsView ? $this->capture(ROOT . '/app/views/mezen_rendez_vous/pages/' . $scriptsView . '.php', $data) : '';
        $title = $this->title;
        $currentPage = $this->page;
        require_once ROOT . '/app/views/mezen_rendez_vous/layout_auth.php';
    }

    private function capture(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
