/* DOUK BUSINESS — comportements de l'interface (JavaScript natif) */
(function () {
    'use strict';

    // Menu latéral sur mobile
    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            document.body.classList.toggle('sidebar-open');
        });
    });
    document.querySelectorAll('[data-sidebar-close]').forEach(function (el) {
        el.addEventListener('click', function () {
            document.body.classList.remove('sidebar-open');
        });
    });

    // Menus déroulants
    document.querySelectorAll('[data-dropdown]').forEach(function (dropdown) {
        var toggle = dropdown.querySelector('[data-dropdown-toggle]');
        toggle.addEventListener('click', function (event) {
            event.stopPropagation();
            var open = dropdown.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });
    document.addEventListener('click', function () {
        document.querySelectorAll('[data-dropdown].open').forEach(function (dropdown) {
            dropdown.classList.remove('open');
            dropdown.querySelector('[data-dropdown-toggle]').setAttribute('aria-expanded', 'false');
        });
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            document.body.classList.remove('sidebar-open');
            document.querySelectorAll('[data-dropdown].open').forEach(function (d) { d.classList.remove('open'); });
        }
    });

    // Afficher / masquer le mot de passe
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.getAttribute('data-toggle-password'));
            var visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            button.setAttribute('aria-label', visible ? 'Afficher le mot de passe' : 'Masquer le mot de passe');
        });
    });

    // Confirmation avant les actions sensibles : <form data-confirm="Message ?">
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        });
    });

    // Fiche produit : masque la partie stock pour un service
    var typeSelect = document.querySelector('[data-product-type]');
    if (typeSelect) {
        var toggleStock = function () {
            var isService = typeSelect.value === 'service';
            document.querySelectorAll('[data-stock-only]').forEach(function (el) { el.hidden = isService; });
        };
        typeSelect.addEventListener('change', toggleStock);
        toggleStock();
    }

    // Empêche le double envoi des formulaires
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function () {
            var button = form.querySelector('button[type="submit"][data-loading-text]');
            if (button) {
                button.disabled = true;
                button.textContent = button.getAttribute('data-loading-text');
            }
        });
    });
})();
