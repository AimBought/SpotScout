<?php

declare(strict_types=1);

namespace App\Controller;

use App\I18n\Translator;
use App\Repository\SpotRepositoryInterface;
use App\Service\UserSession;

/** Strona startowa dla gości z wyróżnionym spotem. Zalogowany użytkownik trafia od razu do Explore. */
final class HomeController extends AppController
{
    public function __construct(
        private readonly SpotRepositoryInterface $spots,
        UserSession $session,
        Translator $translator,
        array $sharedViewData,
    ) {
        parent::__construct($session, $translator, $sharedViewData);
    }

    public function index(): void
    {
        if ($this->currentUser() !== null) {
            $this->redirect('/explore');
        }

        $this->render('home', [
            'pageTitle' => $this->text('home.page_title'),
            'featuredSpot' => $this->spots->findFeaturedSpot(),
        ]);
    }
}
