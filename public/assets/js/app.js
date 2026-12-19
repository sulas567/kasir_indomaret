/* WEB KASIR INDOMARET - INTERAKSI NAVIGASI DAN MODAL */
'use strict';

(() => {
    const sidebar = document.getElementById('appSidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');
    const mobileBreakpoint = 850;
    const preferenceKey = 'wki-sidebar-collapsed';

    // Letakkan semua modal langsung di bawah <body>. Dengan begitu seluruh .app-shell
    // (header, sidebar, dan konten) dapat diburamkan tanpa memburamkan dialognya.
    document.querySelectorAll('.md-modal').forEach((modal) => {
        if (modal.parentElement !== document.body) document.body.appendChild(modal);
    });

    const readCollapsedPreference = () => {
        try {
            return window.localStorage.getItem(preferenceKey) === '1';
        } catch (error) {
            return false;
        }
    };

    const saveCollapsedPreference = (collapsed) => {
        try {
            window.localStorage.setItem(preferenceKey, collapsed ? '1' : '0');
        } catch (error) {
            // Penyimpanan preferensi tidak wajib untuk fungsi navigasi.
        }
    };

    const isMobile = () => window.innerWidth <= mobileBreakpoint;

    const syncToggleAccessibility = () => {
        if (!sidebarToggle) return;

        if (isMobile()) {
            const isOpen = document.body.classList.contains('sidebar-open');
            sidebarToggle.setAttribute('aria-expanded', String(isOpen));
            sidebarToggle.setAttribute('aria-label', isOpen ? 'Tutup menu' : 'Buka menu');
            sidebarToggle.title = isOpen ? 'Tutup menu' : 'Buka menu';
        } else {
            const isCollapsed = document.body.classList.contains('sidebar-collapsed');
            sidebarToggle.setAttribute('aria-expanded', String(!isCollapsed));
            sidebarToggle.setAttribute('aria-label', isCollapsed ? 'Perluas navigasi' : 'Ciutkan navigasi');
            sidebarToggle.title = isCollapsed ? 'Perluas navigasi' : 'Ciutkan navigasi';
        }
    };

    const closeMobileSidebar = () => {
        document.body.classList.remove('sidebar-open');
        syncToggleAccessibility();
    };

    if (sidebar && sidebarToggle) {
        // Pulihkan status ciut sebelum tampilan interaktif dipakai.
        // Kelas sementara di <html> mencegah sidebar melebar sesaat saat halaman berpindah.
        const pendingCollapse = document.documentElement.classList.contains('sidebar-collapsed-pending');

        if (!isMobile() && (readCollapsedPreference() || pendingCollapse)) {
            document.body.classList.add('sidebar-collapsed');
        }

        document.documentElement.classList.remove('sidebar-collapsed-pending');
        syncToggleAccessibility();

        sidebarToggle.addEventListener('click', () => {
            if (isMobile()) {
                document.body.classList.toggle('sidebar-open');
            } else {
                const collapsed = document.body.classList.toggle('sidebar-collapsed');
                saveCollapsedPreference(collapsed);
            }

            syncToggleAccessibility();
        });

        if (sidebarBackdrop) {
            sidebarBackdrop.addEventListener('click', closeMobileSidebar);
        }

        sidebar.querySelectorAll('a.nav-link').forEach((link) => {
            link.addEventListener('click', () => {
                if (isMobile()) {
                    closeMobileSidebar();
                    return;
                }

                // Pada desktop, navigasi tidak pernah membuka sidebar secara otomatis.
                // Status ciut tetap disimpan saat pengguna berpindah menu.
                if (document.body.classList.contains('sidebar-collapsed')) {
                    saveCollapsedPreference(true);
                }
            });
        });

        window.addEventListener('resize', () => {
            if (isMobile()) {
                document.body.classList.remove('sidebar-collapsed');
            } else {
                document.body.classList.remove('sidebar-open');
                if (readCollapsedPreference()) {
                    document.body.classList.add('sidebar-collapsed');
                }
            }

            syncToggleAccessibility();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && isMobile()) {
                closeMobileSidebar();
            }
        });
    }

    // Modal pop-up tanpa library atau CDN eksternal.
    let activeModal = null;
    let lastFocusedElement = null;
    let closeTimer = null;
    let closingModal = null;

    const getFocusableElements = (container) => Array.from(
        container.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )
    ).filter((element) => element.getAttribute('aria-hidden') !== 'true');

    const openModal = (modal) => {
        if (!modal) return;

        if (closeTimer) {
            window.clearTimeout(closeTimer);
            closeTimer = null;
            if (closingModal) closingModal.classList.remove('is-open', 'is-closing');
            closingModal = null;
        }

        if (activeModal && activeModal !== modal) {
            closeModal(activeModal, false);
        }

        lastFocusedElement = document.activeElement;
        activeModal = modal;
        const modalForm = modal.querySelector('form.md-modal-form');
        if (modalForm && !modalForm.dataset.initialState) {
            modalForm.dataset.initialState = serializeForm(modalForm);
        }
        modal.classList.remove('is-closing');
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');

        const dialog = modal.querySelector('[role="dialog"]');
        const focusTarget = dialog ? (dialog.querySelector('input:not([readonly]), button, select, textarea') || dialog) : modal;

        window.requestAnimationFrame(() => {
            if (focusTarget && typeof focusTarget.focus === 'function') {
                focusTarget.focus({ preventScroll: true });
            }
        });
    };

    const closeModal = (modal = activeModal, restoreFocus = true) => {
        if (!modal || !modal.classList.contains('is-open')) return;

        modal.classList.add('is-closing');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
        activeModal = null;

        closingModal = modal;
        closeTimer = window.setTimeout(() => {
            modal.classList.remove('is-open', 'is-closing');
            closeTimer = null;
            closingModal = null;
        }, 190);

        if (restoreFocus && lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
            lastFocusedElement.focus({ preventScroll: true });
        }
    };

    const prepareBranchEdit = (trigger) => {
        const modal = document.getElementById('branchEditModal');
        if (!modal || !trigger) return;

        const form = modal.querySelector('[data-branch-edit-form]');
        if (!form) return;
        delete form.dataset.initialState;

        const code = trigger.dataset.code || '';
        const actionBase = form.dataset.actionBase || '';
        form.action = `${actionBase}/${encodeURIComponent(code)}`;

        const fields = {
            '[data-edit-code-field]': code,
            '[data-edit-name-field]': trigger.dataset.name || '',
            '[data-edit-jalan-field]': trigger.dataset.jalan || '',
            '[data-edit-kecamatan-field]': trigger.dataset.kecamatan || '',
            '[data-edit-kota-field]': trigger.dataset.kota || '',
            '[data-edit-kode-pos-field]': trigger.dataset.kodePos || '',
            '[data-edit-telepon-field]': trigger.dataset.telepon || ''
        };

        Object.entries(fields).forEach(([selector, value]) => {
            const field = modal.querySelector(selector);
            if (field) field.value = value;
        });
    };

    const prepareBranchStatus = (trigger) => {
        const modal = document.getElementById('branchStatusModal');
        if (!modal || !trigger) return;

        const form = modal.querySelector('[data-status-form]');
        const message = modal.querySelector('[data-status-message]');
        const submit = modal.querySelector('[data-status-submit]');
        const code = trigger.dataset.code || '';
        const name = trigger.dataset.name || 'cabang ini';
        const currentStatus = trigger.dataset.currentStatus || 'aktif';
        const nextStatus = currentStatus === 'aktif' ? 'nonaktif' : 'aktif';

        if (form) {
            form.action = `${form.dataset.actionBase}/${encodeURIComponent(code)}`;
        }

        if (message) {
            message.textContent = nextStatus === 'nonaktif'
                ? `Apakah kamu yakin ingin menonaktifkan cabang ${name}? Cabang tidak akan dihapus dan masih dapat diaktifkan kembali.`
                : `Apakah kamu yakin ingin mengaktifkan kembali cabang ${name}?`;
        }

        if (submit) {
            submit.textContent = nextStatus === 'nonaktif' ? 'Nonaktifkan Cabang' : 'Aktifkan Cabang';
            submit.classList.toggle('md-button-danger', nextStatus === 'nonaktif');
            submit.classList.toggle('md-button-primary', nextStatus === 'aktif');
        }
    };

    const syncUserBranchField = (modal) => {
        if (!modal) return;

        const roleField = modal.querySelector('[data-user-role-field]');
        const branchWrap = modal.querySelector('[data-user-branch-wrap]');
        const branchField = modal.querySelector('[data-user-branch-field]');
        const isCashier = roleField && roleField.value === 'kasir';

        if (branchWrap) branchWrap.hidden = !isCashier;
        if (branchField) {
            branchField.required = Boolean(isCashier);
            if (!isCashier) branchField.value = '';
        }
    };

    const prepareUserEdit = (trigger) => {
        const modal = document.getElementById('userEditModal');
        if (!modal || !trigger) return;

        const form = modal.querySelector('[data-user-edit-form]');
        if (!form) return;
        delete form.dataset.initialState;

        const userId = trigger.dataset.id || '';
        const actionBase = form.dataset.actionBase || '';
        form.action = `${actionBase}/${encodeURIComponent(userId)}`;

        const fields = {
            '[data-user-edit-code]': trigger.dataset.code || '',
            '[data-user-edit-name]': trigger.dataset.name || '',
            '[data-user-edit-username]': trigger.dataset.username || '',
            '[data-user-edit-role]': trigger.dataset.role || 'kasir',
            '[data-user-edit-branch]': trigger.dataset.branch || ''
        };

        Object.entries(fields).forEach(([selector, value]) => {
            const field = modal.querySelector(selector);
            if (field) field.value = value;
        });

        const roleField = modal.querySelector('[data-user-edit-role]');
        if (roleField) roleField.disabled = trigger.dataset.self === 'true';

        const passwordField = modal.querySelector('#editUserPassword');
        const confirmField = modal.querySelector('#editUserPasswordConfirm');
        if (passwordField) passwordField.value = '';
        if (confirmField) confirmField.value = '';

        syncUserBranchField(modal);
    };

    const prepareCategoryEdit = (trigger) => {
        const modal = document.getElementById('categoryEditModal');
        if (!modal || !trigger) return;
        const form = modal.querySelector('[data-category-edit-form]');
        if (!form) return;
        delete form.dataset.initialState;
        const actionBase = form.dataset.actionBase || '';
        form.action = `${actionBase}/${encodeURIComponent(trigger.dataset.id || '')}`;
        const name = modal.querySelector('[data-edit-category-name]');
        const description = modal.querySelector('[data-edit-category-description]');
        if (name) name.value = trigger.dataset.name || '';
        if (description) description.value = trigger.dataset.description || '';
    };

    const prepareProductEdit = (trigger) => {
        const modal = document.getElementById('productEditModal');
        if (!modal || !trigger) return;
        const form = modal.querySelector('[data-product-edit-form]');
        if (!form) return;
        delete form.dataset.initialState;
        form.action = `${form.dataset.actionBase}/${encodeURIComponent(trigger.dataset.code || '')}`;
        const fields = {
            '[data-edit-product-name]': trigger.dataset.name || '',
            '[data-edit-product-category]': trigger.dataset.category || '',
            '[data-edit-product-barcode]': trigger.dataset.barcode || '',
            '[data-edit-product-cost]': trigger.dataset.cost || '',
            '[data-edit-product-price]': trigger.dataset.price || '',
            '[data-edit-product-unit]': trigger.dataset.unit || 'pcs'
        };
        Object.entries(fields).forEach(([selector, value]) => {
            const field = modal.querySelector(selector);
            if (field) field.value = value;
        });
        const priceField = modal.querySelector('[data-edit-product-price]');
        if (priceField) formatRupiahInput(priceField);
    };

    const prepareProductStatus = (trigger) => {
        const modal = document.getElementById('productStatusModal');
        if (!modal || !trigger) return;
        const form = modal.querySelector('[data-product-status-form]');
        const message = modal.querySelector('[data-product-status-message]');
        const submit = modal.querySelector('[data-product-status-submit]');
        const code = trigger.dataset.code || '';
        const name = trigger.dataset.name || 'produk ini';
        const active = trigger.dataset.status === 'aktif';
        if (form) form.action = `${form.dataset.actionBase}/${encodeURIComponent(code)}`;
        if (message) message.textContent = active
            ? `Nonaktifkan ${name}? Produk tidak akan dapat dipilih pada transaksi baru, tetapi riwayat stok dan transaksi tetap tersimpan.`
            : `Aktifkan kembali ${name}? Produk dapat digunakan kembali pada transaksi baru.`;
        if (submit) submit.textContent = active ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan';
    };

    const prepareCategoryDelete = (trigger) => {
        const modal = document.getElementById('categoryDeleteModal');
        if (!modal || !trigger) return;
        const form = modal.querySelector('[data-category-delete-form]');
        const message = modal.querySelector('[data-category-delete-message]');
        const submit = modal.querySelector('[data-category-delete-submit]');
        if (form) form.action = `${form.dataset.actionBase}/${encodeURIComponent(trigger.dataset.id || '')}`;
        if (message) message.textContent = `Kategori “${trigger.dataset.name || 'ini'}” akan dihapus permanen. Tindakan ini hanya dapat dilakukan jika kategori belum digunakan oleh produk.`;
        if (submit) submit.textContent = 'Ya, Hapus Kategori';
    };

    const prepareUserStatus = (trigger) => {
        const modal = document.getElementById('userStatusModal');
        if (!modal || !trigger) return;

        const form = modal.querySelector('[data-user-status-form]');
        const message = modal.querySelector('[data-user-status-message]');
        const submit = modal.querySelector('[data-user-status-submit]');
        const userId = trigger.dataset.id || '';
        const name = trigger.dataset.name || 'pengguna ini';
        const role = trigger.dataset.role || 'pengguna';
        const currentStatus = trigger.dataset.currentStatus || 'aktif';
        const nextStatus = currentStatus === 'aktif' ? 'nonaktif' : 'aktif';

        if (form) {
            form.action = `${form.dataset.actionBase}/${encodeURIComponent(userId)}`;
        }

        if (message) {
            message.textContent = nextStatus === 'nonaktif'
                ? `Nonaktifkan akun ${name} (${role})? Pengguna tidak dapat login, tetapi riwayat dan data akun tetap disimpan.`
                : `Aktifkan kembali akun ${name} (${role})?`;
        }

        if (submit) {
            submit.textContent = nextStatus === 'nonaktif' ? 'Nonaktifkan Akun' : 'Aktifkan Akun';
            submit.classList.toggle('md-button-danger', nextStatus === 'nonaktif');
            submit.classList.toggle('md-button-primary', nextStatus === 'aktif');
        }
    };

    // Draft formulir disimpan per halaman dan modal di sessionStorage.
    // Field password, hidden/CSRF, file, dan tombol tidak pernah disimpan.
    const draftKey = (modal) => `wki-form-draft:${window.location.pathname}:${modal.id}`;

    const serializableControls = (form) => Array.from(form.elements).filter((field) => {
        if (!field.name || field.disabled) return false;
        const type = (field.type || '').toLowerCase();
        return !['password', 'hidden', 'file', 'submit', 'button', 'reset', 'image'].includes(type);
    });

    const serializeForm = (form) => JSON.stringify(serializableControls(form).map((field) => ({
        name: field.name,
        type: (field.type || '').toLowerCase(),
        value: field.type === 'checkbox' || field.type === 'radio'
            ? Boolean(field.checked)
            : (field.multiple ? Array.from(field.selectedOptions).map((option) => option.value) : field.value)
    })));

    const isFormDirty = (modal) => {
        const form = modal?.querySelector('form.md-modal-form');
        if (!form) return false;
        if (!form.dataset.initialState) form.dataset.initialState = serializeForm(form);
        return serializeForm(form) !== form.dataset.initialState;
    };

    const findDirtyModal = () => Array.from(document.querySelectorAll('.md-modal'))
        .find((modal) => modal.id !== 'navigationDecisionModal'
            && modal.id !== 'draftRestoreModal'
            && isFormDirty(modal));

    const saveModalDraft = (modal) => {
        const form = modal?.querySelector('form.md-modal-form');
        if (!form) return false;
        const values = serializableControls(form).map((field) => ({
            name: field.name,
            type: (field.type || '').toLowerCase(),
            value: field.type === 'checkbox' || field.type === 'radio'
                ? Boolean(field.checked)
                : (field.multiple ? Array.from(field.selectedOptions).map((option) => option.value) : field.value)
        }));
        try {
            window.sessionStorage.setItem(draftKey(modal), JSON.stringify({
                modalId: modal.id,
                title: modal.querySelector('[role="dialog"] h2')?.textContent?.trim() || 'Formulir',
                savedAt: Date.now(),
                values
            }));
            return true;
        } catch (error) {
            window.alert('Draft tidak dapat disimpan pada sesi browser ini. Silakan tetap mengisi atau salin data penting terlebih dahulu.');
            return false;
        }
    };

    const removeModalDraft = (modal) => {
        if (!modal) return;
        try { window.sessionStorage.removeItem(draftKey(modal)); } catch (error) { /* storage opsional */ }
    };

    const restoreModalDraft = (modal, draft) => {
        const form = modal?.querySelector('form.md-modal-form');
        if (!form || !Array.isArray(draft?.values)) return false;

        draft.values.forEach((item) => {
            const controls = Array.from(form.elements).filter((field) => field.name === item.name);
            controls.forEach((field) => {
                if (field.disabled || field.type === 'password' || field.type === 'hidden') return;
                if (field.type === 'checkbox' || field.type === 'radio') {
                    field.checked = Boolean(item.value);
                } else if (field.multiple && Array.isArray(item.value)) {
                    Array.from(field.options).forEach((option) => { option.selected = item.value.includes(option.value); });
                } else {
                    field.value = item.value ?? '';
                }
            });
        });

        syncUserBranchField(modal);
        form.dataset.initialState = serializeForm(form);
        return true;
    };

    const makeDecisionModal = (id, heading, description, buttons) => {
        const modal = document.createElement('div');
        modal.className = 'md-modal';
        modal.id = id;
        modal.setAttribute('aria-hidden', 'true');
        const buttonMarkup = buttons.map((button) =>
            `<button class="md-button ${button.className}" type="button" data-decision="${button.value}">${button.label}</button>`
        ).join('');
        modal.innerHTML = `
            <section class="md-modal-dialog md-modal-dialog-compact md-navigation-dialog" role="dialog" aria-modal="true" aria-labelledby="${id}Title" tabindex="-1">
                <header class="md-modal-header"><div><span class="md-kicker">KONFIRMASI NAVIGASI</span><h2 id="${id}Title">${heading}</h2><p>${description}</p></div></header>
                <footer class="md-modal-footer md-navigation-dialog-actions">${buttonMarkup}</footer>
            </section>`;
        document.body.appendChild(modal);
        return modal;
    };

    const navigationDecisionModal = makeDecisionModal(
        'navigationDecisionModal',
        'Perubahan belum disimpan',
        'Formulir ini memiliki perubahan. Pilih tindakan sebelum berpindah halaman.',
        [
            { value: 'stay', label: 'Tetap Mengisi', className: 'md-button-light' },
            { value: 'draft', label: 'Simpan Draft & Lanjut', className: 'md-button-primary' },
            { value: 'discard', label: 'Buang & Lanjut', className: 'md-button-danger-light' }
        ]
    );

    const draftRestoreModal = makeDecisionModal(
        'draftRestoreModal',
        'Draft ditemukan',
        'Ada formulir yang sebelumnya disimpan sementara. Kamu dapat melanjutkannya atau menghapus draft.',
        [
            { value: 'resume', label: 'Lanjutkan Draft', className: 'md-button-primary' },
            { value: 'delete', label: 'Hapus Draft', className: 'md-button-light' }
        ]
    );

    let pendingNavigation = null;
    let pendingDraftRestore = null;

    document.addEventListener('click', (event) => {
        const decisionButton = event.target instanceof Element ? event.target.closest('[data-decision]') : null;
        if (!decisionButton) return;

        const decision = decisionButton.dataset.decision;
        if (navigationDecisionModal.classList.contains('is-open') && pendingNavigation) {
            const pending = pendingNavigation;
            pendingNavigation = null;
            closeModal(navigationDecisionModal, false);

            if (decision === 'stay') {
                openModal(pending.modal);
                return;
            }

            if (decision === 'draft') {
                if (!saveModalDraft(pending.modal)) {
                    openModal(pending.modal);
                    return;
                }
            } else if (decision === 'discard') {
                removeModalDraft(pending.modal);
            }

            window.location.assign(pending.href);
            return;
        }

        if (draftRestoreModal.classList.contains('is-open') && pendingDraftRestore) {
            const pending = pendingDraftRestore;
            pendingDraftRestore = null;
            closeModal(draftRestoreModal, false);

            if (decision === 'resume') {
                if (restoreModalDraft(pending.modal, pending.draft)) openModal(pending.modal);
            } else {
                removeModalDraft(pending.modal);
            }
        }
    });

    // Tahan navigasi internal hanya jika ada formulir modal yang benar-benar berubah.
    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const link = event.target.closest('a[href]');
        if (!link || link.target === '_blank' || link.hasAttribute('download')) return;
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        let destination;
        try { destination = new URL(link.href, window.location.href); } catch (error) { return; }
        if (destination.origin !== window.location.origin) return;
        if (destination.pathname === window.location.pathname && destination.search === window.location.search && destination.hash) return;

        const dirtyModal = findDirtyModal();
        if (!dirtyModal) return;

        event.preventDefault();
        event.stopImmediatePropagation();
        pendingNavigation = { href: destination.href, modal: dirtyModal };
        if (activeModal === dirtyModal) closeModal(dirtyModal, false);
        openModal(navigationDecisionModal);
    }, true);

    // Saat halaman asal dibuka kembali, tawarkan pemulihan draft tanpa membuka form otomatis.
    const offerDraftRestore = () => {
        if (document.querySelector('.md-modal[data-auto-open="true"]')) return;
        const candidates = Array.from(document.querySelectorAll('.md-modal'))
            .filter((modal) => modal.id !== navigationDecisionModal.id && modal.id !== draftRestoreModal.id);

        for (const modal of candidates) {
            let raw = null;
            try { raw = window.sessionStorage.getItem(draftKey(modal)); } catch (error) { return; }
            if (!raw) continue;
            try {
                const draft = JSON.parse(raw);
                if (!draft || draft.modalId !== modal.id || !Array.isArray(draft.values)) continue;
                pendingDraftRestore = { modal, draft };
                const description = draftRestoreModal.querySelector('.md-modal-header p');
                if (description) description.textContent = `Draft “${draft.title || 'Formulir'}” ditemukan. Lanjutkan pengisian atau hapus draft ini.`;
                openModal(draftRestoreModal);
                return;
            } catch (error) {
                removeModalDraft(modal);
            }
        }
    };

    document.addEventListener('change', (event) => {
        if (!(event.target instanceof Element)) return;
        const roleField = event.target.closest('[data-user-role-field]');
        if (roleField) syncUserBranchField(roleField.closest('.md-modal'));
    });

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;

        const editTrigger = event.target.closest('[data-edit-branch]');
        const statusTrigger = event.target.closest('[data-status-branch]');
        const editUserTrigger = event.target.closest('[data-edit-user]');
        const statusUserTrigger = event.target.closest('[data-status-user]');
        const editCategoryTrigger = event.target.closest('[data-edit-category]');
        const deleteCategoryTrigger = event.target.closest('[data-delete-category]');
        const editProductTrigger = event.target.closest('[data-edit-product]');
        const productStatusTrigger = event.target.closest('[data-product-status]');
        const openTrigger = event.target.closest('[data-modal-open]');
        const closeTrigger = event.target.closest('[data-modal-close]');

        if (editTrigger) prepareBranchEdit(editTrigger);
        if (statusTrigger) prepareBranchStatus(statusTrigger);
        if (editUserTrigger) prepareUserEdit(editUserTrigger);
        if (statusUserTrigger) prepareUserStatus(statusUserTrigger);
        if (editCategoryTrigger) prepareCategoryEdit(editCategoryTrigger);
        if (deleteCategoryTrigger) prepareCategoryDelete(deleteCategoryTrigger);
        if (editProductTrigger) prepareProductEdit(editProductTrigger);
        if (productStatusTrigger) prepareProductStatus(productStatusTrigger);

        if (openTrigger) {
            const modalId = openTrigger.dataset.modalOpen;
            const modal = document.getElementById(modalId);
            if (modal) {
                syncUserBranchField(modal);
                openModal(modal);
            }
            return;
        }

        if (closeTrigger) {
            closeModal(closeTrigger.closest('.md-modal'));
        }
    });

    document.querySelectorAll('.md-modal').forEach((modal) => {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal(modal);
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (!activeModal) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            closeModal(activeModal);
            return;
        }

        if (event.key === 'Tab') {
            const dialog = activeModal.querySelector('[role="dialog"]');
            const focusable = dialog ? getFocusableElements(dialog) : [];
            if (focusable.length === 0) {
                event.preventDefault();
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });


    // Format nominal Rupiah dengan pemisah ribuan titik pada form produk.
    const rupiahDigits = (value) => String(value || '').replace(/\D/g, '');
    const formatRupiahInput = (field) => {
        const digits = rupiahDigits(field.value);
        field.value = digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    };
    document.querySelectorAll('[data-rupiah-input]').forEach(formatRupiahInput);
    document.addEventListener('input', (event) => {
        if (event.target instanceof HTMLInputElement && event.target.matches('[data-rupiah-input]')) {
            const field = event.target;
            const cursorAtEnd = field.selectionStart === field.value.length;
            formatRupiahInput(field);
            if (cursorAtEnd) field.setSelectionRange(field.value.length, field.value.length);
        }
    });
    // Kirim angka murni ke server; controller juga menormalisasi sebagai pengaman.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        form.querySelectorAll('[data-rupiah-input]').forEach((field) => {
            field.value = rupiahDigits(field.value);
        });
    }, true);

    // Beri umpan balik saat form modal dikirim dan cegah klik ganda.
    document.querySelectorAll('.md-modal-form, [data-status-form], [data-user-status-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const submitButton = form.querySelector('button[type="submit"]');
            if (!submitButton || !form.checkValidity()) return;

            const owningModal = form.closest('.md-modal');
            if (owningModal) removeModalDraft(owningModal);
            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
            submitButton.dataset.originalText = submitButton.textContent.trim();
            submitButton.innerHTML = '<span class="md-submit-spinner" aria-hidden="true"></span>Menyimpan...';
        });
    });

    // Buka kembali modal otomatis saat validasi server gagal.
    document.querySelectorAll('.md-modal[data-auto-open="true"]').forEach((modal) => {
        syncUserBranchField(modal);
        openModal(modal);
    });

    if (!activeModal) offerDraftRestore();
})();
