<?php

declare(strict_types=1);

use App\Model\Spot;
use App\View\Format;
?>
<section class="pending-contribution-section" aria-labelledby="pending-contributions-heading">
    <header class="feed-header">
        <div>
            <h2 id="pending-contributions-heading">Oczekujące zdjęcia</h2>
            <p class="text-muted">Sprawdź zdjęcia w kontekście miejsca, do którego zostały dodane.</p>
        </div>
    </header>
    <?php if ($pendingImageContributionGroups === []): ?>
        <p class="content-card text-muted">Brak zdjęć oczekujących na moderację.</p>
    <?php else: ?>
        <div class="pending-spot-list">
            <?php foreach ($pendingImageContributionGroups as $group): ?>
                <?php $spot = $group->getSpot(); ?>
                <article class="content-card pending-spot-card pending-photo-spot-card">
                    <div class="pending-spot-details">
                        <div>
                            <h3><?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-muted">Spot dodany przez <?= htmlspecialchars($spot->getAuthorName() ?? 'Użytkownik', ENT_QUOTES, 'UTF-8') ?></p>
                            <?php if ($spot->getCategories() !== []): ?>
                                <ul class="tag-list">
                                    <?php foreach ($spot->getCategories() as $category): ?>
                                        <li class="badge"><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <?php $coordinates = Format::coordinates($spot->getLatitude(), $spot->getLongitude()); ?>
                            <?php if ($coordinates !== null): ?>
                                <p class="text-muted">Lokalizacja: <?= htmlspecialchars($coordinates, ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                            <a class="btn btn-outline" href="/spot/details/<?= (int) $spot->getId() ?>">Otwórz stronę spotu</a>
                        </div>
                        <?php $miniMapId = 'pending-photo-map-' . $spot->getId(); require __DIR__ . '/spot-mini-map.html.php'; ?>
                    </div>
                    <div class="pending-contribution-images">
                        <?php foreach ($group->getContributions() as $contribution): ?>
                            <div class="pending-contribution-item">
                                <button
                                    class="pending-contribution-image-button"
                                    type="button"
                                    data-image-src="<?= htmlspecialchars($contribution->getImagePath(), ENT_QUOTES, 'UTF-8') ?>"
                                    aria-label="Powiększ zdjęcie"
                                >
                                    <img
                                        class="pending-contribution-image"
                                        src="<?= htmlspecialchars($contribution->getImagePath(), ENT_QUOTES, 'UTF-8') ?>"
                                        alt="Zdjęcie zgłoszone do spotu <?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                </button>
                                <p class="text-muted">Zdjęcie dodane przez <?= htmlspecialchars($contribution->getContributorName() ?? 'Użytkownik', ENT_QUOTES, 'UTF-8') ?></p>
                                <div class="moderation-actions">
                                    <form action="/moderate/image/approve" method="post">
                                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="image_id" value="<?= $contribution->getId() ?>">
                                        <button class="btn btn-primary" type="submit">Zatwierdź zdjęcie</button>
                                    </form>
                                    <form action="/moderate/image/reject" method="post">
                                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="image_id" value="<?= $contribution->getId() ?>">
                                        <button class="btn btn-danger" type="submit">Odrzuć zdjęcie</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <dialog class="pending-contribution-lightbox" id="pending-contribution-lightbox" aria-label="Powiększone zdjęcie">
            <button class="btn btn-outline" type="button" id="pending-contribution-lightbox-close">Zamknij ✕</button>
            <img id="pending-contribution-lightbox-image" src="<?= htmlspecialchars(Spot::DEFAULT_IMAGE, ENT_QUOTES, 'UTF-8') ?>" alt="Powiększone zdjęcie">
        </dialog>
    <?php endif; ?>
</section>
