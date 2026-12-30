<?php

declare(strict_types=1);

namespace App\Controller;

final class DefaultController extends AppController
{
        public function index(): void
        {
            $this->render('home', [
                'pageTitle' => $this->translate('home.page_title'),
                'activePage' => 'home',
            ]);
        }

        public function about(): void
        {
            $this->render('about', [
                'pageTitle' => $this->translate('about.page_title'),
                'activePage' => 'about',
            ]);
        }

        public function privacy(): void
        {
            $this->render('privacy', [
                'pageTitle' => $this->translate('privacy.page_title'),
                'activePage' => 'privacy',
            ]);
        }


    public function notFound(): void

    {
        $this->render('not-found', [
            'pageTitle' => $this->translate('status.not_found_title'),
        ]);
    }
}