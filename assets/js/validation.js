// Form validation utilities

// Password strength validation
function validatePassword(password) {
    const minLength = 8;
    const hasUpperCase = /[A-Z]/.test(password);
    const hasLowerCase = /[a-z]/.test(password);
    const hasNumbers = /\d/.test(password);
    const hasSpecialChar = /[!@#$%^&*(),.?":{}|<>]/.test(password);

    if (password.length < minLength) {
        return { valid: false, message: 'Password must be at least 8 characters long' };
    }
    if (!hasUpperCase) {
        return { valid: false, message: 'Password must contain at least one uppercase letter' };
    }
    if (!hasLowerCase) {
        return { valid: false, message: 'Password must contain at least one lowercase letter' };
    }
    if (!hasNumbers) {
        return { valid: false, message: 'Password must contain at least one number' };
    }
    if (!hasSpecialChar) {
        return { valid: false, message: 'Password must contain at least one special character' };
    }

    return { valid: true, message: 'Password is strong' };
}

// Email validation
function validateEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Name validation
function validateName(name) {
    if (name.trim().length < 2) {
        return { valid: false, message: 'Name must be at least 2 characters long' };
    }
    if (!/^[a-zA-Z\s]+$/.test(name)) {
        return { valid: false, message: 'Name can only contain letters and spaces' };
    }
    return { valid: true, message: 'Name is valid' };
}

// Real-time password strength indicator
document.addEventListener('DOMContentLoaded', function() {
    const passwordInputs = document.querySelectorAll('input[type="password"]');

    passwordInputs.forEach(input => {
        input.addEventListener('input', function() {
            const result = validatePassword(this.value);
            const feedback = this.parentNode.querySelector('.password-feedback');

            if (feedback) {
                feedback.textContent = result.message;
                feedback.className = 'password-feedback ' + (result.valid ? 'text-success' : 'text-danger');
            }
        });
    });
});

// Form submission validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return true;

    let isValid = true;
    const errors = [];

    // Validate required fields
    const requiredFields = form.querySelectorAll('[required]');
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            isValid = false;
            errors.push(`${field.name || field.placeholder || 'Field'} is required`);
            field.classList.add('is-invalid');
        } else {
            field.classList.remove('is-invalid');
        }
    });

    // Validate email fields
    const emailFields = form.querySelectorAll('input[type="email"]');
    emailFields.forEach(field => {
        if (field.value && !validateEmail(field.value)) {
            isValid = false;
            errors.push('Please enter a valid email address');
            field.classList.add('is-invalid');
        }
    });

    // Validate password fields
    const passwordFields = form.querySelectorAll('input[type="password"]');
    passwordFields.forEach(field => {
        if (field.value) {
            const result = validatePassword(field.value);
            if (!result.valid) {
                isValid = false;
                errors.push(result.message);
                field.classList.add('is-invalid');
            }
        }
    });

    // Validate name fields
    const nameFields = form.querySelectorAll('input[name="name"]');
    nameFields.forEach(field => {
        if (field.value) {
            const result = validateName(field.value);
            if (!result.valid) {
                isValid = false;
                errors.push(result.message);
                field.classList.add('is-invalid');
            }
        }
    });

    // Show errors if any
    if (!isValid && errors.length > 0) {
        const errorContainer = form.querySelector('.form-errors') || createErrorContainer(form);
        errorContainer.innerHTML = errors.map(error => `<div class="alert alert-danger">${error}</div>`).join('');
    }

    return isValid;
}

function createErrorContainer(form) {
    const container = document.createElement('div');
    container.className = 'form-errors mb-3';
    form.insertBefore(container, form.firstChild);
    return container;
}

// Attach validation to forms with data-validate attribute
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form[data-validate]');

    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this.id)) {
                e.preventDefault();
            }
        });
    });
});