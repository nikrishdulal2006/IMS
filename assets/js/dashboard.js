'use strict';

function readJsonData(id) {
    const element = document.getElementById(id);
    if (!element) throw new Error('Missing page data: ' + id);
    return JSON.parse(element.textContent);
}

function initializeDeleteConfirmations() {
    const dialog = document.getElementById('app-confirm-dialog');
    const message = dialog?.querySelector('[data-confirm-message]');

    document.addEventListener('submit', event => {
        const form = event.target.closest('form[data-confirm]');
        if (!form) return;

        if (form.dataset.confirmed === 'true') {
            delete form.dataset.confirmed;
            return;
        }

        if (!dialog || typeof dialog.showModal !== 'function' || !message) {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
            return;
        }

        event.preventDefault();
        message.textContent = form.dataset.confirm;
        dialog.returnValue = '';
        dialog.addEventListener('close', () => {
            if (dialog.returnValue !== 'confirm') return;
            form.dataset.confirmed = 'true';
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        }, { once: true });
        dialog.showModal();
    });
}

function initializePrintActions() {
    document.querySelectorAll('[data-print]').forEach(button => {
        button.addEventListener('click', () => window.print());
    });
}

function initializeToastMessages() {
    document.querySelectorAll('[data-toast]').forEach(toast => {
        const dismiss = () => {
            toast.classList.add('toast-leaving');
            window.setTimeout(() => toast.remove(), 180);
        };
        const button = toast.querySelector('[data-toast-dismiss]');
        if (button) button.addEventListener('click', dismiss);
        window.setTimeout(dismiss, 8000);
    });
}

function initializeNavigation() {
    const app = document.querySelector('.app');
    const sidebar = document.querySelector('.sidebar');
    const toggles = Array.from(document.querySelectorAll('[data-sidebar-toggle]'));
    if (!app || !sidebar || toggles.length === 0) return;

    const isMobile = () => window.matchMedia('(max-width: 760px)').matches;

    let collapsedPreference = false;
    try {
        collapsedPreference = localStorage.getItem('ims-sidebar-collapsed') === 'true';
    } catch (error) {
        // Navigation remains usable when local storage is unavailable.
    }
    app.classList.toggle('sidebar-collapsed', collapsedPreference && !isMobile());

    function syncToggleState() {
        const mobile = isMobile();
        const expanded = mobile
            ? document.body.classList.contains('sidebar-open')
            : !app.classList.contains('sidebar-collapsed');
        sidebar.inert = mobile && !expanded;
        toggles.forEach(toggle => {
            toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            toggle.setAttribute('aria-label', mobile
                ? (expanded ? 'Close navigation' : 'Open navigation')
                : (expanded ? 'Collapse navigation' : 'Expand navigation'));
        });
    }

    function closeMobileNavigation() {
        document.body.classList.remove('sidebar-open');
        syncToggleState();
    }

    toggles.forEach(toggle => {
        toggle.addEventListener('click', () => {
            if (isMobile()) {
                document.body.classList.toggle('sidebar-open');
            } else {
                app.classList.toggle('sidebar-collapsed');
                collapsedPreference = app.classList.contains('sidebar-collapsed');
                try {
                    localStorage.setItem('ims-sidebar-collapsed', String(collapsedPreference));
                } catch (error) {
                    // The current page still reflects the requested sidebar state.
                }
            }
            syncToggleState();
        });
    });

    document.addEventListener('click', event => {
        if (isMobile() && document.body.classList.contains('sidebar-open')
            && !sidebar.contains(event.target)
            && !toggles.some(toggle => toggle.contains(event.target))) {
            closeMobileNavigation();
        }
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
            closeMobileNavigation();
        }
    });
    window.addEventListener('resize', () => {
        if (isMobile()) {
            app.classList.remove('sidebar-collapsed');
        } else {
            document.body.classList.remove('sidebar-open');
            app.classList.toggle('sidebar-collapsed', collapsedPreference);
        }
        syncToggleState();
    });
    syncToggleState();
}

function initializePasswordToggles() {
    document.querySelectorAll('.pw-toggle').forEach(button => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.target);
            if (!input) return;

            const showingPassword = input.type === 'password';
            input.type = showingPassword ? 'text' : 'password';
            button.textContent = showingPassword ? 'Hide' : 'Show';
        });
    });
}

