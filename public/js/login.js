/**
 * Formularz logowania: oba pola muszą być wypełnione przed wysłaniem.
 * Poprawność danych sprawdza tylko serwer, żeby nie zdradzać, czy konto istnieje.
 */
import {enableValidation, fieldText} from './modules/form-validation.js';
import {t} from './modules/i18n.js';

function initLoginForm() {
    const form = document.getElementById('login-form');
    if (!form) return;

    const login = document.getElementById('email');
    const password = document.getElementById('password');

    enableValidation(form, [
        {
            name: 'email',
            field: login,
            validate: () => (fieldText(login) === '' ? t('validation.login_required') : null),
        },
        {
            name: 'password',
            field: password,
            validate: () => (password.value === '' ? t('validation.password_required') : null),
        },
    ]);
}

initLoginForm();
