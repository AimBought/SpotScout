<?php

declare(strict_types=1);

namespace App\Controller;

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
 */
final class SpotController extends AppController
{
    private const SPOT_NOT_FOUND = 'Spot o tym identyfikatorze nie istnieje.';
    private const REASON_REQUIRED = 'Podaj powód (od 1 do 1000 znaków).';
    private const OWN_PHOTOS_ONLY = 'Możesz usuwać tylko własne zdjęcia.';
    private const DESCRIPTION_MAX_LENGTH = 2000;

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
        $errors = [];

        if ($this->isPost()) {
            if (!$this->isCsrfTokenValid($this->submittedCsrfToken())) {
                http_response_code(403);
                $errors['_form'] = 'Nieprawidłowy token bezpieczeństwa. Odśwież formularz.';
            }
            $form = $this->readSpotForm();
            $errors = [...$errors, ...$form['errors']];

            $imagePaths = [];
            if ($errors === []) {
                try {
                    $imagePaths = $this->images->storeSpotImages($_FILES['image'] ?? null);
                } catch (RuntimeException $exception) {
                    $errors['image'] = $exception->getMessage();
                }
            }

            if ($errors === []) {
                $published = $this->spotService->create($user, $form['title'], $form['description'], $form['categories'], (float) $form['latitude'], (float) $form['longitude'], $imagePaths);
                $this->redirect($published ? '/explore' : '/profile?spot=pending');
            }
        }

