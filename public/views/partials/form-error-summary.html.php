<?php

declare(strict_types=1);

/**
 * Lista wszystkich błędów nad formularzem ($errors: pole => komunikat). Komunikaty przy polach
 * wyświetla App\View\FormErrors. Identyfikator form-errors wskazują pola, których błąd dotyczy
 * całego formularza (np. błędne dane logowania).
 */
?>
<?php if ($errors !== []): ?>
    <div id="form-errors" role="alert">
        <ul class="form-errors"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>
