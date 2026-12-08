<?php

declare(strict_types=1);

use App\Model\Spot;
use App\View\Json;
?>
<?php if ($pendingSpots === []): ?>
    <p class="content-card text-muted">Brak spot&oacute;w oczekuj&#261;cych na moderacj&#281;.</p>
<?php else: ?>
    <div class="pending-spot-list">
        <?php foreach ($pendingSpots as $spot): ?>
            <article class="content-card pending-spot-card">
                <div class="pending-spot-details">
                    <div>
                        <h2><?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="text-muted">Dodano przez <?= htmlspecialchars($spot->getAuthorName() ?? 'Użytkownik', ENT_QUOTES, 'UTF-8') ?></p>
                        <?php if ($spot->getCategories() !== []): ?>
                            <ul class="tag-list">
                                <?php foreach ($spot->getCategories() as $category): ?>
                                    <li class="badge"><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
                <?php $spotImages = $pendingSpotImages[(int) $spot->getId()] ?? []; ?>
                <?php if ($spotImages !== []): ?>
                    <div class="pending-spot-gallery" data-images="<?= htmlspecialchars(Json::encode($spotImages), ENT_QUOTES, 'UTF-8') ?>">
                        <button class="btn btn-outline pending-gallery-previous" type="button" aria-label="Poprzednie zdjęcie">&#8592;</button>
                        <img
                            class="pending-spot-gallery-image"
                            src="<?= htmlspecialchars($spotImages[0]->getPath(), ENT_QUOTES, 'UTF-8') ?>"
                            alt="Zdjęcie spotu: <?= htmlspecialchars($spot->getTitle(), ENT_QUOTES, 'UTF-8') ?>"
                            tabindex="0"
                        >
                        <button class="btn btn-outline pending-gallery-next" type="button" aria-label="Następne zdjęcie">&#8594;</button>
                        <span class="badge pending-gallery-count">1 / <?= count($spotImages) ?></span>
                        <span class="pending-gallery-author">Dodano przez <?= htmlspecialchars($spotImages[0]->getAuthorName() ?? 'Użytkownik', ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>
                <?php $miniMapId = 'pending-spot-map-' . $spot->getId(); require __DIR__ . '/spot-mini-map.html.php'; ?>
                <div class="moderation-actions">
                    <form action="/moderate/approve" method="post">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="spot_id" value="<?= (int) $spot->getId() ?>">
                        <button class="btn btn-primary" type="submit">Zatwierd&#378;</button>
                    </form>
                    <form action="/moderate/reject" method="post" class="moderation-reject-form">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="spot_id" value="<?= (int) $spot->getId() ?>">
                        <label for="reason-<?= (int) $spot->getId() ?>">Pow&oacute;d odrzucenia</label>
                        <textarea id="reason-<?= (int) $spot->getId() ?>" name="reason" maxlength="<?= (int) $reasonMaxLength ?>" required></textarea>
                        <button class="btn btn-danger" type="submit">Odrzu&#263; spot</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <dialog class="pending-image-lightbox" id="pending-image-lightbox" aria-label="Powiększone zdjęcie spotu">
        <button class="btn btn-outline pending-lightbox-close" id="pending-lightbox-close" type="button" aria-label="Zamknij">Zamknij &#10005;</button>
        <button class="btn btn-outline pending-lightbox-previous" id="pending-lightbox-previous" type="button" aria-label="Poprzednie zdjęcie">&#8592;</button>
        <img id="pending-lightbox-image" src="<?= htmlspecialchars(Spot::DEFAULT_IMAGE, ENT_QUOTES, 'UTF-8') ?>" alt="Powiększone zdjęcie spotu">
        <button class="btn btn-outline pending-lightbox-next" id="pending-lightbox-next" type="button" aria-label="Następne zdjęcie">&#8594;</button>
        <span class="pending-lightbox-author" id="pending-lightbox-author"></span>
    </dialog>
<?php endif; ?>
