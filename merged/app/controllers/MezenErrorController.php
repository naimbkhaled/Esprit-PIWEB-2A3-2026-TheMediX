<?php





class MezenErrorController extends MezenController
{
    public function forbidden(): void
    {
        http_response_code(403);
        $this->page = '403';
        $this->title = 'Accès refusé (403) - Medix';
        if (mezen_rendez_vous_isLoggedIn()) {
            $this->render('errors/403');
        } else {
            $this->renderAuth('errors/403');
        }
    }

    public function notFound(): void
    {
        http_response_code(404);
        $this->page = '404';
        $this->title = 'Page introuvable (404) - Medix';
        if (mezen_rendez_vous_isLoggedIn()) {
            $this->render('errors/404');
        } else {
            $this->renderAuth('errors/404');
        }
    }
}
