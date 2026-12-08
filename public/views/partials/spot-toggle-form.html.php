<?php

declare(strict_types=1);

use App\View\Icon;
use App\View\Lang;

/**
 * Przycisk przełącznika spotu: upvote albo zapisanie w zakładkach. Ten sam formularz stoi
 * na kafelku spotu i na stronie spotu. Bez JavaScriptu wysyła się zwykłym POST-em z adresem powrotu,
 * a z JavaScriptem obsługuje go modules/toggle-button.js (etykiety bierze z atrybutów data-label-*).
 *
 * Zmienna $toggle: type ('upvote' albo 'bookmark'), spot (App\Model\Spot), active (stan przycisku)
 * i returnTo (adres powrotu bez JavaScriptu).
 */
$toggleTypes = [
    'upvote' => [
        'action' => '/spot/upvote/',
        'form' => 'spot-upvote-form',
        'button' => 'spot-upvote-button',
        'activeClass' => 'is-upvoted',
        'label' => Lang::plain('spot.upvote'),
        'activeLabel' => Lang::plain('spot.remove_upvote'),
        'icon' => 'thumbs-up',
    ],
    'bookmark' => [
        'action' => '/spot/bookmark/',
        'form' => 'spot-bookmark-form',
        'button' => 'spot-bookmark-button',
        'activeClass' => 'is-bookmarked',
        'label' => Lang::plain('spot.bookmark'),
        'activeLabel' => Lang::plain('spot.remove_bookmark'),
        'icon' => 'bookmark',
    ],
];
$toggleType = $toggleTypes[$toggle['type']];
$toggleLabel = $toggle['active'] ? $toggleType['activeLabel'] : $toggleType['label'];
$toggleSpotTitle = $toggle['spot']->getTitle();
$toggleButtonClass = $toggleType['button'] . ($toggle['active'] ? ' ' . $toggleType['activeClass'] : '');
$toggleAction = $toggleType['action'] . (int) $toggle['spot']->getId();
?>
<form class="<?= htmlspecialchars($toggleType['form'], ENT_QUOTES, 'UTF-8') ?>" action="<?= htmlspecialchars($toggleAction, ENT_QUOTES, 'UTF-8') ?>" method="post">
    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="return_to" value="<?= htmlspecialchars($toggle['returnTo'], ENT_QUOTES, 'UTF-8') ?>">
    <button
        class="<?= htmlspecialchars($toggleButtonClass, ENT_QUOTES, 'UTF-8') ?>"
        type="submit"
        data-spot-title="<?= htmlspecialchars($toggleSpotTitle, ENT_QUOTES, 'UTF-8') ?>"
        data-active-class="<?= htmlspecialchars($toggleType['activeClass'], ENT_QUOTES, 'UTF-8') ?>"
        data-label="<?= htmlspecialchars($toggleType['label'], ENT_QUOTES, 'UTF-8') ?>"
        data-active-label="<?= htmlspecialchars($toggleType['activeLabel'], ENT_QUOTES, 'UTF-8') ?>"
        aria-label="<?= Lang::text('js.toggle.named', ['label' => $toggleLabel, 'title' => $toggleSpotTitle]) ?>"
        aria-pressed="<?= $toggle['active'] ? 'true' : 'false' ?>"
        title="<?= htmlspecialchars($toggleLabel, ENT_QUOTES, 'UTF-8') ?>"
    ><?= Icon::svg($toggleType['icon'], 20) ?></button>
</form>
