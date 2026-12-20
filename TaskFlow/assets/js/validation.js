/**
 * validation.js - client-side validation for forms marked with data-validate.
 * (The server validates again: this file is only for fast feedback.)
 * Supported field attributes: required, type=email, minlength,
 *   data-match="#otherField", data-after="#otherDate", data-password-rule
 */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-validate]').forEach((form) => {
        const fields = form.querySelectorAll('.form-control:not([disabled])');

        form.addEventListener('submit', (event) => {
            let firstInvalid = null;
            fields.forEach((field) => {
                if (!validateField(field) && !firstInvalid) {
                    firstInvalid = field;
                }
            });
            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.focus();
            }
        });

        fields.forEach((field) => {
            field.addEventListener('blur', () => validateField(field));
            field.addEventListener('input', () => {
                if (field.classList.contains('invalid')) validateField(field);
            });
        });
    });
});

function validateField(field) {
    const value = field.value.trim();
    let message = '';

    if (field.required && value === '') {
        message = 'This field is required.';
    } else if (value !== '') {
        if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            message = 'Enter a valid email address.';
        } else if (field.minLength > 0 && field.value.length < field.minLength) {
            message = `Minimum ${field.minLength} characters.`;
        } else if ('passwordRule' in field.dataset && !(/[A-Za-z]/.test(value) && /\d/.test(value))) {
            message = 'Must contain at least one letter and one number.';
        } else if (field.dataset.match && field.value !== document.querySelector(field.dataset.match).value) {
            message = 'The two values do not match.';
        } else if (field.dataset.after) {
            const other = document.querySelector(field.dataset.after);
            if (other && other.value && field.value < other.value) {
                message = 'Must be on or after the start date.';
            }
        }
    }

    showFieldError(field, message);
    return message === '';
}

function showFieldError(field, message) {
    let hint = field.parentElement.querySelector('.field-error');
    if (!hint) {
        hint = document.createElement('small');
        hint.className = 'field-error';
        field.parentElement.appendChild(hint);
    }
    hint.textContent = message;
    field.classList.toggle('invalid', message !== '');
}
