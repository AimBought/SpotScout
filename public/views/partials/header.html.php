<header class="site-header">


    <div class="page header-inner">
        <a href="<?= isset($_SESSION['user_id']) ? '/explore' : '/' ?>" class="brand-logo">
            SpotScout <span class="brand-dot" aria-hidden="true"></span>
        </a>

        <?php if (isset($_SESSION['user_id'])): ?>
        <form action="/explore" method="get" role="search" class="search-form" id="spot-search-form">
            <label for="search-spots" class="sr-only">Search spots</label>
            <input
                type="search"
                id="search-spots"
                name="q"
                class="search-input"
                value="<?= htmlspecialchars(is_string($_GET['q'] ?? null) ? $_GET['q'] : '', ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Search spots, coordinates, tags..."
            >
            <?php $spotSearchCategories = ['Architecture', 'Industrial', 'Urban', 'Nature', 'Drone', 'Night', 'Abandoned', 'Ruins', 'Underground', 'Water', 'Forest', 'Mountains', 'Interior', 'Street', 'Rural']; ?>
            <?php $selectedSearchCategories = isset($_GET['categories']) && is_array($_GET['categories']) ? array_filter($_GET['categories'], 'is_string') : []; ?>
            <details class="search-filter">
                <summary class="search-filter-button" aria-label="Filter by categories" title="Filter by categories">
                    <svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16l-6.5 7.5V19l-3 1v-7.5L4 5z"/></svg>
                    <span class="filter-active-count" id="filterActiveCount" aria-live="polite" hidden>0</span>
                    <span class="sr-only">Filter by categories</span>
                </summary>
                <div class="search-filter-menu" id="filterPanel">
                    <strong class="filter-panel-heading">Filter categories</strong>
                    <div class="filter-category-grid">
                        <?php foreach ($spotSearchCategories as $searchCategory): ?>
                            <label class="filter-category-chip"><input type="checkbox" name="categories[]" value="<?= htmlspecialchars($searchCategory, ENT_QUOTES, 'UTF-8') ?>" <?= in_array($searchCategory, $selectedSearchCategories, true) ? 'checked' : '' ?>><span><?= htmlspecialchars($searchCategory, ENT_QUOTES, 'UTF-8') ?></span></label>
                        <?php endforeach; ?>
                    </div>
                    <label class="filter-number-control" for="minUpvotesInput"><span>Min. upvotes</span><input type="number" id="minUpvotesInput" min="0" placeholder="Min. upvotes" inputmode="numeric"></label>
                    <label class="filter-sort-control" for="spotSortSelect"><span>Sort by upvotes</span><select id="spotSortSelect"><option value="default">Default order</option><option value="upvotes-desc">Most upvotes</option><option value="upvotes-asc">Fewest upvotes</option></select></label>
                    <label class="filter-radius-control" for="radiusSelect"><span>Radius from map point</span><select id="radiusSelect"><option value="1">1 km</option><option value="2">2 km</option><option value="3">3 km</option><option value="5">5 km</option><option value="10" selected>10 km</option><option value="15">15 km</option><option value="25">25 km</option><option value="50">50 km</option><option value="75">75 km</option><option value="100">100 km</option><option value="150">150 km</option><option value="200">200 km</option><option value="500">500 km</option></select></label>
                    <button type="button" id="pickLocationBtn" class="btn btn-outline filter-panel-action">Wybierz punkt na mapie</button>
                    <button type="button" id="clearLocationBtn" class="btn btn-outline filter-location-clear" hidden>Usuń punkt</button>
                    <small id="locationPickStatus" class="filter-location-status" aria-live="polite">Punkt nie został wybrany</small>
                </div>
            </details>
            <button type="button" id="clearFiltersBtn" class="search-filter-button search-clear-button" aria-label="Wyczyść filtry" title="Wyczyść filtry">
                <svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
            </button>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
        <?php endif; ?>

        <nav class="desktop-nav" aria-label="Main navigation">
            <ul class="nav-list">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li>
                        <details class="notification-menu" data-unread-url="/notifications/unread">
                            <summary class="notification-trigger" aria-label="Powiadomienia" title="Powiadomienia">
                                <svg aria-hidden="true" viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                                <span class="notification-count" data-notification-count <?= $unreadNotificationCount === 0 ? 'hidden' : '' ?>><?= $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount ?></span>
                            </summary>
                            <div class="notification-popover">
                                <h2>Powiadomienia</h2>
                                <p class="notification-loading" data-notification-loading role="status" hidden>Ładowanie powiadomień…</p>
                                <p class="notification-error" data-notification-error role="alert" hidden></p>
                                <div data-notification-items aria-live="polite">
                                    <?php if ($unreadNotifications === []): ?><p class="notification-empty">Brak nowych powiadomień.</p>
                                    <?php else: ?><?php foreach ($unreadNotifications as $notification): ?><article class="notification-item"><span class="notification-message"><?= htmlspecialchars($notification->getMessage(), ENT_QUOTES, 'UTF-8') ?></span><time datetime="<?= htmlspecialchars($notification->getCreatedAt()->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($notification->getCreatedAt()->format('d.m.Y H:i'), ENT_QUOTES, 'UTF-8') ?></time></article><?php endforeach; ?><?php endif; ?>
                                </div>
                                <?php $notificationReturnTo = is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : '/explore'; ?>
                                <form action="/notifications/read" method="post" data-notification-read-form <?= $unreadNotifications === [] ? 'hidden' : '' ?>>
                                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($notificationReturnTo, ENT_QUOTES, 'UTF-8') ?>">
                                    <div data-notification-read-ids><?php foreach ($unreadNotifications as $notification): ?><input type="hidden" name="notification_ids[]" value="<?= $notification->getId() ?>"><?php endforeach; ?></div>
                                    <button class="btn btn-outline notification-mark-read" type="submit">Oznacz jako przeczytane</button>
                                </form>
                                <a class="notification-all-link" href="/notifications">Zobacz wszystkie powiadomienia</a>
                            </div>
                        </details>
                    </li>
                    <li><a href="/spot/add" class="btn btn-primary">+ New Spot</a></li>
                    <li><a href="/profile" class="profile-pill profile-link"><img class="header-avatar" src="<?= htmlspecialchars((string) ($_SESSION['user_avatar_path'] ?? '/images/default-avatar.svg'), ENT_QUOTES, 'UTF-8') ?>" alt="" width="32" height="32"><span><?= htmlspecialchars((string) ($_SESSION['user_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span><?php if (in_array($_SESSION['user_role'] ?? null, ['moderator', 'admin'], true)): ?><span class="role-badge"><?= htmlspecialchars((string) $_SESSION['user_role'] === 'admin' ? 'Admin' : 'Moderator', ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?></a></li>
                    <li>
                        <form action="/logout" method="post" class="logout-form">
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="logout-link" aria-label="Wyloguj się" title="Wyloguj się">
                                <svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/></svg>
                            </button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><a href="/" class="nav-link">Welcome</a></li>
                    <li><a href="/login" class="profile-pill">Log in</a></li>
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
<script src="/js/site-header.js?v=floating-notifications-2" defer></script>
<script src="/js/script.js?v=spot-search-9" defer></script>
