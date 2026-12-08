<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Report;
use App\Model\Spot;
use App\Model\SpotCategory;
use App\Model\SpotImage;
use App\Model\User;
use App\Repository\SpotRepositoryInterface;
use App\Service\ImageStorageInterface;
use App\Service\SpotService;
use App\Service\UserSession;
use DomainException;
use RuntimeException;

/**
 * Obsługa żądań dotyczących spotów: odczyt i walidacja danych, uprawnienia i wybór odpowiedzi.
 * Reguły biznesowe (publikacja, moderacja, powiadomienia, pliki) realizuje SpotService.
 *
 * Kształt pól formularza spotu jest opisany raz jako typ SpotForm (składnia PHPStan i Psalm),
 * zamiast powtarzać go w adnotacjach każdej metody, która te pola czyta albo sprawdza.
 *
 * @phpstan-type SpotForm array{
 *     title: string,
 *     description: ?string,
 *     categories: array<int, string>,
 *     latitude: ?float,
 *     longitude: ?float,
 * }
 */
final class SpotController extends AppController
{
    private const REASON_REQUIRED = 'Podaj powód (od 1 do ' . self::REASON_MAX_LENGTH . ' znaków).';
    private const OWN_PHOTOS_ONLY = 'Możesz usuwać tylko własne zdjęcia.';
    private const LOCATION_ERROR = 'Wskaż prawidłową lokalizację na mapie.';
    private const TITLE_MAX_LENGTH = 150;
    private const DESCRIPTION_MAX_LENGTH = 2000;
    private const REPORT_DESCRIPTION_MAX_LENGTH = 2000;

    public function __construct(
        private readonly SpotRepositoryInterface $spots,
        private readonly SpotService $spotService,
        private readonly ImageStorageInterface $images,
        UserSession $session,
        array $sharedViewData,
    ) {
        parent::__construct($session, $sharedViewData);
    }

    public function explore(): void
    {
        $user = $this->requireLogin();

        $this->render('explore', [
            'pageTitle' => 'SpotScout – Explore Locations',
            'spots' => $this->spots->findAll(),
            'bookmarkedSpotIds' => $this->spots->findBookmarkedIdsByUserId($user->getId()),
            'upvotedSpotIds' => $this->spots->findUpvotedIdsByUserId($user->getId()),
        ]);
    }

    /**
     * Przyjazny adres kategorii, np. /explore/category/nature. Przekierowuje do Explore
     * z zaznaczonym filtrem kategorii (query parametr `categories[]`).
     */
    public function exploreCategory(string $category): void
    {
        $spotCategory = SpotCategory::fromSlug($category);
        if ($spotCategory === null) {
            $this->abort(404, 'Kategoria „' . $category . '” nie istnieje.');
        }

        $this->redirect('/explore?categories%5B%5D=' . rawurlencode($spotCategory->value));
    }

    public function add(): void
    {
        $user = $this->requireLogin();
        $form = null;
        $errors = [];
        if ($this->isPost()) {
            [$form, $errors] = $this->readSubmittedSpotForm();
            if ($errors === []) {
                $errors = $this->createSpot($user, $form);
            }
        }

        $this->render('add-spot', [
            'pageTitle' => 'Add New Spot | SpotScout',
            'categories' => SpotCategory::values(),
            'errors' => $errors,
            'titleMaxLength' => self::TITLE_MAX_LENGTH,
            'descriptionMaxLength' => self::DESCRIPTION_MAX_LENGTH,
            // Po błędzie walidacji formularz wraca z wpisanymi wartościami (bez plików: przeglądarka ich nie odtwarza).
            'submitted' => $form,
        ]);
    }

