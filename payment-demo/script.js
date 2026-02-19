/* =====================================================
   script.js — Demo Payment Gateway JavaScript
   Handles: tab switching, validation, loading spinner
   ===================================================== */

document.addEventListener('DOMContentLoaded', function () {

    // ── Tab Switching ──────────────────────────────────
    const tabEsewa = document.getElementById('tab-esewa');
    const tabCod = document.getElementById('tab-cod');
    const sectionEsewa = document.getElementById('section-esewa');
    const sectionCod = document.getElementById('section-cod');

    /**
     * Switch the visible payment section and update tab styles.
     * @param {string} method - 'esewa' or 'cod'
     */
    function switchTab(method) {
        // Reset both tabs
        tabEsewa.classList.remove('active-esewa');
        tabCod.classList.remove('active-cod');
        sectionEsewa.classList.remove('active');
        sectionCod.classList.remove('active');

        if (method === 'esewa') {
            tabEsewa.classList.add('active-esewa');
            sectionEsewa.classList.add('active');
        } else {
            tabCod.classList.add('active-cod');
            sectionCod.classList.add('active');
        }
    }

    // Attach tab click listeners
    if (tabEsewa) tabEsewa.addEventListener('click', () => switchTab('esewa'));
    if (tabCod) tabCod.addEventListener('click', () => switchTab('cod'));

    // Default: show eSewa tab on load
    switchTab('esewa');


    // ── Helper: Show / Clear field error ──────────────

    /**
     * Mark a field as invalid and show its error message.
     * @param {HTMLElement} input - The input element
     * @param {string} message   - Error text to display
     */
    function showError(input, message) {
        input.classList.add('error');
        const errEl = input.parentElement.querySelector('.error-msg');
        if (errEl) {
            errEl.textContent = message;
            errEl.classList.add('visible');
        }
    }

    /**
     * Clear error state from a field.
     * @param {HTMLElement} input
     */
    function clearError(input) {
        input.classList.remove('error');
        const errEl = input.parentElement.querySelector('.error-msg');
        if (errEl) errEl.classList.remove('visible');
    }

    // Clear errors on input
    document.querySelectorAll('input, textarea').forEach(el => {
        el.addEventListener('input', () => clearError(el));
    });


    // ── eSewa Form Validation ──────────────────────────

    const esewaForm = document.getElementById('esewa-form');

    if (esewaForm) {
        esewaForm.addEventListener('submit', function (e) {
            e.preventDefault(); // Prevent default, validate first

            const phone = document.getElementById('esewa-phone');
            const password = document.getElementById('esewa-password');
            let valid = true;

            // Phone: must be exactly 10 digits
            const phoneVal = phone.value.trim();
            if (!/^\d{10}$/.test(phoneVal)) {
                showError(phone, 'Please enter a valid 10-digit eSewa ID.');
                valid = false;
            } else {
                clearError(phone);
            }

            // Password: must not be empty
            if (password.value.trim() === '') {
                showError(password, 'Password cannot be empty.');
                valid = false;
            } else {
                clearError(password);
            }

            if (valid) {
                showSpinner('esewa-btn', 'esewa-spinner');
                esewaForm.submit(); // Submit to process_payment.php
            }
        });
    }


    // ── Cash on Delivery Form Validation ──────────────

    const codForm = document.getElementById('cod-form');

    if (codForm) {
        codForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const name = document.getElementById('cod-name');
            const phone = document.getElementById('cod-phone');
            const address = document.getElementById('cod-address');
            let valid = true;

            // Name: not empty
            if (name.value.trim() === '') {
                showError(name, 'Full name is required.');
                valid = false;
            } else {
                clearError(name);
            }

            // Phone: must be 10 digits
            const phoneVal = phone.value.trim();
            if (!/^\d{10}$/.test(phoneVal)) {
                showError(phone, 'Please enter a valid 10-digit phone number.');
                valid = false;
            } else {
                clearError(phone);
            }

            // Address: not empty
            if (address.value.trim() === '') {
                showError(address, 'Delivery address is required.');
                valid = false;
            } else {
                clearError(address);
            }

            if (valid) {
                showSpinner('cod-btn', 'cod-spinner');
                codForm.submit();
            }
        });
    }


    // ── Loading Spinner ────────────────────────────────

    /**
     * Show a loading spinner on the submit button.
     * @param {string} btnId     - ID of the button element
     * @param {string} spinnerId - ID of the spinner element inside the button
     */
    function showSpinner(btnId, spinnerId) {
        const btn = document.getElementById(btnId);
        const spinner = document.getElementById(spinnerId);
        if (btn) btn.disabled = true;
        if (spinner) spinner.classList.add('visible');
    }

});
