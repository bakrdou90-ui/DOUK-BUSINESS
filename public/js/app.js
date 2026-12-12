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
        // « / » : aller à la recherche globale (sauf pendant la saisie dans un champ)
        var target = event.target;
        var typing = target && (target.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName));
        var search = document.querySelector('[data-global-search]');
        if (event.key === '/' && !typing && search && !event.ctrlKey && !event.metaKey && !event.altKey) {
            event.preventDefault();
            search.focus();
            search.select();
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

    // Tableaux en cartes sur mobile : chaque cellule reçoit le titre de sa colonne
    document.querySelectorAll('table.table-stack').forEach(function (table) {
        var labels = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) {
            return th.textContent.replace(/[▲▼]/g, '').trim();
        });
        table.querySelectorAll('tbody tr').forEach(function (row) {
            Array.prototype.forEach.call(row.children, function (cell, i) {
                if (!cell.hasAttribute('data-label') && labels[i] && !cell.hasAttribute('colspan')) {
                    cell.setAttribute('data-label', labels[i]);
                }
            });
        });
    });

    // Listes déroulantes qui relancent la recherche immédiatement (ex. nombre de lignes)
    document.querySelectorAll('[data-autosubmit]').forEach(function (select) {
        select.addEventListener('change', function () { select.form.submit(); });
    });

    // Messages : bouton de fermeture, disparition automatique des confirmations
    document.querySelectorAll('.alert').forEach(function (alert) {
        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'alert-close';
        close.setAttribute('aria-label', 'Fermer le message');
        close.textContent = '×';
        close.addEventListener('click', function () { alert.remove(); });
        alert.appendChild(close);
        if (alert.classList.contains('alert-success')) {
            setTimeout(function () { alert.classList.add('alert-hide'); }, 6000);
            setTimeout(function () { alert.remove(); }, 6600);
        }
    });

    // Nombres saisis à la française : « 12 500,5 » → 12500.5
    function parseNumber(value) {
        var n = parseFloat(String(value || '').replace(/[\s  ]/g, '').replace(',', '.'));
        return isNaN(n) ? 0 : n;
    }

    // Devis / commandes : lignes dynamiques et totaux calculés en direct (le serveur recalcule à l'enregistrement)
    var saleForm = document.querySelector('[data-sale-form]');
    if (saleForm) {
        var decimals = parseInt(saleForm.getAttribute('data-decimals'), 10) || 0;
        var currency = saleForm.getAttribute('data-currency') || '';
        var body = saleForm.querySelector('[data-lines-body]');
        var template = saleForm.querySelector('[data-line-template]');
        var nextIndex = body.querySelectorAll('[data-line]').length;
        var money = function (n) {
            return n.toLocaleString('fr-FR', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }) + ' ' + currency;
        };
        var round2 = function (n) { return Math.round(n * 100) / 100; };

        var recalc = function () {
            var subtotal = 0, tax = 0;
            body.querySelectorAll('[data-line]').forEach(function (row) {
                var qty = parseNumber(row.querySelector('[data-line-quantity]').value);
                var price = parseNumber(row.querySelector('[data-line-price]').value);
                var discount = parseNumber(row.querySelector('[data-line-discount]').value);
                var rate = parseNumber(row.querySelector('[data-line-tax]').value);
                var ht = round2(qty * price * (1 - discount / 100));
                var lineTax = round2(ht * rate / 100);
                subtotal += ht;
                tax += lineTax;
                row.querySelector('[data-line-total]').textContent = money(ht);
            });
            saleForm.querySelector('[data-total="subtotal"]').textContent = money(round2(subtotal));
            saleForm.querySelector('[data-total="tax"]').textContent = money(round2(tax));
            saleForm.querySelector('[data-total="total"]').textContent = money(round2(subtotal + tax));
        };

        // Choix d'un produit : reprend sa désignation, son unité, son prix et sa TVA
        var fillFromProduct = function (select) {
            var option = select.options[select.selectedIndex];
            var row = select.closest('[data-line]');
            if (!option || !option.value) { return; }
            row.querySelector('[data-line-description]').value = option.getAttribute('data-name');
            row.querySelector('[data-line-unit]').value = option.getAttribute('data-unit');
            row.querySelector('[data-line-price]').value = String(option.getAttribute('data-price')).replace('.', ',');
            row.querySelector('[data-line-tax]').value = String(option.getAttribute('data-tax')).replace('.', ',');
            var qty = row.querySelector('[data-line-quantity]');
            if (!qty.value) { qty.value = '1'; }
        };

        body.addEventListener('change', function (event) {
            if (event.target.matches('[data-line-product]')) { fillFromProduct(event.target); }
            recalc();
        });
        body.addEventListener('input', recalc);
        body.addEventListener('click', function (event) {
            var remove = event.target.closest('[data-remove-line]');
            if (!remove) { return; }
            var rows = body.querySelectorAll('[data-line]');
            if (rows.length > 1) {
                remove.closest('[data-line]').remove();
            } else {
                rows[0].querySelectorAll('input').forEach(function (input) { input.value = ''; });
                rows[0].querySelector('select').value = '';
            }
            recalc();
        });
        saleForm.querySelector('[data-add-line]').addEventListener('click', function () {
            var html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
            body.insertAdjacentHTML('beforeend', html);
            var row = body.lastElementChild;
            row.querySelector('[data-line-quantity]').value = '1';
            row.querySelector('[data-line-product]').focus();
            recalc();
        });
        recalc();
    }

    // Livraison : stock disponible du dépôt choisi pour chaque produit
    var deliveryForm = document.querySelector('[data-delivery-form]');
    if (deliveryForm) {
        var stock = JSON.parse(deliveryForm.getAttribute('data-stock') || '{}');
        var warehouseSelect = deliveryForm.querySelector('[data-delivery-warehouse]');
        var showStock = function () {
            deliveryForm.querySelectorAll('[data-available]').forEach(function (cell) {
                var levels = stock[cell.getAttribute('data-available')] || {};
                var qty = levels[warehouseSelect.value] || 0;
                cell.textContent = qty.toLocaleString('fr-FR', { maximumFractionDigits: 3 });
                cell.classList.toggle('stock-low', qty <= 0);
            });
        };
        warehouseSelect.addEventListener('change', showStock);
        showStock();
    }

    // Liste qui recharge la page avec la valeur choisie (ex. client d'un règlement → ses factures)
    document.querySelectorAll('[data-navigate-on-change]').forEach(function (select) {
        select.addEventListener('change', function () {
            var url = new URL(select.getAttribute('data-navigate-on-change'), window.location.origin);
            if (select.value) {
                url.searchParams.set(select.getAttribute('data-param') || 'id', select.value);
            }
            window.location.assign(url.toString());
        });
    });

    // Règlement : le montant suit la somme des imputations saisies
    var amountInput = document.querySelector('[data-payment-amount]');
    var allocationInputs = document.querySelectorAll('[data-allocation]');
    if (amountInput && allocationInputs.length) {
        allocationInputs.forEach(function (input) {
            input.addEventListener('input', function () {
                var sum = 0;
                allocationInputs.forEach(function (other) { sum += parseNumber(other.value); });
                if (sum > 0) {
                    amountInput.value = (Math.round(sum * 100) / 100).toLocaleString('fr-FR', { maximumFractionDigits: 2 }).replace(/\u202f|\u00a0/g, ' ');
                }
            });
        });
    }

    // Écriture comptable manuelle : lignes dynamiques et contrôle de l'équilibre débit / crédit
    var entryForm = document.querySelector('[data-entry-form]');
    if (entryForm) {
        var entryBody = entryForm.querySelector('[data-entry-lines]');
        var entryTemplate = entryForm.querySelector('[data-entry-template]');
        var entryIndex = entryBody.querySelectorAll('[data-entry-line]').length;
        var fmt = function (n) { return n.toLocaleString('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 2 }).replace(/\u202f|\u00a0/g, ' '); };
        var balance = function () {
            var debit = 0, credit = 0;
            entryBody.querySelectorAll('[data-entry-line]').forEach(function (row) {
                debit += parseNumber(row.querySelector('[data-entry-debit]').value);
                credit += parseNumber(row.querySelector('[data-entry-credit]').value);
            });
            debit = Math.round(debit * 100) / 100;
            credit = Math.round(credit * 100) / 100;
            entryForm.querySelector('[data-entry-total="debit"]').textContent = fmt(debit);
            entryForm.querySelector('[data-entry-total="credit"]').textContent = fmt(credit);
            var gap = entryForm.querySelector('[data-entry-gap]');
            var diff = Math.round((debit - credit) * 100) / 100;
            gap.textContent = diff === 0 ? (debit > 0 ? 'Écriture équilibrée ✓' : '') : 'Écart : ' + fmt(Math.abs(diff)) + (diff > 0 ? ' au débit' : ' au crédit');
            gap.className = diff === 0 ? 'amount-in' : 'amount-out';
        };
        entryBody.addEventListener('input', balance);
        entryBody.addEventListener('click', function (event) {
            var remove = event.target.closest('[data-remove-entry-line]');
            if (!remove) { return; }
            if (entryBody.querySelectorAll('[data-entry-line]').length > 2) {
                remove.closest('[data-entry-line]').remove();
            } else {
                remove.closest('[data-entry-line]').querySelectorAll('input, select').forEach(function (el) { el.value = ''; });
            }
            balance();
        });
        entryForm.querySelector('[data-add-entry-line]').addEventListener('click', function () {
            entryBody.insertAdjacentHTML('beforeend', entryTemplate.innerHTML.replace(/__INDEX__/g, String(entryIndex++)));
            entryBody.lastElementChild.querySelector('select').focus();
        });
        balance();
    }

    // Application installable (PWA) : service worker déclaré à côté du manifeste
    var manifest = document.querySelector('link[rel="manifest"]');
    if (manifest && 'serviceWorker' in navigator && window.isSecureContext) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register(new URL('sw.js', manifest.href).toString()).catch(function () { /* navigateur sans prise en charge */ });
        });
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