    public function details(int $id): void
    {
        $viewer = $this->currentUser();
        // Spot oczekujący na moderację widzi tylko autor i moderacja. Dla innych taki spot „nie istnieje”.
        $spot = $this->findViewableSpot($id, $viewer);
        $ownImageCount = $viewer === null ? 0 : $this->spots->countOwnImages($id, $viewer->getId());
        $ownUnpublishedImages = $viewer === null ? [] : $this->spots->findOwnUnpublishedImages($id, $viewer->getId());

        $this->render('spot-details', [
            'pageTitle' => $spot->getTitle() . ' | SpotScout',
            'spot' => $spot,
            'images' => $this->spots->findGalleryImages($spot),
            'ownUnpublishedImages' => $ownUnpublishedImages,
            'ownImageCount' => $ownImageCount,
            'ownImageLimit' => SpotImage::MAX_OWN_IMAGES_PER_SPOT,
            'remainingOwnImageSlots' => max(0, SpotImage::MAX_OWN_IMAGES_PER_SPOT - $ownImageCount),
            'reportTypes' => Report::TYPES,
            'reportDescriptionMaxLength' => self::REPORT_DESCRIPTION_MAX_LENGTH,
            'currentUserId' => $viewer?->getId(),
            'currentUserIsStaff' => $viewer?->isStaff() ?? false,
            'currentUserIsAdmin' => $viewer?->isAdmin() ?? false,
            'reportSubmitted' => ($_GET['report'] ?? null) === 'submitted',
            'isBookmarked' => $viewer !== null && $this->spots->isBookmarkedByUser($viewer->getId(), $id),
            'hasUpvoted' => $viewer !== null && $this->spots->hasUpvoted($viewer->getId(), $id),
            'contributionSuccess' => $this->pullFlashMessage('contribution_success'),
            'contributionError' => $this->pullFlashMessage('contribution_error'),
            'moderationFlash' => $this->pullFlashMessage('spot_moderation_flash'),
        ]);
    }

    public function edit(): void
    {
        $user = $this->requireLogin();
        $page = $this->editPageData($this->findSpotToEdit(), $user);
        if (!$page['canEditMetadata'] && !$page['canManageOwnPhotos']) {
            $this->abort(403, 'Możesz edytować tylko własne spoty i zdjęcia.');
        }

        if ($this->isPost()) {
            if (!$page['canEditMetadata']) {
                $this->abort(403, 'Możesz edytować tylko własne spoty.');
            }
            $page['moderationReason'] = $this->postString('moderation_reason');
            [$page['spot'], $page['errors']] = $this->saveSpotEdit(
                $page['spot'],
                $user,
                $page['moderationReason'],
                $page['moderationReasonRequired'],
            );
        }

        $this->render('edit-spot', $page);
    }

    public function deletePhoto(): void
    {
        $user = $this->requireLogin();
        $this->requireCsrfToken();
        [$spot, $photo] = $this->findPhotoToDelete();

        $isSpotOwner = $spot->isOwnedBy($user->getId());
        if (!$user->isStaff() && !$isSpotOwner && $photo->getContributorUserId() !== $user->getId()) {
            $this->abort(403, self::OWN_PHOTOS_ONLY);
        }
        $moderationReasonRequired = $user->isStaff() && !$isSpotOwner;
        $reason = $moderationReasonRequired ? $this->requireReason('reason', self::REASON_REQUIRED) : '';
        if (!$this->spotService->deletePhoto($spot, $photo->getPhotoKey(), $user, $reason)) {
            $this->abort(409);
        }

        $detailPath = '/spot/details/' . $spot->getId();
        if ($this->postString('return_to') === $detailPath) {
            $this->redirect($detailPath);
        }
        $this->redirect($user->isStaff() || $isSpotOwner ? '/spot/edit?id=' . $spot->getId() : $detailPath);
    }

    public function report(): void
    {
        $user = $this->requireRole(User::ROLE_USER);
        $this->requireCsrfToken();
        $id = $this->requirePostId('spot_id', 'Nieprawidłowy identyfikator spotu.');
        $spot = $this->findApprovedSpot($id);
        $type = $this->postString('report_type');
        $description = $this->postString('description');
        $isValidDescription = $description !== '' && mb_strlen($description) <= self::REPORT_DESCRIPTION_MAX_LENGTH;
        if (!Report::isValidType($type) || !$isValidDescription) {
            $this->abort(
                400,
                'Wybierz typ zgłoszenia i opisz problem (od 1 do ' . self::REPORT_DESCRIPTION_MAX_LENGTH . ' znaków).',
            );
        }

        [$latitude, $longitude] = $type === 'location' ? $this->requireProposedLocation() : [null, null];
        $photoKeys = $type === 'photo' ? $this->requireProposedPhotoKeys($spot) : [];
        $this->spotService->report($spot, $user, $type, $description, $latitude, $longitude, $photoKeys);
        $this->redirect('/spot/details/' . $id . '?report=submitted');
    }

