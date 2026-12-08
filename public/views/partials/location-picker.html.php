<?php

declare(strict_types=1);

/**
 * Wybór lokalizacji: opis, mapa i widoczne pola współrzędnych, więc lokalizację można podać także
 * bez mapy i bez myszy. Mapę obsługuje createLocationPicker() z modules/map.js.
 * Wspólny dla dodawania i edycji spotu oraz zgłoszenia nowej lokalizacji.
 *
 * Zmienna $locationPicker:
 * - mapId, mapLabel: identyfikator i nazwa dostępna kontenera mapy;
 * - helpId, help: identyfikator i treść opisu nad mapą;
 * - idPrefix, namePrefix: początek identyfikatorów i nazw pól, np. 'report-proposed-' i 'proposed_'
 *   dają pola #report-proposed-latitude o nazwie proposed_latitude;
 * - latitude, longitude: wartości pól (null = puste pole);
 * - required: czy pola są wymagane;
 * - errorField: klucz błędu lokalizacji w $formErrors albo null, gdy formularz nie pokazuje błędów przy polach.
 */
$coordinateFields = [
    'latitude' => ['label' => 'Szerokość geograficzna', 'range' => 90, 'placeholder' => 'np. 50.06143'],
    'longitude' => ['label' => 'Długość geograficzna', 'range' => 180, 'placeholder' => 'np. 19.93658'],
];
$errorField = $locationPicker['errorField'];
?>
<p class="text-muted" id="<?= htmlspecialchars($locationPicker['helpId'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($locationPicker['help'], ENT_QUOTES, 'UTF-8') ?></p>
<div
    class="location-picker-map"
    id="<?= htmlspecialchars($locationPicker['mapId'], ENT_QUOTES, 'UTF-8') ?>"
    role="region"
    aria-label="<?= htmlspecialchars($locationPicker['mapLabel'], ENT_QUOTES, 'UTF-8') ?>"
    aria-describedby="<?= htmlspecialchars($locationPicker['helpId'], ENT_QUOTES, 'UTF-8') ?>"
></div>
<div class="coordinate-fields">
    <?php foreach ($coordinateFields as $coordinate => $field): ?>
        <?php $fieldId = $locationPicker['idPrefix'] . $coordinate; ?>
        <div class="form-group">
            <label for="<?= htmlspecialchars($fieldId, ENT_QUOTES, 'UTF-8') ?>" class="form-label-row"><?= htmlspecialchars($field['label'], ENT_QUOTES, 'UTF-8') ?></label>
            <input
                class="form-input"
                type="number"
                id="<?= htmlspecialchars($fieldId, ENT_QUOTES, 'UTF-8') ?>"
                name="<?= htmlspecialchars($locationPicker['namePrefix'] . $coordinate, ENT_QUOTES, 'UTF-8') ?>"
                step="any"
                min="-<?= (int) $field['range'] ?>"
                max="<?= (int) $field['range'] ?>"
                placeholder="<?= htmlspecialchars($field['placeholder'], ENT_QUOTES, 'UTF-8') ?>"<?= $locationPicker['required'] ? ' required' : '' ?>
                value="<?= htmlspecialchars((string) ($locationPicker[$coordinate] ?? ''), ENT_QUOTES, 'UTF-8') ?>"<?= $errorField === null ? '' : $formErrors->attributes($errorField) ?>
            >
        </div>
    <?php endforeach; ?>
</div>
<?php if ($errorField !== null): ?><?= $formErrors->message($errorField) ?><?php endif; ?>