// Recherche principale : suggestions instantanées pendant la saisie
(function () {
    var form = document.querySelector('.global-search[data-suggest-url]');
    if (!form) { return; }
    var input = form.querySelector('[data-global-search]');
    var panel = form.querySelector('.global-search-panel');
    var timer = null;
    var controller = null;
    var active = -1;

    function links() { return Array.prototype.slice.call(panel.querySelectorAll('a')); }

    function close() {
        panel.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        active = -1;
    }

    function highlight(index) {
        var items = links();
        if (!items.length) { return; }
        active = (index + items.length) % items.length;
        items.forEach(function (a, i) { a.classList.toggle('active', i === active); a.setAttribute('aria-selected', i === active ? 'true' : 'false'); });
        items[active].scrollIntoView({ block: 'nearest' });
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text) { node.textContent = text; }
        return node;
    }

    function render(data) {
        panel.textContent = '';
        active = -1;
        if (!data.groups.length) {
            panel.appendChild(el('p', 'global-search-empty', 'Aucun résultat pour « ' + data.term + ' »'));
        }
        data.groups.forEach(function (group) {
            panel.appendChild(el('div', 'global-search-group', group.label));
            group.items.forEach(function (item) {
                var a = el('a', 'global-search-item');
                a.href = item.url;
                a.setAttribute('role', 'option');
                a.appendChild(el('strong', null, item.title));
                a.appendChild(el('small', null, item.subtitle));
                panel.appendChild(a);
            });
        });
        var all = el('a', 'global-search-all', 'Voir tous les résultats →');
        all.href = data.all_url;
        all.setAttribute('role', 'option');
        panel.appendChild(all);
        panel.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    }

    function load() {
        var term = input.value.trim();
        if (term.length < 2) { close(); return; }
        if (controller) { controller.abort(); }
        controller = window.AbortController ? new AbortController() : null;
        fetch(form.getAttribute('data-suggest-url') + '?q=' + encodeURIComponent(term), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            signal: controller ? controller.signal : undefined
        }).then(function (r) { return r.ok ? r.json() : null; })
          .then(function (data) { if (data && input.value.trim() === data.term) { render(data); } })
          .catch(function () {});
    }

    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(load, 200);
    });
    input.addEventListener('focus', function () { if (panel.childNodes.length && input.value.trim().length >= 2) { panel.hidden = false; input.setAttribute('aria-expanded', 'true'); } });
    input.addEventListener('keydown', function (event) {
        if (panel.hidden) { return; }
        if (event.key === 'ArrowDown') { event.preventDefault(); highlight(active + 1); }
        else if (event.key === 'ArrowUp') { event.preventDefault(); highlight(active - 1); }
        else if (event.key === 'Enter' && active >= 0) { event.preventDefault(); window.location.href = links()[active].href; }
        else if (event.key === 'Escape') { close(); }
    });
    document.addEventListener('click', function (event) { if (!form.contains(event.target)) { close(); } });
})();