    public function contribute(int $id): void
    {
        $user = $this->requireLogin();
        $this->requireCsrfToken();
        $spot = $this->findApprovedSpot($id);

        try {
            $imagePaths = $this->images->storeSpotImages($_FILES['images'] ?? null);
        } catch (RuntimeException $exception) {
            $this->session->flash('contribution_error', $exception->getMessage());
            $this->redirect('/spot/details/' . $id);
        }
        // Osobny blok: PDOException też dziedziczy po RuntimeException, a błąd bazy nie może trafić do komunikatu.
        try {
            $published = $this->spotService->contributeImages($spot, $user, $imagePaths);
        } catch (DomainException $exception) {
            $this->session->flash('contribution_error', $exception->getMessage());
            $this->redirect('/spot/details/' . $id);
        }

        $this->session->flash('contribution_success', $published
            ? 'Zdjęcia zostały dodane do galerii.'
            : 'Zdjęcia zostały wysłane do weryfikacji moderatora.');
        $this->redirect('/spot/details/' . $id);
    }

    public function deleteImage(int $id): void
    {
        $user = $this->requireLogin();
        $this->requireCsrfToken();

        // Usunięcie i sprawdzenie autora to jedno zapytanie (DELETE … WHERE contributor_user_id = …).
        // Gdy nic nie usunięto, rozróżniamy brak zdjęcia (404) od cudzego zdjęcia (403).
        $spotId = $this->spotService->deleteOwnImage($user, $id);
        if ($spotId === null) {
            $this->spots->imageExists($id)
                ? $this->abort(403, self::OWN_PHOTOS_ONLY)
                : $this->abort(404, 'Zdjęcie o tym identyfikatorze nie istnieje.');
        }

        $this->session->flash('contribution_success', 'Twoje zdjęcie zostało usunięte.');
        $this->redirect('/spot/details/' . $spotId);
    }

    public function deleteCoverImage(int $id): void
    {
        $user = $this->requireLogin();
        $this->requireCsrfToken();

        if (!$this->spotService->deleteOwnCoverImage($user, $id)) {
            $spot = $this->spots->find($id) ?? $this->abort(404, self::SPOT_NOT_FOUND);
            if (!$spot->isOwnedBy($user->getId())) {
                $this->abort(403, self::OWN_PHOTOS_ONLY);
            }
            $this->abort(404, 'Ten spot nie ma zdjęcia głównego.');
        }

        $this->session->flash('contribution_success', 'Twoje zdjęcie zostało usunięte.');
        $this->redirect('/spot/details/' . $id);
    }

    public function delete(int $id): void
    {
        $user = $this->requireLogin();
        $this->requireCsrfToken();

        $spot = $this->spots->find($id) ?? $this->abort(404, self::SPOT_NOT_FOUND);
        $isOwner = $spot->isOwnedBy($user->getId());
        if (!$isOwner && !$user->isStaff()) {
            $this->abort(403, 'Możesz usuwać tylko własne spoty.');
        }

        // Cudzy spot usuwa się (albo zgłasza do usunięcia) tylko z podaniem powodu dla autora.
        $reason = $isOwner ? '' : $this->requireReason('reason', self::REASON_REQUIRED);

        if (!$isOwner && !$user->isAdmin()) {
            $this->spotService->requestDeletion($spot, $user, $reason);
            $this->session->flash('spot_moderation_flash', 'Spot oznaczono do usunięcia. Oczekuje na decyzję Admina.');
            $this->redirect('/spot/details/' . $id);
        }

        if (!$this->spotService->delete($spot, $user, $reason)) {
            $this->abort(404, self::SPOT_NOT_FOUND);
        }
        $this->redirect('/explore');
    }

