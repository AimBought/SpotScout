/**
 * Formularz rejestracji: walidacja z tymi samymi regułami i komunikatami co SecurityController::register().
 */
import {charLength, enableValidation, fieldText, textLengthError} from './modules/form-validation.js';

/**
 * Część lokalna z niepustych członów rozdzielonych kropkami i domena z co najmniej jedną kropką.
 * Przeglądarka akceptuje dla type="email" np. „a@localhost” albo „a..b@x.pl”, a FILTER_VALIDATE_EMAIL w PHP nie.
 */
const EMAIL_PATTERN = /^[^\s@.]+(\.[^\s@.]+)*@[^\s@]+\.[^\s@]+$/;

function emailError(input) {
    const email = fieldText(input);
    if (charLength(email) > 100) return 'Adres e-mail nie może przekraczać 100 znaków.';
    // validity.typeMismatch to wynik sprawdzenia formatu przez przeglądarkę (Constraint Validation API).
    if (email === '' || input.validity.typeMismatch || !EMAIL_PATTERN.test(email)) {
        return 'Podaj prawidłowy adres e-mail (maksymalnie 100 znaków).';
    }

    return null;
}

/** bcrypt na serwerze bierze pod uwagę tylko pierwsze 72 bajty hasła (UTF-8), więc dłuższego nie przyjmujemy. */
const MAX_PASSWORD_BYTES = 72;

function passwordError(value) {
    // Hasło nie jest przycinane, tak jak na serwerze.
    if (charLength(value) < 8) return 'Hasło musi mieć co najmniej 8 znaków.';
    if (new TextEncoder().encode(value).length > MAX_PASSWORD_BYTES) {
        return 'Hasło może mieć najwyżej 72 bajty (litery spoza alfabetu łacińskiego, np. ą, ł, zajmują po 2).';
    }

    return null;
}

function initRegisterForm() {
    const form = document.getElementById('register-form');
    if (!form) return;

    const username = document.getElementById('username');
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    const passwordRepeat = document.getElementById('password-repeat');
    const terms = document.getElementById('terms');

    enableValidation(form, [
        {
            name: 'username',
            field: username,
            validate: () => textLengthError(username, {max: 100, message: 'Nazwa musi mieć od 1 do 100 znaków.'}),
        },
        {name: 'email', field: email, validate: () => emailError(email)},
        {name: 'password', field: password, validate: () => passwordError(password.value)},
        {
            name: 'password_repeat',
            field: passwordRepeat,
            validate: () => (passwordRepeat.value !== password.value ? 'Podane hasła nie są zgodne.' : null),
        },
        {
            name: 'terms',
            field: terms,
            after: terms.closest('label') ?? terms,
            validate: () => (terms.checked ? null : 'Zaakceptuj zasady społeczności i regulamin.'),
        },
    ]);
}

initRegisterForm();
