<?php

declare(strict_types=1);

use App\I18n\Locale;
use App\View\Icon;
use App\View\Lang;
?>
<a class="skip-link" href="#main-content"><?= Lang::text('header.skip_link') ?></a>
<header class="site-header">
    <div class="page header-inner">
        <a href="<?= $currentUser !== null ? '/explore' : '/' ?>" class="brand-logo">
            SpotScout <span class="brand-dot" aria-hidden="true"></span>
        </a>

        <?php if ($currentUser !== null): ?>
        <form action="/explore" method="get" role="search" class="search-form" id="spot-search-form">
            <label for="search-spots" class="sr-only"><?= Lang::text('header.search_label') ?></label>
            <input
                type="search"
                id="search-spots"
                name="q"
                class="search-input"
                value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>"
                maxlength="100"
                placeholder="<?= Lang::text('header.search_placeholder') ?>"
            >
            <details class="search-filter">
                <summary
                    class="search-filter-button"
                    aria-label="<?= Lang::text('header.filter_button') ?>"
                    title="<?= Lang::text('header.filter_button') ?>"
                >
                    <?= Icon::svg('filter', 20) ?>
                    <span class="filter-active-count" id="filterActiveCount" aria-live="polite" hidden>0</span>
                    <span class="sr-only"><?= Lang::text('header.filter_button') ?></span>
                </summary>
                <div class="search-filter-menu" id="filterPanel">
                    <strong class="filter-panel-heading"><?= Lang::text('header.filter_heading') ?></strong>
                    <div class="filter-category-grid">
                        <?php foreach ($spotCategories as $searchCategory): ?>
                            <label class="pill-control filter-category-chip">
                                <input
                                    type="checkbox"
                                    name="categories[]"
                                    value="<?= htmlspecialchars($searchCategory, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= in_array($searchCategory, $selectedSearchCategories, true) ? 'checked' : '' ?>
                                >
                                <span><?= Lang::category($searchCategory) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <label class="filter-number-control" for="minUpvotesInput">
                        <span><?= Lang::text('header.min_upvotes') ?></span>
                        <input type="number" id="minUpvotesInput" min="0" placeholder="<?= Lang::text('header.min_upvotes') ?>">
                    </label>
                    <label class="filter-sort-control" for="spotSortSelect">
                        <span><?= Lang::text('header.sort_label') ?></span>
                        <select id="spotSortSelect">
                            <option value="default"><?= Lang::text('header.sort_default') ?></option>
                            <option value="upvotes-desc"><?= Lang::text('header.sort_most_upvotes') ?></option>
                            <option value="upvotes-asc"><?= Lang::text('header.sort_fewest_upvotes') ?></option>
                        </select>
                    </label>
                    <label class="filter-radius-control" for="radiusSelect">
                        <span><?= Lang::text('header.radius_label') ?></span>
                        <select id="radiusSelect">
                            <?php foreach ([1, 2, 3, 5, 10, 15, 25, 50, 75, 100, 150, 200, 500] as $radiusKm): ?>
                                <option
                                    value="<?= (int) $radiusKm ?>"<?= $radiusKm === 10 ? ' selected' : '' ?>
                                ><?= Lang::text('header.radius_option', ['km' => $radiusKm]) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button type="button" id="pickLocationBtn" class="btn btn-outline filter-panel-action"><?= Lang::text('js.filter.pick_point') ?></button>
                    <button type="button" id="clearLocationBtn" class="btn btn-outline filter-location-clear" hidden><?= Lang::text('header.clear_point') ?></button>
                    <small id="locationPickStatus" class="filter-location-status" aria-live="polite"><?= Lang::text('js.filter.no_point') ?></small>
                </div>
            </details>
            <button
                type="button"
                id="clearFiltersBtn"
                class="search-filter-button search-clear-button"
                aria-label="<?= Lang::text('header.clear_filters') ?>"
                title="<?= Lang::text('header.clear_filters') ?>"
            >
                <?= Icon::svg('trash', 20) ?>
            </button>
            <button type="submit" class="btn btn-primary"><?= Lang::text('header.search_button') ?></button>
        </form>
        <?php endif; ?>

        <?php if ($currentUser !== null): ?>
        <?php // Dzwonek stoi poza menu komputerowym, więc powiadomienia działają także na telefonie. ?>
        <details class="notification-menu" data-unread-url="/notifications/unread">
            <?php // Nazwa z ukrytego tekstu (nie aria-label), żeby obejmowała widoczną liczbę na dzwonku (WCAG 2.5.3). ?>
            <summary class="notification-trigger" title="<?= Lang::text('header.notifications') ?>">
                <?= Icon::svg('bell', 21) ?>
                <span class="sr-only"><?= Lang::text('header.notifications') ?></span>
                <span
                    class="notification-count"
                    data-notification-count
                    <?= $unreadNotificationCount === 0 ? 'hidden' : '' ?>
                ><?= $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount ?></span>
                <span
                    class="sr-only"
                    data-notification-count-label
                    <?= $unreadNotificationCount === 0 ? 'hidden' : '' ?>
                > <?= Lang::text('header.unread') ?></span>
            </summary>
            <div class="notification-popover">
                <h2><?= Lang::text('header.notifications') ?></h2>
                <p class="notification-loading" data-notification-loading role="status" hidden><?= Lang::text('header.notifications_loading') ?></p>
                <p class="notification-error" data-notification-error role="alert" hidden></p>
                <div data-notification-items aria-live="polite">
                    <?php if ($unreadNotifications === []): ?>
                        <p class="notification-empty"><?= Lang::text('js.notifications.empty') ?></p>
                    <?php endif; ?>
                    <?php foreach ($unreadNotifications as $notification): ?>
                        <div class="notification-item">
                            <span class="notification-message"><?= Lang::message($notification->getMessage()) ?></span>
                            <time
                                datetime="<?= htmlspecialchars($notification->getCreatedAt()->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>"
                            ><?= Lang::dateTime($notification->getCreatedAt()) ?></time>
                        </div>
                    <?php endforeach; ?>
                </div>
                <form action="/notifications/read" method="post" data-notification-read-form <?= $unreadNotifications === [] ? 'hidden' : '' ?>>
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($currentRequestUri, ENT_QUOTES, 'UTF-8') ?>">
                    <div data-notification-read-ids>
                        <?php foreach ($unreadNotifications as $notification): ?>
                            <input type="hidden" name="notification_ids[]" value="<?= $notification->getId() ?>">
                        <?php endforeach; ?>
                    </div>
                    <button class="btn btn-outline notification-mark-read" type="submit"><?= Lang::text('header.mark_read') ?></button>
                </form>
                <a class="notification-all-link" href="/notifications"><?= Lang::text('header.all_notifications') ?></a>
            </div>
        </details>
        <?php endif; ?>

        <nav class="desktop-nav" aria-label="<?= Lang::text('header.main_navigation') ?>">
            <ul class="nav-list">
                <?php if ($currentUser !== null): ?>
                    <li><a href="/spot/add" class="btn btn-primary"><?= Lang::text('header.new_spot') ?></a></li>
                    <li>
                        <a href="/profile" class="profile-pill profile-link">
                            <img class="header-avatar" src="<?= htmlspecialchars($currentUser->getAvatarUrl(), ENT_QUOTES, 'UTF-8') ?>" alt="" width="32" height="32">
                            <span><?= htmlspecialchars($currentUser->getName(), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if ($currentUser->isStaff()): ?>
                                <span class="role-badge"><?= Lang::text($currentUser->isAdmin() ? 'role.badge_admin' : 'role.badge_moderator') ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <form action="/logout" method="post" class="logout-form">
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button
                                type="submit"
                                class="logout-link"
                                aria-label="<?= Lang::text('header.log_out') ?>"
                                title="<?= Lang::text('header.log_out') ?>"
                            >
                                <?= Icon::svg('door', 20) ?>
                            </button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><a href="/" class="nav-link"><?= Lang::text('header.welcome') ?></a></li>
                    <li><a href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>" class="profile-pill"><?= Lang::text('nav.log_in') ?></a></li>
                    <li><a href="/register" class="profile-pill"><?= Lang::text('header.sign_up') ?></a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <?php // Motyw i język stoją razem przy prawej krawędzi nagłówka. ?>
        <div class="header-preferences">
            <button
                class="theme-toggle"
                type="button"
                aria-label="<?= Lang::text('js.theme.enable_dark') ?>"
                aria-pressed="false"
                title="<?= Lang::text('header.theme_toggle') ?>"
            >
                <span class="theme-toggle-track">
                    <span class="theme-toggle-thumb"></span>
                    <span class="theme-toggle-icon-sun" aria-hidden="true">☀️</span>
                    <span class="theme-toggle-icon-moon" aria-hidden="true">🌙</span>
                </span>
            </button>

            <?php // Zwykły formularz: zmiana języka działa także bez JavaScriptu i wraca na tę samą stronę. ?>
            <form class="language-switch" action="/language" method="post">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="return_to" value="<?= htmlspecialchars($currentRequestUri, ENT_QUOTES, 'UTF-8') ?>">
                <div class="language-options" role="group" aria-label="<?= Lang::text('language.switch_label') ?>">
                    <?php foreach (Locale::SUPPORTED as $locale): ?>
                        <button
                            class="language-option"
                            type="submit"
                            name="locale"
                            value="<?= htmlspecialchars($locale, ENT_QUOTES, 'UTF-8') ?>"
                            lang="<?= htmlspecialchars($locale, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $locale === Lang::locale() ? 'aria-current="true"' : '' ?>
                        ><?= Lang::text('language.code.' . $locale) ?><span class="sr-only"> (<?= Lang::text('language.name.' . $locale) ?>)</span></button>
                    <?php endforeach; ?>
                </div>
            </form>
        </div>
    </div>
</header>
<script type="module" src="/js/site-header.js"></script>