    public function toggleBookmark(int $id): void
    {
        $user = $this->requireLogin();
        $this->requireCsrfToken();
        // Spotu, którego użytkownik nie może zobaczyć (np. cudzego oczekującego), nie da się też zapisać.
        $this->findViewableSpot($id, $user);

        $bookmarked = $this->spots->toggleBookmark($user->getId(), $id);
        if (self::wantsJson()) {
            $this->json(['bookmarked' => $bookmarked]);
            return;
        }
        $this->redirect($this->returnPath(['/explore', '/profile', '/spot/details/' . $id]));
    }

    public function upvote(int $id): void
    {
        $user = $this->requireLogin();
        $this->requireCsrfToken();

        $spot = $this->findViewableSpot($id, $user);
        if (!$spot->isApproved()) {
            if (!self::wantsJson()) {
                $this->redirect('/spot/details/' . $id);
            }
            $this->abort(409, 'Spot oczekuje na weryfikację i nie można go jeszcze oceniać.');
        }

        $upvoted = $this->spots->toggleUpvote($user->getId(), $id);
        if (self::wantsJson()) {
            $this->json(['upvoted' => $upvoted, 'count' => $this->spots->countUpvotes($id)]);
            return;
        }
        $this->redirect($this->returnPath(['/explore', '/spot/details/' . $id]));
    }

    /** Spot, który użytkownik może zobaczyć (canView), albo 404. */
    private function findViewableSpot(int $id, ?User $viewer): Spot
    {
        $spot = $this->spots->find($id);
        if ($spot === null || !$this->canView($spot, $viewer)) {
            $this->abort(404, self::SPOT_NOT_FOUND);
        }

        return $spot;
    }

    /** Zatwierdzony spot (zgłoszenia i nowe zdjęcia przyjmuje tylko opublikowany spot) albo 404. */
    private function findApprovedSpot(int $id): Spot
    {
        $spot = $this->spots->find($id);
        if ($spot === null || !$spot->isApproved()) {
            $this->abort(404, self::SPOT_NOT_FOUND);
        }

        return $spot;
    }

    /** Zatwierdzony spot widzi każdy, oczekujący lub odrzucony tylko autor i moderacja. */
    private function canView(Spot $spot, ?User $viewer): bool
    {
        return $spot->isApproved()
            || ($viewer !== null && ($spot->isOwnedBy($viewer->getId()) || $viewer->isStaff()));
    }

    /** Czy podano obie współrzędne w zakresie: szerokość od -90 do 90, długość od -180 do 180. */
    private static function areValidCoordinates(?float $latitude, ?float $longitude): bool
    {
        return $latitude !== null && $longitude !== null && abs($latitude) <= 90 && abs($longitude) <= 180;
    }

    /** Opublikowane zdjęcie spotu o podanym kluczu ('cover' albo identyfikator) albo null. */
    private function findGalleryImage(Spot $spot, string $photoKey): ?SpotImage
    {
        foreach ($this->spots->findGalleryImages($spot) as $image) {
            if ($image->getPhotoKey() === $photoKey) {
                return $image;
            }
        }

        return null;
    }

    /**
     * Pola formularza spotu z żądania i ich błędy, łącznie z błędem tokenu CSRF (odpowiedź 403).
     *
     * @return array{0: SpotForm, 1: array<string, string>}
     */
    private function readSubmittedSpotForm(): array
    {
        $form = $this->readSpotForm();
        $errors = $this->spotFormErrors($form);
        if (!$this->hasValidCsrfToken()) {
            http_response_code(403);
            $errors = ['_form' => self::CSRF_ERROR] + $errors;
        }

        return [$form, $errors];
    }

    /**
     * Zapisuje zdjęcia i nowy spot, a potem przekierowuje: spot administratora od razu do Explore,
     * pozostałe do profilu z informacją o moderacji.
     *
     * @param SpotForm $form
     * @return array<string, string> Błąd pola zdjęć, gdy plików nie udało się zapisać (inaczej metoda przekierowuje)
     */
    private function createSpot(User $user, array $form): array
    {
        try {
            $imagePaths = $this->images->storeSpotImages($_FILES['image'] ?? null);
        } catch (RuntimeException $exception) {
            return ['image' => $exception->getMessage()];
        }

        $published = $this->spotService->create(
            $user,
            $form['title'],
            $form['description'],
            $form['categories'],
            (float) $form['latitude'],
            (float) $form['longitude'],
            $imagePaths,
        );
        $this->redirect($published ? '/explore' : '/profile?spot=pending');
    }