function initializeProductSuggestions() {
    const nameInput = document.getElementById('f_name');
    const suggestionList = document.getElementById('productNameList');
    const productIdInput = document.getElementById('f_product_id');
    const categoryInput = document.getElementById('f_category');
    const priceInput = document.getElementById('f_price');
    if (!nameInput || !suggestionList || !productIdInput || !categoryInput || !priceInput) return;

    const products = readJsonData('existing-products-data');
    let autoFilledProduct = null;

    function closeSuggestionList() {
        suggestionList.style.display = 'none';
    }

    function fillProduct(product) {
        nameInput.value = product.name;
        productIdInput.value = product.code;
        categoryInput.value = product.category;
        priceInput.value = Number(product.price).toFixed(2);
        autoFilledProduct = {
            code: productIdInput.value,
            category: categoryInput.value,
            price: priceInput.value,
        };
    }

    function clearAutoFilledFields() {
        if (!autoFilledProduct) return;
        if (productIdInput.value === autoFilledProduct.code) productIdInput.value = '';
        if (categoryInput.value === autoFilledProduct.category) categoryInput.value = '';
        if (priceInput.value === autoFilledProduct.price) priceInput.value = '';
        autoFilledProduct = null;
    }

    function renderSuggestions() {
        const query = nameInput.value.trim().toLowerCase();
        const matches = products.filter(product =>
            !query || product.name.toLowerCase().includes(query));

        suggestionList.replaceChildren();
        if (!matches.length) {
            closeSuggestionList();
            return;
        }

        matches.forEach(product => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'pid-item';

            const name = document.createElement('span');
            name.className = 'pid-code';
            name.textContent = product.name;
            button.appendChild(name);

            const details = document.createElement('span');
            details.className = 'pid-meta';
            details.textContent = product.code + ' · ' + (product.category || 'General')
                + ' · Rs. ' + Number(product.price).toFixed(2);
            button.appendChild(details);

            button.addEventListener('mousedown', event => {
                event.preventDefault();
                fillProduct(product);
                closeSuggestionList();
            });
            suggestionList.appendChild(button);
        });
        suggestionList.style.display = 'block';
    }

    nameInput.addEventListener('focus', renderSuggestions);
    nameInput.addEventListener('input', () => {
        renderSuggestions();
        const query = nameInput.value.trim().toLowerCase();
        const product = products.find(item => item.name.toLowerCase() === query);
        if (product) {
            fillProduct(product);
            closeSuggestionList();
        } else {
            clearAutoFilledFields();
        }
    });

    document.addEventListener('click', event => {
        if (!event.target.closest('.pid-wrap')) closeSuggestionList();
    });
}

function initializeCustomerSearch() {
    const customerNameInput = document.getElementById('customer_name');
    const phone = document.getElementById('customer_phone');
    const list = document.getElementById('customerList');
    if (!customerNameInput || !phone || !list) return;

    function validateCustomerName() {
        const name = customerNameInput.value;
        const valid = name === '' || /^\p{L}[\p{L}\p{M}]*(?: +\p{L}[\p{L}\p{M}]*)*$/u.test(name);
        customerNameInput.setCustomValidity(
            valid ? '' : 'Customer name can contain letters and spaces only.'
        );
    }
    validateCustomerName();

    let timer;
    let request;
    let active = -1;
    let autoFilledPhone = '';

    function closeList() {
        clearTimeout(timer);
        request?.abort();
        request = null;
        active = -1;
        list.replaceChildren();
        list.style.display = 'none';
        customerNameInput.setAttribute('aria-expanded', 'false');
        customerNameInput.removeAttribute('aria-activedescendant');
    }

    function selectCustomer(customer) {
        customerNameInput.value = customer.name;
        if (customer.phone) {
            phone.value = customer.phone;
            autoFilledPhone = customer.phone;
        }
        validateCustomerName();
        closeList();
    }

    async function search(query) {
        const controller = new AbortController();
        request = controller;
        // The hidden sale action input shadows form.action.
        const url = new URL(customerNameInput.form.getAttribute('action'), document.baseURI);
        url.searchParams.set('customer_search', query);
        try {
            const response = await fetch(url, {
                mode: 'same-origin', cache: 'no-store', signal: controller.signal
            });
            if (!response.ok || response.redirected) return;
            const matches = await response.json();
            if (controller !== request || !Array.isArray(matches) || !matches.length) return;

            matches.forEach((customer, index) => {
                const option = document.createElement('div');
                option.id = 'customer-option-' + index;
                option.className = 'pid-item';
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', 'false');
                const name = document.createElement('span');
                name.className = 'pid-code';
                name.textContent = customer.name;
                option.append(name);
                if (customer.phone) {
                    const number = document.createElement('span');
                    number.className = 'pid-meta';
                    number.textContent = customer.phone;
                    option.append(number);
                }
                option.addEventListener('click', () => selectCustomer(customer));
                list.append(option);
            });
            list.style.display = 'block';
            customerNameInput.setAttribute('aria-expanded', 'true');
        } catch {
            // Manual entry stays available if a lookup fails or is cancelled.
            if (controller === request) closeList();
        }
    }

    function queueSearch(event) {
        closeList();
        const query = customerNameInput.value.trim();
        if (query && !event.isComposing && window.fetch && window.AbortController) {
            timer = setTimeout(() => search(query), 250);
        }
    }

    customerNameInput.addEventListener('input', event => {
        validateCustomerName();
        // Only clear a number that this lookup filled and the user hasn't edited.
        if (autoFilledPhone && phone.value === autoFilledPhone) phone.value = '';
        autoFilledPhone = '';
        queueSearch(event);
    });
    customerNameInput.addEventListener('compositionend', queueSearch);
    customerNameInput.addEventListener('focus', queueSearch);
    customerNameInput.addEventListener('blur', closeList);
    list.addEventListener('mousedown', event => event.preventDefault());
    customerNameInput.addEventListener('keydown', event => {
        if (event.isComposing) return;
        if (event.key === 'Escape') {
            closeList();
        } else if (event.key === 'Enter' && active >= 0) {
            event.preventDefault();
            list.children[active].click();
        } else if (list.childElementCount && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
            event.preventDefault();
            const count = list.childElementCount;
            if (active >= 0) list.children[active].setAttribute('aria-selected', 'false');
            active = event.key === 'ArrowDown' ? (active + 1) % count : (active <= 0 ? count - 1 : active - 1);
            const option = list.children[active];
            option.setAttribute('aria-selected', 'true');
            customerNameInput.setAttribute('aria-activedescendant', option.id);
            option.scrollIntoView({ block: 'nearest' });
        }
    });
}

