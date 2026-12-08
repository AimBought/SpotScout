/**
 * Formularz rejestracji: walidacja z tymi samymi regułami i komunikatami (te same klucze tłumaczeń)
 * co SecurityController::register().
 */
import {charLength, enableValidation, fieldText, maxLengthRule} from './modules/form-validation.js';
import {t} from './modules/i18n.js';

/**
 * Część lokalna z niepustych członów rozdzielonych kropkami i domena z co najmniej jedną kropką.
 * Przeglądarka akceptuje dla type="email" np. „a@localhost” albo „a..b@x.pl”, a FILTER_VALIDATE_EMAIL w PHP nie.
 */
const EMAIL_PATTERN = /^[^\s@.]+(\.[^\s@.]+)*@[^\s@]+\.[^\s@]+$/;
const MAX_EMAIL_LENGTH = 100;
const MIN_PASSWORD_LENGTH = 8;

function emailError(input) {
    const email = fieldText(input);
    if (charLength(email) > MAX_EMAIL_LENGTH) return t('validation.email_too_long', {max: MAX_EMAIL_LENGTH});
    // validity.typeMismatch to wynik sprawdzenia formatu przez przeglądarkę (Constraint Validation API).
    if (email === '' || input.validity.typeMismatch || !EMAIL_PATTERN.test(email)) {
        return t('validation.email_invalid', {max: MAX_EMAIL_LENGTH});
    }

    return null;
}

/** bcrypt na serwerze bierze pod uwagę tylko pierwsze 72 bajty hasła (UTF-8), więc dłuższego nie przyjmujemy. */
const MAX_PASSWORD_BYTES = 72;

function passwordError(value) {
    // Hasło nie jest przycinane, tak jak na serwerze.
    if (charLength(value) < MIN_PASSWORD_LENGTH) return t('validation.password_too_short', {min: MIN_PASSWORD_LENGTH});
    if (new TextEncoder().encode(value).length > MAX_PASSWORD_BYTES) {
        return t('validation.password_too_long', {max: MAX_PASSWORD_BYTES});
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
        maxLengthRule(username, max => t('validation.username_length', {max})),
        {name: 'email', field: email, validate: () => emailError(email)},
        {name: 'password', field: password, validate: () => passwordError(password.value)},
        {
            name: 'password_repeat',
            field: passwordRepeat,
            validate: () => (passwordRepeat.value !== password.value ? t('validation.passwords_mismatch') : null),
        },
        {
            name: 'terms',
            field: terms,
            after: terms.closest('label') ?? terms,
            validate: () => (terms.checked ? null : t('validation.terms_required')),
        },
    ]);
}

initRegisterForm();