    /** Spot do edycji: identyfikator z query parametru ?id= przy GET albo z pola spot_id przy POST. */
    private function findSpotToEdit(): Spot
    {
        $spotId = self::positiveInt($this->isPost() ? ($_POST['spot_id'] ?? null) : ($_GET['id'] ?? null))
            ?? $this->abort(400, 'Brak lub nieprawidłowy identyfikator spotu (parametr id).');

        return $this->spots->find($spotId) ?? $this->abort(404, self::SPOT_NOT_FOUND);
    }

    /**
     * Dane strony edycji i uprawnienia użytkownika: dane spotu edytuje autor i moderacja, a autor zdjęcia
     * w galerii może zarządzać tylko swoimi zdjęciami. Moderacja edytująca cudzy spot podaje powód.
     *
     * @return array<string, mixed>
     */
    private function editPageData(Spot $spot, User $user): array
    {
        $userId = $user->getId();
        $images = $this->spots->findGalleryImages($spot);
        $ownUnpublishedImages = $this->spots->findOwnUnpublishedImages($spot->getId(), $userId);
        $ownsGalleryPhoto = array_filter(
            $images,
            static fn (SpotImage $image): bool => $image->getContributorUserId() === $userId,
        ) !== [];

        return [
            'pageTitle' => 'Edytuj spot | SpotScout',
            'spot' => $spot,
            'categories' => SpotCategory::values(),
            'images' => $images,
            'ownUnpublishedImages' => $ownUnpublishedImages,
            'canEditMetadata' => $spot->isOwnedBy($userId) || $user->isStaff(),
            'canManageOwnPhotos' => $ownUnpublishedImages !== [] || $ownsGalleryPhoto,
            'moderationReasonRequired' => $user->isStaff() && !$spot->isOwnedBy($userId),
            'moderationReason' => '',
            'currentUserIsStaff' => $user->isStaff(),
            'currentUserId' => $userId,
            'errors' => [],
            'titleMaxLength' => self::TITLE_MAX_LENGTH,
            'descriptionMaxLength' => self::DESCRIPTION_MAX_LENGTH,
        ];
    }

    /**
     * Zapisuje zmiany z formularza edycji i przekierowuje na stronę spotu. Przy błędach zwraca spot
     * z wpisanymi wartościami (formularz wyświetla się ponownie) i błędy.
     *
     * @return array{0: Spot, 1: array<string, string>}
     */
    private function saveSpotEdit(
        Spot $spot,
        User $editor,
        string $moderationReason,
        bool $moderationReasonRequired,
    ): array {
        [$form, $errors] = $this->readSubmittedSpotForm();
        if ($moderationReasonRequired && !self::isValidReason($moderationReason)) {
            $errors['moderation_reason'] = 'Podaj powód zmian (maksymalnie ' . self::REASON_MAX_LENGTH . ' znaków).';
        }
        if ($errors !== []) {
            $latitude = $form['latitude'] ?? $spot->getLatitude();
            $longitude = $form['longitude'] ?? $spot->getLongitude();

            return [
                $spot->withMetadata($form['title'], $form['description'], $form['categories'], $latitude, $longitude),
                $errors,
            ];
        }

        $saved = $this->spotService->updateMetadata(
            $spot,
            $editor,
            $form['title'],
            $form['description'],
            $form['categories'],
            (float) $form['latitude'],
            (float) $form['longitude'],
            $moderationReason,
        );
        if (!$saved) {
            $this->abort(409);
        }
        $this->redirect('/spot/details/' . $spot->getId());
    }

