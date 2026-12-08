<?php

declare(strict_types=1);

use App\View\Icon;
use App\View\Lang;

require __DIR__ . '/partials/document-start.html.php';
?>
<main id="main-content" class="page">
    <section class="content-card profile-header-card" aria-labelledby="profile-name">
        <?php if ($errors !== []): ?>
            <div class="profile-alert" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($avatarUpdated): ?><p class="profile-alert" role="status"><?= Lang::text('profile.avatar_updated') ?></p><?php endif; ?>
        <?php if ($bioUpdated): ?><p class="profile-alert" role="status"><?= Lang::text('profile.bio_updated') ?></p><?php endif; ?>
        <?php if ($spotPending): ?><p class="profile-alert" role="status"><?= Lang::text('profile.spot_pending') ?></p><?php endif; ?>
        <div class="profile-top">
            <div class="profile-identity">
                <button class="profile-avatar-trigger" id="open-avatar-editor" type="button" aria-label="<?= Lang::text('profile.change_avatar') ?>">
                    <img
                        class="profile-avatar"
                        src="<?= htmlspecialchars($user->getAvatarUrl(), ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= Lang::text('profile.avatar_alt', ['name' => $user->getName()]) ?>"
                        width="128"
                        height="128"
                    >
                </button>
                <div>
                    <h1 class="profile-name" id="profile-name"><?= htmlspecialchars($user->getName(), ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="text-muted profile-email"><?= htmlspecialchars($user->getEmail(), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
            <div class="profile-panel-links">
                <?php if ($user->isAdmin()): ?><a class="btn btn-outline" href="/admin"><?= Lang::text('profile.admin_panel') ?></a><?php endif; ?>
                <?php if ($user->isModerator()): ?><a class="btn btn-outline" href="/moderator"><?= Lang::text('profile.moderator_panel') ?></a><?php endif; ?>
                <form action="/logout" method="post" class="profile-logout-mobile">
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button
                        type="submit"
                        class="btn btn-outline profile-logout-button"
                        aria-label="<?= Lang::text('header.log_out') ?>"
                    ><?= Icon::svg('door', 18) ?><span><?= Lang::text('header.log_out') ?></span></button>
                </form>
            </div>
        </div>
        <p class="text-muted"><?= Lang::text('profile.avatar_hint') ?></p>
        <div class="profile-stats" role="group" aria-label="<?= Lang::text('profile.stats_label') ?>">
            <span class="profile-stat"><?= Icon::svg('map-pin') ?><strong><?= count($spots) ?></strong> <?= Lang::plural('profile.spots_added_word', count($spots)) ?></span>
            <span class="profile-stat"><?= Icon::svg('thumbs-up') ?><strong><?= (int) $totalUpvotes ?></strong> <?= Lang::plural('js.spot.upvote_word', (int) $totalUpvotes) ?></span>
        </div>
        <div class="profile-bio-row">
            <?php if ($user->hasBio()): ?>
                <p><?= htmlspecialchars($user->getBio(), ENT_QUOTES, 'UTF-8') ?></p>
            <?php else: ?>
                <p class="text-muted"><?= Lang::text('profile.no_bio') ?></p>
            <?php endif; ?>
            <button class="btn btn-outline" id="open-bio-editor" type="button"><?= Lang::text('profile.edit_bio') ?></button>
        </div>
    </section>
    <section class="profile-section" aria-labelledby="my-spots-heading">
        <header class="feed-header">
            <div>
                <h2 class="profile-section-heading" id="my-spots-heading"><?= Lang::text('profile.my_spots_heading', ['count' => count($spots)]) ?></h2>
                <p class="text-muted"><?= Lang::text('profile.my_spots_intro') ?></p>
            </div>
            <a class="btn btn-outline" href="/spot/add"><?= Lang::text('profile.add_spot') ?></a>
        </header>
        <?php if ($spots === []): ?><p class="content-card text-muted"><?= Lang::text('profile.no_spots') ?></p><?php endif; ?>
        <div class="spots-grid profile-spots">
            <?php foreach ($spots as $spot): ?>
                <?php $cardVariant = 'owner'; $cardHeading = 'h3'; $cardHidden = false; require __DIR__ . '/partials/spot-card.html.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="profile-saved-spots profile-section" aria-labelledby="saved-spots-heading">
        <header class="feed-header">
            <div>
                <h2 class="profile-section-heading" id="saved-spots-heading">
                    <?= Lang::text('profile.saved_heading') ?> (<span data-saved-count><?= count($bookmarkedSpots) ?></span>)
                </h2>
                <p class="text-muted"><?= Lang::text('profile.saved_intro') ?></p>
            </div>
        </header>
        <?php if ($bookmarkedSpots === []): ?><p class="content-card text-muted"><?= Lang::text('profile.no_saved') ?></p><?php endif; ?>
        <div class="spots-grid profile-spots">
            <?php foreach ($bookmarkedSpots as $spot): ?>
                <?php $cardVariant = 'saved'; $cardHeading = 'h3'; $cardHidden = false; $isBookmarked = true; $returnTo = '/profile'; require __DIR__ . '/partials/spot-card.html.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<dialog class="avatar-dialog" id="avatar-dialog" aria-labelledby="avatar-dialog-title">
    <form action="/profile/avatar" method="post" enctype="multipart/form-data" id="avatar-form">
        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <h2 id="avatar-dialog-title"><?= Lang::text('profile.avatar_dialog_title') ?></h2>
        <p class="text-muted" id="avatar-crop-help"><?= Lang::text('profile.avatar_crop_help') ?></p>
        <input
            type="file"
            id="avatar-file"
            name="avatar"
            accept="image/jpeg,image/png"
            required
            hidden
            aria-label="<?= Lang::text('profile.avatar_file_label') ?>"
        >
        <button type="button" id="choose-avatar-file" class="btn btn-outline"><?= Lang::text('profile.choose_photo') ?></button>
        <canvas
            class="avatar-crop-canvas"
            id="avatar-crop-canvas"
            width="320"
            height="320"
            role="img"
            aria-label="<?= Lang::text('profile.avatar_preview') ?>"
            aria-describedby="avatar-crop-help"
        ></canvas>
        <label class="avatar-zoom" for="avatar-zoom">
            <?= Lang::text('profile.zoom') ?> <input type="range" id="avatar-zoom" min="1" max="3" step="0.01" value="1" disabled>
        </label>
        <div class="avatar-dialog-actions">
            <button type="button" class="btn btn-outline" id="cancel-avatar-edit"><?= Lang::text('common.cancel') ?></button>
            <button type="submit" class="btn btn-primary" id="save-avatar" disabled><?= Lang::text('profile.save_avatar') ?></button>
        </div>
    </form>
</dialog>
<dialog class="avatar-dialog profile-bio-dialog" id="bio-dialog" aria-labelledby="bio-dialog-title">
    <form class="profile-bio-form" action="/profile/bio" method="post">
        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <h2 id="bio-dialog-title"><?= Lang::text('profile.edit_bio') ?></h2>
        <label for="profile-bio"><?= Lang::text('profile.bio_label') ?> <span class="text-muted"><?= Lang::text('profile.bio_max', ['max' => 500]) ?></span></label>
        <textarea
            id="profile-bio"
            name="bio"
            maxlength="500"
            data-char-counter="profile-bio-counter"
            aria-describedby="profile-bio-counter"
            placeholder="<?= Lang::text('profile.bio_placeholder') ?>"
        ><?= htmlspecialchars($user->getBio() ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        <small class="form-hint char-counter" id="profile-bio-counter"><?= Lang::text('spot.form.description_counter', ['max' => 500]) ?></small>
        <div class="avatar-dialog-actions">
            <button class="btn btn-outline" type="button" id="cancel-bio-edit"><?= Lang::text('common.cancel') ?></button>
            <button class="btn btn-primary" type="submit"><?= Lang::text('profile.save_bio') ?></button>
        </div>
    </form>
</dialog>
<?php
$activeNav = 'profile';
$pageData = ['profile-page-config' => ['hasErrors' => $errors !== []]];
$pageScripts = ['/js/bookmarks.js', '/js/profile.js'];
require __DIR__ . '/partials/document-end.html.php';
