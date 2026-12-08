<?php

declare(strict_types=1);

/**
 * Pola nazwy, opisu i kategorii, wspólne dla dodawania i edycji spotu. Reguły walidacji tych pól
 * ma SpotController::readSpotForm() na serwerze i modules/spot-form.js w przeglądarce.
 *
 * Zmienne: $spotForm (wartości pól: title, description, categories), $categories (lista kategorii),
 * $titleMaxLength, $descriptionMaxLength i $formErrors (App\View\FormErrors).
 */
?>
<div class="form-group">
    <label for="title" class="form-label-row">Nazwa spotu</label>
    <input
        class="form-input"
        type="text"
        id="title"
        name="title"
        maxlength="<?= (int) $titleMaxLength ?>"
        placeholder="np. Stara hala elektrowni"
        required
        value="<?= htmlspecialchars($spotForm['title'], ENT_QUOTES, 'UTF-8') ?>"<?= $formErrors->attributes('title') ?>
    >
    <?= $formErrors->message('title') ?>
</div>
<div class="form-group">
    <label for="description" class="form-label-row">Opis <span class="form-hint">Opcjonalnie: dojazd, najlepsza pora dnia, wymagane pozwolenia</span></label>
    <textarea
        class="form-textarea"
        id="description"
        name="description"
        rows="5"
        maxlength="<?= (int) $descriptionMaxLength ?>"
        data-char-counter="description-counter"
        placeholder="np. Wejście od strony parkingu, najlepsze światło o zachodzie słońca."<?= $formErrors->attributes('description', 'description-counter') ?>
    ><?= htmlspecialchars($spotForm['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
    <small class="form-hint char-counter" id="description-counter">Maksymalnie <?= (int) $descriptionMaxLength ?> znaków</small>
    <?= $formErrors->message('description') ?>
</div>
<fieldset class="form-group category-fieldset category-fieldset-reset"<?= $formErrors->describedBy('categories') ?>>
    <legend class="form-label-row">Kategorie <span class="form-hint">Możesz wybrać kilka</span></legend>
    <?= $formErrors->message('categories') ?>
    <div class="category-options">
        <?php foreach ($categories as $category): ?>
            <label class="category-option">
                <input type="checkbox" name="categories[]" value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>" <?= in_array($category, $spotForm['categories'], true) ? 'checked' : '' ?>>
                <span><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></span>
            </label>
        <?php endforeach; ?>
    </div>
</fieldset>