    /**
     * Opublikowane zdjęcie wskazane w formularzu usuwania (spot_id i klucz photo_key) razem ze spotem.
     *
     * @return array{0: Spot, 1: SpotImage}
     */
    private function findPhotoToDelete(): array
    {
        $spotId = self::positiveInt($_POST['spot_id'] ?? null);
        $photoKey = $this->postString('photo_key');
        if ($spotId === null || !SpotImage::isValidPhotoKey($photoKey)) {
            $this->abort(400, 'Nieprawidłowy identyfikator spotu lub zdjęcia.');
        }
        $spot = $this->spots->find($spotId);
        $photo = $spot === null ? null : $this->findGalleryImage($spot, $photoKey);

        return $spot !== null && $photo !== null ? [$spot, $photo] : $this->abort(404, 'Nie znaleziono zdjęcia.');
    }

    /**
     * Proponowana lokalizacja ze zgłoszenia typu „Lokalizacja”; nieprawidłowa kończy żądanie kodem 400.
     *
     * @return array{0: float, 1: float}
     */
    private function requireProposedLocation(): array
    {
        $latitude = $this->postFloat('proposed_latitude');
        $longitude = $this->postFloat('proposed_longitude');
        if (!self::areValidCoordinates($latitude, $longitude)) {
            $this->abort(400, self::LOCATION_ERROR);
        }

        return [$latitude, $longitude];
    }

    /**
     * Zdjęcia wskazane w zgłoszeniu typu „Zdjęcie”: co najmniej jedno i tylko z galerii tego spotu.
     *
     * @return array<int, string>
     */
    private function requireProposedPhotoKeys(Spot $spot): array
    {
        $photoKeys = $this->postStringList('photo_keys');
        $availablePhotoKeys = array_map(
            static fn (SpotImage $image): string => $image->getPhotoKey(),
            $this->spots->findGalleryImages($spot),
        );
        if ($photoKeys === [] || array_diff($photoKeys, $availablePhotoKeys) !== []) {
            $this->abort(400, 'Wybierz co najmniej jedno zdjęcie z galerii spotu.');
        }

        return $photoKeys;
    }

    /**
     * Odczytuje pola wspólne dla dodawania i edycji spotu.
     *
     * @return SpotForm
     */
    private function readSpotForm(): array
    {
        // Przeglądarka liczy koniec linii w polu tekstowym jako 1 znak, ale wysyła go jako \r\n.
        // Ujednolicenie do \n sprawia, że limit długości działa tak samo po obu stronach.
        $description = str_replace(["\r\n", "\r"], "\n", $this->postString('description'));

        return [
            'title' => $this->postString('title'),
            'description' => $description === '' ? null : $description,
            'categories' => $this->postStringList('categories'),
            'latitude' => $this->postFloat('latitude'),
            'longitude' => $this->postFloat('longitude'),
        ];
    }

    /**
     * Błędy pól formularza spotu. Klucze odpowiadają polom formularza, żeby widok pokazał błąd przy właściwym polu.
     *
     * @param SpotForm $form
     * @return array<string, string>
     */
    private function spotFormErrors(array $form): array
    {
        $errors = [];
        if ($form['title'] === '' || mb_strlen($form['title']) > self::TITLE_MAX_LENGTH) {
            $errors['title'] = 'Podaj nazwę spotu (od 1 do ' . self::TITLE_MAX_LENGTH . ' znaków).';
        }
        if (mb_strlen($form['description'] ?? '') > self::DESCRIPTION_MAX_LENGTH) {
            $errors['description'] = 'Opis może mieć maksymalnie ' . self::DESCRIPTION_MAX_LENGTH . ' znaków.';
        }
        if (!SpotCategory::isValidSelection($form['categories'])) {
            $errors['categories'] = SpotCategory::SELECTION_ERROR;
        }
        if (!self::areValidCoordinates($form['latitude'], $form['longitude'])) {
            $errors['location'] = self::LOCATION_ERROR;
        }

        return $errors;
    }

    /**
     * Adres powrotu z pola `return_to`, ograniczony do dozwolonej listy (ochrona przed open redirect).
     *
     * @param array<int, string> $allowedPaths
     */
    private function returnPath(array $allowedPaths): string
    {
        $requested = $this->postString('return_to');

        return in_array($requested, $allowedPaths, true) ? $requested : '/explore';
    }
}