        $this->render('add-spot', [
            'pageTitle' => 'Add New Spot | SpotScout',
            'categories' => SpotCategory::values(),
            'errors' => $errors,
            'descriptionMaxLength' => self::DESCRIPTION_MAX_LENGTH,
            // Po błędzie walidacji formularz wraca z wpisanymi wartościami (poza plikami, których przeglądarka nie odtwarza).
            'submitted' => $form ?? null,
        ]);
    }

    public function details(int $id): void
    {
        $viewer = $this->currentUser();
        $spot = $this->spots->find($id);
        // Spot oczekujący na moderację widzi tylko autor i moderacja. Dla innych taki spot „nie istnieje”.
        if ($spot === null || !$this->canView($spot, $viewer)) {
            $this->abort(404, self::SPOT_NOT_FOUND);
        }

        $this->render('spot-details', [
            'pageTitle' => $spot->getTitle() . ' | SpotScout',
            'spot' => $spot,
            'images' => $this->spots->findGalleryImages($spot),
            'ownUnpublishedImages' => $viewer === null ? [] : $this->spots->findOwnUnpublishedImages($id, $viewer->getId()),
            'ownImageCount' => $viewer === null ? 0 : $this->spots->countOwnImages($id, $viewer->getId()),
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
        // Identyfikator spotu przychodzi jako query parametr (?id=) przy GET albo pole spot_id przy POST.
        $spotId = filter_var($this->isPost() ? ($_POST['spot_id'] ?? null) : ($_GET['id'] ?? null), FILTER_VALIDATE_INT);
        if ($spotId === false || $spotId < 1) { $this->abort(400, 'Brak lub nieprawidłowy identyfikator spotu (parametr id).'); }
        $spot = $this->spots->find($spotId) ?? $this->abort(404, self::SPOT_NOT_FOUND);

        $userId = $user->getId();
        $isOwner = $spot->isOwnedBy($userId);
        $isPrivileged = $user->isStaff();
        $canEditMetadata = $isOwner || $isPrivileged;
        $images = $this->spots->findGalleryImages($spot);
        $ownUnpublishedImages = $this->spots->findOwnUnpublishedImages($spotId, $userId);
        $canManageOwnPhotos = $ownUnpublishedImages !== [] || array_filter(
            $images,
            static fn (SpotImage $image): bool => $image->getContributorUserId() === $userId,
        ) !== [];
        if (!$canEditMetadata && !$canManageOwnPhotos) { $this->abort(403, 'Możesz edytować tylko własne spoty i zdjęcia.'); }

        $errors = [];
        $moderationReason = '';
        $moderationReasonRequired = $isPrivileged && !$isOwner;
        if ($this->isPost()) {
            if (!$canEditMetadata) { $this->abort(403, 'Możesz edytować tylko własne spoty.'); }
            if (!$this->isCsrfTokenValid($this->submittedCsrfToken())) { http_response_code(403); $errors['_form'] = 'Nieprawidłowy token bezpieczeństwa.'; }
            $moderationReason = trim(is_string($_POST['moderation_reason'] ?? null) ? $_POST['moderation_reason'] : '');
            if ($moderationReasonRequired && ($moderationReason === '' || mb_strlen($moderationReason) > 1000)) {
                $errors['moderation_reason'] = 'Podaj powód zmian (maksymalnie 1000 znaków).';
            }
            $form = $this->readSpotForm();
            $errors = [...$errors, ...$form['errors']];
            if ($errors === []) {
                if (!$this->spotService->updateMetadata($spot, $user, $form['title'], $form['description'], $form['categories'], (float) $form['latitude'], (float) $form['longitude'], $moderationReason)) {
                    $this->abort(409);
                }
                $this->redirect('/spot/details/' . $spotId);
            }
            // Formularz wraca z błędami i z wartościami wpisanymi przez użytkownika.
            $spot = $spot->withMetadata($form['title'], $form['description'], $form['categories'], $form['latitude'] ?? $spot->getLatitude(), $form['longitude'] ?? $spot->getLongitude());
        }

        $this->render('edit-spot', [
            'pageTitle' => 'Edytuj spot | SpotScout',
            'spot' => $spot,
            'categories' => SpotCategory::values(),
            'images' => $images,
            'ownUnpublishedImages' => $ownUnpublishedImages,
            'canEditMetadata' => $canEditMetadata,
            'moderationReasonRequired' => $moderationReasonRequired,
            'moderationReason' => $moderationReason,
            'currentUserIsStaff' => $user->isStaff(),
            'currentUserId' => $userId,
            'errors' => $errors,
            'descriptionMaxLength' => self::DESCRIPTION_MAX_LENGTH,
        ]);
    }

    public function deletePhoto(): void
    {
        $user = $this->requireLogin();
        $this->requireCsrfToken();
        $spotId = filter_var($_POST['spot_id'] ?? null, FILTER_VALIDATE_INT);
        $photoKey = is_string($_POST['photo_key'] ?? null) ? $_POST['photo_key'] : '';
        if ($spotId === false || $spotId < 1 || !preg_match('/^(cover|[1-9][0-9]*)$/', $photoKey)) { $this->abort(400, 'Nieprawidłowy identyfikator spotu lub zdjęcia.'); }
        $spot = $this->spots->find($spotId);
        $photo = $spot === null ? null : $this->findGalleryImage($spot, $photoKey);
        if ($spot === null || $photo === null) { $this->abort(404, 'Nie znaleziono zdjęcia.'); }

        $isSpotOwner = $spot->isOwnedBy($user->getId());
        if (!$user->isStaff() && !$isSpotOwner && $photo->getContributorUserId() !== $user->getId()) { $this->abort(403, self::OWN_PHOTOS_ONLY); }
        $moderationReasonRequired = $user->isStaff() && !$isSpotOwner;
        $reason = trim(is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '');
        if ($moderationReasonRequired && ($reason === '' || mb_strlen($reason) > 1000)) { $this->abort(400, self::REASON_REQUIRED); }
        if (!$this->spotService->deletePhoto($spot, $photoKey, $user, $moderationReasonRequired ? $reason : '')) { $this->abort(409); }

        $detailPath = '/spot/details/' . $spotId;
        if (($_POST['return_to'] ?? null) === $detailPath) {
            $this->redirect($detailPath);
        }
        $this->redirect($user->isStaff() || $isSpotOwner ? '/spot/edit?id=' . $spotId : $detailPath);
    }

    public function report(): void
    {
        $user = $this->requireRole(User::ROLE_USER);
        $this->requireCsrfToken();
        $id = filter_var($_POST['spot_id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) { $this->abort(400, 'Nieprawidłowy identyfikator spotu.'); }
        $spot = $this->spots->find($id);
        if ($spot === null || !$spot->isApproved()) {
            $this->abort(404, self::SPOT_NOT_FOUND);
        }
        $type = is_string($_POST['report_type'] ?? null) ? $_POST['report_type'] : '';
        $description = trim(is_string($_POST['description'] ?? null) ? $_POST['description'] : '');
        if (!in_array($type, ['category', 'location', 'photo', 'delete'], true) || $description === '' || mb_strlen($description) > 2000) {
            $this->abort(400, 'Wybierz typ zgłoszenia i opisz problem (od 1 do 2000 znaków).');
        }
        $proposedLatitude = null;
        $proposedLongitude = null;
        $proposedPhotoKeys = [];
        if ($type === 'location') {
            $latitude = filter_var($_POST['proposed_latitude'] ?? null, FILTER_VALIDATE_FLOAT);
            $longitude = filter_var($_POST['proposed_longitude'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($latitude === false || $longitude === false || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
                $this->abort(400, 'Wskaż prawidłową lokalizację na mapie.');
            }
            $proposedLatitude = $latitude;
            $proposedLongitude = $longitude;
        }
        if ($type === 'photo') {
            $submittedPhotoKeys = $_POST['photo_keys'] ?? [];
            $proposedPhotoKeys = is_array($submittedPhotoKeys) ? array_values(array_unique(array_filter($submittedPhotoKeys, 'is_string'))) : [];
            $availablePhotoKeys = array_map(
                static fn (SpotImage $image): string => $image->getPhotoKey(),
                $this->spots->findGalleryImages($spot),
            );
            if ($proposedPhotoKeys === [] || array_diff($proposedPhotoKeys, $availablePhotoKeys) !== []) {
                $this->abort(400, 'Wybierz co najmniej jedno zdjęcie z galerii spotu.');
            }
        }

        $this->spotService->report($spot, $user, $type, $description, $proposedLatitude, $proposedLongitude, $proposedPhotoKeys);
        $this->redirect('/spot/details/' . $id . '?report=submitted');
    }

    public function contribute(int $id): void
    {
        $user = $this->requireLogin();
        $this->requireCsrfToken();

        $spot = $this->spots->find($id);
        if ($spot === null || !$spot->isApproved()) {
            $this->abort(404, self::SPOT_NOT_FOUND);
        }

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
        $reason = trim(is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '');
        if (!$isOwner && ($reason === '' || mb_strlen($reason) > 1000)) {
            $this->abort(400, self::REASON_REQUIRED);
        }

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
        $spot = $this->spots->find($id);
        if ($spot === null || !$this->canView($spot, $user)) {
            $this->abort(404, self::SPOT_NOT_FOUND);
        }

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

        $spot = $this->spots->find($id);
        if ($spot === null || !$this->canView($spot, $user)) {
            $this->abort(404, self::SPOT_NOT_FOUND);
        }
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

    /** Zatwierdzony spot widzi każdy, oczekujący lub odrzucony tylko autor i moderacja. */
    private function canView(Spot $spot, ?User $viewer): bool
    {
        return $spot->isApproved()
            || ($viewer !== null && ($spot->isOwnedBy($viewer->getId()) || $viewer->isStaff()));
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
     * Odczytuje i waliduje pola wspólne dla dodawania i edycji spotu.
     *
     * @return array{title: string, description: ?string, categories: array<int, string>, latitude: ?float, longitude: ?float, errors: array<string, string>}
     */
    private function readSpotForm(): array
    {
        $title = trim(is_string($_POST['title'] ?? null) ? $_POST['title'] : '');
        // Przeglądarka liczy koniec linii w polu tekstowym jako 1 znak, ale wysyła go jako \r\n.
        // Ujednolicenie do \n sprawia, że limit długości działa tak samo po obu stronach.
        $description = str_replace(["\r\n", "\r"], "\n", trim(is_string($_POST['description'] ?? null) ? $_POST['description'] : ''));
        $submittedCategories = $_POST['categories'] ?? [];
        $categories = is_array($submittedCategories) ? array_values(array_unique(array_filter($submittedCategories, 'is_string'))) : [];
        $latitude = filter_var($_POST['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
        $longitude = filter_var($_POST['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
        $latitude = $latitude === false ? null : $latitude;
        $longitude = $longitude === false ? null : $longitude;

        // Klucze odpowiadają polom formularza, żeby widok mógł pokazać błąd przy właściwym polu.
        $errors = [];
        if ($title === '' || mb_strlen($title) > 150) {
            $errors['title'] = 'Podaj nazwę spotu (od 1 do 150 znaków).';
        }
        if (mb_strlen($description) > self::DESCRIPTION_MAX_LENGTH) {
            $errors['description'] = 'Opis może mieć maksymalnie ' . self::DESCRIPTION_MAX_LENGTH . ' znaków.';
        }
        if ($categories === [] || array_diff($categories, SpotCategory::values()) !== []) {
            $errors['categories'] = 'Wybierz co najmniej jedną prawidłową kategorię.';
        }
        if ($latitude === null || $longitude === null || abs($latitude) > 90 || abs($longitude) > 180) {
            $errors['location'] = 'Wskaż prawidłową lokalizację na mapie.';
        }

        return [
            'title' => $title,
            'description' => $description === '' ? null : $description,
            'categories' => $categories,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'errors' => $errors,
        ];
    }

    /**
     * Adres powrotu z pola `return_to`, ograniczony do dozwolonej listy (ochrona przed open redirect).
     *
     * @param array<int, string> $allowedPaths
     */
    private function returnPath(array $allowedPaths): string
    {
        $requested = $_POST['return_to'] ?? '';

        return is_string($requested) && in_array($requested, $allowedPaths, true) ? $requested : '/explore';
    }
}