function initializeSaleForm() {
    const productSelect = document.getElementById('product_id');
    const unitPriceInput = document.getElementById('unit_price');
    const quantityInput = document.getElementById('quantity');
    const preview = document.getElementById('tax-preview');
    if (!productSelect || !unitPriceInput || !quantityInput || !preview) return;

    function toCents(value) {
        const parts = String(value).trim().split('.');
        if (!/^\d{1,10}(?:\.\d{1,2})?$/.test(value)) return null;
        return (Number(parts[0]) * 100) + Number((parts[1] || '').padEnd(2, '0'));
    }

    function formatCurrency(cents) {
        const whole = Math.floor(cents / 100).toLocaleString('en-IN');
        const fraction = String(cents % 100).padStart(2, '0');
        return 'Rs. ' + whole + '.' + fraction;
    }

    function updateSalePreview() {
        preview.style.display = 'none';
        quantityInput.setCustomValidity('');
        if (quantityInput.value && !/^\d+$/.test(quantityInput.value)) {
            quantityInput.setCustomValidity('Quantity must be a whole number of at least 1.');
            return;
        }
        if (!productSelect.value || !quantityInput.validity.valid) return;

        const unitPriceCents = toCents(unitPriceInput.value);
        if (unitPriceCents === null) return;

        const subtotalCents = unitPriceCents * quantityInput.valueAsNumber;
        const vatPercent = Number(preview.dataset.vatPercent);
        const taxCents = Math.floor((subtotalCents * vatPercent + 50) / 100);
        if (subtotalCents + taxCents > Number(preview.dataset.maxTotal)) {
            quantityInput.setCustomValidity('The sale total exceeds the supported amount.');
            return;
        }
        document.getElementById('prev-sub').textContent = formatCurrency(subtotalCents);
        document.getElementById('prev-tax').textContent = formatCurrency(taxCents);
        document.getElementById('prev-total').textContent = formatCurrency(subtotalCents + taxCents);
        preview.style.display = 'flex';
    }

    function updateSelectedProduct() {
        const option = productSelect.options[productSelect.selectedIndex];
        if (option && option.value && !option.disabled) {
            unitPriceInput.value = option.dataset.price || '';
            quantityInput.max = option.dataset.stock || '';
        } else {
            unitPriceInput.value = '';
            quantityInput.removeAttribute('max');
        }
        updateSalePreview();
    }

    productSelect.addEventListener('change', updateSelectedProduct);
    updateSelectedProduct();
    unitPriceInput.addEventListener('input', updateSalePreview);
    quantityInput.addEventListener('input', updateSalePreview);

    const form = productSelect.form;
    const submitButton = form.querySelector('button[type="submit"]');
    form.addEventListener('submit', event => {
        if (submitButton.disabled) event.preventDefault();
        else if (!event.defaultPrevented) submitButton.disabled = true;
    });
    window.addEventListener('pageshow', () => {
        submitButton.disabled = false;
        updateSelectedProduct();
    });
}

initializeDeleteConfirmations();
initializePrintActions();
initializeToastMessages();
initializeNavigation();
initializePasswordToggles();
initializeProductSuggestions();
initializeCustomerSearch();
initializeSaleForm();
