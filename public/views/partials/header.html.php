<?php

declare(strict_types=1);

use App\View\Icon;
?>
<a class="skip-link" href="#main-content">Przejdź do treści</a>
<header class="site-header">
    <div class="page header-inner">
        <a href="<?= $currentUser !== null ? '/explore' : '/' ?>" class="brand-logo">
            SpotScout <span class="brand-dot" aria-hidden="true"></span>
        </a>

        <?php if ($currentUser !== null): ?>
        <form action="/explore" method="get" role="search" class="search-form" id="spot-search-form">
            <label for="search-spots" class="sr-only">Search spots</label>
            <input
                type="search"
                id="search-spots"
                name="q"
                class="search-input"
                value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>"
                maxlength="100"
                placeholder="Search spots, coordinates, tags..."
            >
            <details class="search-filter">
                <summary class="search-filter-button" aria-label="Filter by categories" title="Filter by categories">
                    <?= Icon::svg('filter', 20) ?>
                    <span class="filter-active-count" id="filterActiveCount" aria-live="polite" hidden>0</span>
                    <span class="sr-only">Filter by categories</span>
                </summary>
                <div class="search-filter-menu" id="filterPanel">
                    <strong class="filter-panel-heading">Filter categories</strong>
                    <div class="filter-category-grid">
                        <?php foreach ($spotCategories as $searchCategory): ?>
                            <label class="pill-control filter-category-chip">
                                <input
                                    type="checkbox"
                                    name="categories[]"
                                    value="<?= htmlspecialchars($searchCategory, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= in_array($searchCategory, $selectedSearchCategories, true) ? 'checked' : '' ?>
                                >
                                <span><?= htmlspecialchars($searchCategory, ENT_QUOTES, 'UTF-8') ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <label class="filter-number-control" for="minUpvotesInput"><span>Min. upvotes</span><input type="number" id="minUpvotesInput" min="0" placeholder="Min. upvotes"></label>
                    <label class="filter-sort-control" for="spotSortSelect">
                        <span>Sort by upvotes</span>
                        <select id="spotSortSelect">
                            <option value="default">Default order</option>
                            <option value="upvotes-desc">Most upvotes</option>
                            <option value="upvotes-asc">Fewest upvotes</option>
                        </select>
                    </label>
                    <label class="filter-radius-control" for="radiusSelect">
                        <span>Radius from map point</span>
                        <select id="radiusSelect">
                            <?php foreach ([1, 2, 3, 5, 10, 15, 25, 50, 75, 100, 150, 200, 500] as $radiusKm): ?>
                                <option value="<?= (int) $radiusKm ?>"<?= $radiusKm === 10 ? ' selected' : '' ?>><?= (int) $radiusKm ?> km</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button type="button" id="pickLocationBtn" class="btn btn-outline filter-panel-action">Wybierz punkt na mapie</button>
                    <button type="button" id="clearLocationBtn" class="btn btn-outline filter-location-clear" hidden>Usuń punkt</button>
                    <small id="locationPickStatus" class="filter-location-status" aria-live="polite">Punkt nie został wybrany</small>
                </div>
            </details>
            <button type="button" id="clearFiltersBtn" class="search-filter-button search-clear-button" aria-label="Wyczyść filtry" title="Wyczyść filtry">
                <?= Icon::svg('trash', 20) ?>
            </button>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
        <?php endif; ?>

        <?php if ($currentUser !== null): ?>
        <?php // Dzwonek stoi poza menu komputerowym, więc powiadomienia działają także na telefonie. ?>
        <details class="notification-menu" data-unread-url="/notifications/unread">
            <?php // Nazwa z ukrytego tekstu (nie aria-label), żeby obejmowała widoczną liczbę na dzwonku (WCAG 2.5.3). ?>
            <summary class="notification-trigger" title="Powiadomienia">
                <?= Icon::svg('bell', 21) ?>
                <span class="sr-only">Powiadomienia</span>
                <span
                    class="notification-count"
                    data-notification-count
                    <?= $unreadNotificationCount === 0 ? 'hidden' : '' ?>
                ><?= $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount ?></span>
                <span class="sr-only" data-notification-count-label <?= $unreadNotificationCount === 0 ? 'hidden' : '' ?>> nieprzeczytane</span>
            </summary>
            <div class="notification-popover">
                <h2>Powiadomienia</h2>
                <p class="notification-loading" data-notification-loading role="status" hidden>Ładowanie powiadomień…</p>
                <p class="notification-error" data-notification-error role="alert" hidden></p>
                <div data-notification-items aria-live="polite">
                    <?php if ($unreadNotifications === []): ?>
                        <p class="notification-empty">Brak nowych powiadomień.</p>
                    <?php endif; ?>
                    <?php foreach ($unreadNotifications as $notification): ?>
                        <div class="notification-item">
                            <span class="notification-message"><?= htmlspecialchars($notification->getMessage(), ENT_QUOTES, 'UTF-8') ?></span>
                            <time
                                datetime="<?= htmlspecialchars($notification->getCreatedAt()->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>"
                            ><?= htmlspecialchars($notification->getCreatedAt()->format('d.m.Y H:i'), ENT_QUOTES, 'UTF-8') ?></time>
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
                    <button class="btn btn-outline notification-mark-read" type="submit">Oznacz jako przeczytane</button>
                </form>
                <a class="notification-all-link" href="/notifications">Zobacz wszystkie powiadomienia</a>
            </div>
        </details>
        <?php endif; ?>

        <nav class="desktop-nav" aria-label="Main navigation">
            <ul class="nav-list">
                <?php if ($currentUser !== null): ?>
                    <li><a href="/spot/add" class="btn btn-primary">+ New Spot</a></li>
                    <li>
                        <a href="/profile" class="profile-pill profile-link">
                            <img class="header-avatar" src="<?= htmlspecialchars($currentUser->getAvatarUrl(), ENT_QUOTES, 'UTF-8') ?>" alt="" width="32" height="32">
                            <span><?= htmlspecialchars($currentUser->getName(), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if ($currentUser->isStaff()): ?>
                                <span class="role-badge"><?= $currentUser->isAdmin() ? 'Admin' : 'Moderator' ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <form action="/logout" method="post" class="logout-form">
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="logout-link" aria-label="Wyloguj się" title="Wyloguj się">
                                <?= Icon::svg('door', 20) ?>
                            </button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><a href="/" class="nav-link">Welcome</a></li>
                    <li><a href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>" class="profile-pill">Log in</a></li>
                    <li><a href="/register" class="profile-pill">Sign up</a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <button class="theme-toggle" type="button" aria-label="Włącz ciemny motyw" aria-pressed="false" title="Zmień motyw">
            <span class="theme-toggle-track">
                <span class="theme-toggle-thumb"></span>
                <span class="theme-toggle-icon-sun" aria-hidden="true">☀️</span>
                <span class="theme-toggle-icon-moon" aria-hidden="true">🌙</span>
            </span>
        </button>
    </div>
</header>
<script type="module" src="/js/site-header.js"></script>
