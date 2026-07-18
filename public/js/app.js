/**
 * app.js - Lógica de Cliente: jQuery + Handlebars.js
 *
 * CRUD completo con:
 *  - Validaciones REGEX en tiempo real (mismo patrón que servidor)
 *  - Feedback visual inmediato (is-valid / is-invalid)
 *  - Búsqueda AJAX isomórfica
 *  - Toasts de notificación
 *  - Sin recarga de página en ninguna operación
 */

(function ($) {
    'use strict';

    const BASE = window.APP_CONFIG?.baseUrl ?? '';

    // ── Patrones REGEX (idénticos al servidor) ─────────────────────────────
    const RX_NOMBRE   = /^[\p{L}\s\-']{2,80}$/u;
    const RX_EMAIL    = /^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$/;
    const RX_PASSWORD = /^(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}$/;

    // ── Handlebars Template ────────────────────────────────────────────────
    let compiledCard = null;
    let searchTimer  = null;

    function initTemplate() {
        const src = $('#tpl-user-card').html();
        if (!src) return;

        Handlebars.registerHelper('ifEqual', function (a, b, opts) {
            return a === b ? opts.fn(this) : opts.inverse(this);
        });

        compiledCard = Handlebars.compile(src);
    }

    function renderCard(user) {
        if (!compiledCard) return '';
        // Agregar inicial del nombre si no viene del servidor
        if (!user.initial) {
            user.initial = (user.nombre || '?').charAt(0).toUpperCase();
        }
        return compiledCard(user);
    }

    // ── Init ───────────────────────────────────────────────────────────────
    $(function () {
        initTemplate();
        initSearch();
        initCreateModal();
        initEditButtons();
        initToggleStatus();
        initDeleteModal();
        initPasswordToggle();
        initStrengthMeter();
        initLiveValidation();
        updateStats();  // actualiza contadores con datos SSR iniciales
    });

    // ── Búsqueda AJAX ──────────────────────────────────────────────────────
    function initSearch() {
        const $input = $('#user-search');
        const $clear = $('#btn-clear-search, #btn-clear-from-empty');
        const $icon  = $('#search-icon');

        $input.on('keyup input', function () {
            clearTimeout(searchTimer);
            $icon.removeClass('bi-search').addClass('bi-hourglass-split text-primary');

            searchTimer = setTimeout(function () {
                fetchUsers($input.val().trim());
            }, 380);
        });

        $clear.on('click', function () {
            $input.val('').trigger('input');
            $input.focus();
        });
    }

    function fetchUsers(q) {
        const $grid   = $('#users-grid');
        const $empty  = $('#empty-state');
        const $status = $('#search-status');
        const $icon   = $('#search-icon');

        $.ajax({
            url: BASE + '/api/users',
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            data: { q },
            success(res) {
                $icon.attr('class', 'bi bi-search am-search-box__icon');

                if (!res.success) {
                    $status.html(danger('Error: ' + esc(res.error)));
                    return;
                }

                updateStatsFromData(res.stats);
                $('#users-count').text(res.count);

                if (res.users.length === 0) {
                    $grid.empty();
                    $empty.fadeIn(180);
                    $status.html('<span class="text-warning"><i class="bi bi-info-circle me-1"></i>Sin resultados para "' + esc(q) + '"</span>');
                } else {
                    $empty.hide();
                    const html = res.users.map(renderCard).join('');
                    $grid.fadeOut(120, function () {
                        $(this).html(html).fadeIn(180);
                        attachCardEvents();
                    });
                    $status.html(q
                        ? '<span class="text-success"><i class="bi bi-check-circle me-1"></i>' + res.count + ' resultado(s) para "' + esc(q) + '"</span>'
                        : ''
                    );
                }
            },
            error(xhr) {
                $icon.attr('class', 'bi bi-search am-search-box__icon');
                $status.html(danger('Error de red: ' + (xhr.statusText || 'desconocido')));
            }
        });
    }

    // ── Modal CREAR ────────────────────────────────────────────────────────
    function initCreateModal() {
        $('#btn-create-user').on('click', function () {
            resetForm();
            $('#modal-user-title-text').text('Nuevo Usuario');
            $('#user-id').val('');
            $('#password-optional').hide();
            openModal('modal-user');
        });

        $('#btn-modal-user-close, #btn-modal-user-cancel').on('click', function () {
            closeModal('modal-user');
        });

        $('#btn-modal-user-save').on('click', saveUser);
    }

    function saveUser() {
        if (!validateForm()) return;

        const id       = $('#user-id').val();
        const isCreate = id === '';
        const payload  = {
            nombre:   $('#u-nombre').val().trim(),
            email:    $('#u-email').val().trim(),
            password: $('#u-password').val(),
            rol_id:   parseInt($('#u-rol').val(), 10),
        };

        const $btn      = $('#btn-modal-user-save');
        const $text     = $btn.find('.btn-text');
        const $loading  = $btn.find('.btn-loading');

        $btn.prop('disabled', true);
        $text.hide(); $loading.show();

        const url    = isCreate ? BASE + '/api/users' : BASE + '/api/users/' + id;
        const method = isCreate ? 'POST' : 'PUT';

        $.ajax({
            url,
            method,
            contentType: 'application/json',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-HTTP-Method-Override': isCreate ? 'POST' : 'PUT',
            },
            data: JSON.stringify(payload),
            success(res) {
                if (!res.success) {
                    if (res.errors) {
                        showFieldErrors(res.errors);
                    } else {
                        showGlobalError('modal-user', res.error || 'Error desconocido');
                    }
                    return;
                }

                closeModal('modal-user');
                toast('success', isCreate
                    ? 'Usuario <strong>' + esc(res.user.nombre) + '</strong> creado correctamente.'
                    : 'Usuario actualizado correctamente.'
                );

                // Actualizar o añadir tarjeta al grid
                if (isCreate) {
                    const $grid  = $('#users-grid');
                    const newHtml = renderCard(res.user);
                    $grid.prepend($(newHtml).hide().fadeIn(300));
                    attachCardEvents();
                } else {
                    // Reemplazar tarjeta existente
                    const $existing = $('.am-user-card[data-user-id="' + id + '"]');
                    const newHtml   = $(renderCard(res.user));
                    $existing.replaceWith(newHtml);
                    attachCardEvents();
                }

                updateStatsFromData(res.stats);
                $('#users-count').text(res.stats.total);
            },
            error(xhr) {
                const json = xhr.responseJSON;
                if (json?.errors) {
                    showFieldErrors(json.errors);
                } else {
                    showGlobalError('modal-user', json?.error || 'Error del servidor (' + xhr.status + ')');
                }
            },
            complete() {
                $btn.prop('disabled', false);
                $text.show(); $loading.hide();
            }
        });
    }

    // ── Botones de editar (delegados, para cards recién creadas) ──────────
    function initEditButtons() {
        $(document).on('click', '.btn-edit-user', function () {
            const id = $(this).data('id');
            loadUserForEdit(id);
        });
    }

    function loadUserForEdit(id) {
        $.ajax({
            url: BASE + '/api/users/' + id,
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success(res) {
                if (!res.success) { toast('danger', res.error); return; }

                const u = res.user;
                resetForm();
                $('#user-id').val(u.id);
                $('#u-nombre').val(u.nombre);
                $('#u-email').val(u.email);
                $('#u-password').val('');
                $('#u-rol').val(u.rol_id);
                $('#modal-user-title-text').text('Editar Usuario');
                $('#password-optional').show();
                openModal('modal-user');
            },
            error() { toast('danger', 'No se pudo cargar el usuario.'); }
        });
    }

    // ── Toggle Activo/Inactivo ─────────────────────────────────────────────
    function initToggleStatus() {
        $(document).on('click', '.btn-toggle-user', function () {
            const $btn = $(this);
            const id   = $btn.data('id');
            $btn.prop('disabled', true);

            $.ajax({
                url: BASE + '/api/users/' + id + '/status',
                method: 'PUT',
                contentType: 'application/json',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-HTTP-Method-Override': 'PUT',
                },
                data: JSON.stringify({}),
                success(res) {
                    if (!res.success) { toast('danger', res.error); return; }

                    toast('info', res.message);
                    // Refrescar la tarjeta recargando la búsqueda actual
                    fetchUsers($('#user-search').val().trim());
                    updateStatsFromData(res.stats);
                },
                error(xhr) {
                    const json = xhr.responseJSON;
                    toast('danger', json?.error || 'Error al cambiar el estado.');
                },
                complete() { $btn.prop('disabled', false); }
            });
        });
    }

    // ── Modal ELIMINAR ─────────────────────────────────────────────────────
    let pendingDeleteId = null;

    function initDeleteModal() {
        $(document).on('click', '.btn-delete-user', function () {
            pendingDeleteId = $(this).data('id');
            const nombre    = $(this).data('nombre');
            $('#delete-user-name').text(nombre);
            $('#delete-global-error').hide();
            openModal('modal-delete');
        });

        $('#btn-modal-delete-close, #btn-modal-delete-cancel').on('click', function () {
            closeModal('modal-delete');
            pendingDeleteId = null;
        });

        $('#btn-modal-delete-confirm').on('click', function () {
            if (!pendingDeleteId) return;
            const $btn     = $(this);
            const $text    = $btn.find('.btn-text');
            const $loading = $btn.find('.btn-loading');

            $btn.prop('disabled', true);
            $text.hide(); $loading.show();

            $.ajax({
                url: BASE + '/api/users/' + pendingDeleteId,
                method: 'DELETE',
                contentType: 'application/json',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-HTTP-Method-Override': 'DELETE',
                },
                data: JSON.stringify({}),
                success(res) {
                    if (!res.success) {
                        showGlobalError('modal-delete', res.error);
                        return;
                    }

                    closeModal('modal-delete');
                    toast('success', 'Usuario eliminado correctamente.');

                    // Animar y quitar tarjeta del DOM
                    $('.am-user-card[data-user-id="' + pendingDeleteId + '"]')
                        .fadeOut(300, function () { $(this).remove(); });

                    pendingDeleteId = null;
                    updateStatsFromData(res.stats);
                    $('#users-count').text(res.stats.total);
                },
                error(xhr) {
                    const json = xhr.responseJSON;
                    showGlobalError('modal-delete', json?.error || 'Error al eliminar.');
                },
                complete() {
                    $btn.prop('disabled', false);
                    $text.show(); $loading.hide();
                }
            });
        });
    }

    // ── Validaciones REGEX cliente ─────────────────────────────────────────
    function initLiveValidation() {
        $('#u-nombre').on('input blur', function () { validateField(this, RX_NOMBRE, '#err-nombre', 'Solo letras y espacios (2–80 chars).'); });
        $('#u-email').on('input blur', function ()  { validateField(this, RX_EMAIL,  '#err-email',  'Formato de email no válido.'); });
        $('#u-password').on('input blur', function () {
            const isEdit = $('#user-id').val() !== '';
            if (isEdit && $(this).val() === '') {
                $(this).removeClass('is-valid is-invalid');
                $('#err-password').text('');
                return;
            }
            validateField(this, RX_PASSWORD, '#err-password', 'Mín. 8 chars, 1 mayúsc., 1 núm., 1 símbolo.');
        });
    }

    function validateField(el, regex, errSel, msg) {
        const val = $(el).val().trim();
        const ok  = regex.test(val);
        $(el).toggleClass('is-valid', ok).toggleClass('is-invalid', !ok);
        $(errSel).text(ok ? '' : msg);
        return ok;
    }

    function validateForm() {
        const isEdit     = $('#user-id').val() !== '';
        const nombreOk   = validateField('#u-nombre',   RX_NOMBRE,   '#err-nombre',   'Solo letras y espacios (2–80 chars).');
        const emailOk    = validateField('#u-email',    RX_EMAIL,    '#err-email',    'Formato de email no válido.');
        const passVal    = $('#u-password').val();
        let   passwordOk = true;

        if (!isEdit || passVal !== '') {
            passwordOk = validateField('#u-password', RX_PASSWORD, '#err-password', 'Mín. 8 chars, 1 mayúsc., 1 núm., 1 símbolo.');
        }

        return nombreOk && emailOk && passwordOk;
    }

    function showFieldErrors(errors) {
        const map = { nombre: '#err-nombre', email: '#err-email', password: '#err-password' };
        $.each(errors, function (field, msg) {
            $(map[field] || '#form-user-global-error').text(msg);
            if (map[field]) {
                $('[name="' + field + '"]').addClass('is-invalid').removeClass('is-valid');
            }
        });
    }

    function showGlobalError(modalId, msg) {
        const selMap = { 'modal-user': '#form-user-global-error', 'modal-delete': '#delete-global-error' };
        const $el = $(selMap[modalId]);
        if ($el.length) { $el.html('<i class="bi bi-exclamation-triangle-fill me-2"></i>' + esc(msg)).show(); }
    }

    // ── Password Toggle ───────────────────────────────────────────────────
    function initPasswordToggle() {
        $('#btn-toggle-pass').on('click', function () {
            const $inp = $('#u-password');
            const $ico = $(this).find('i');
            const isPass = $inp.attr('type') === 'password';
            $inp.attr('type', isPass ? 'text' : 'password');
            $ico.toggleClass('bi-eye', !isPass).toggleClass('bi-eye-slash', isPass);
        });
    }

    // ── Password Strength ─────────────────────────────────────────────────
    function initStrengthMeter() {
        $('#u-password').on('input', function () {
            const val  = $(this).val();
            const $wrap = $('#strength-wrap');
            const $bar  = $('#strength-bar');
            const $lbl  = $('#strength-label');

            if (!val) {
                $wrap.hide();
                $bar.attr('class', 'am-strength-bar__fill').css('width', '0');
                return;
            }

            $wrap.show();
            const score = strengthScore(val);
            const levels = [
                { cls: 'strength-1', lbl: 'Muy débil'  },
                { cls: 'strength-2', lbl: 'Regular'     },
                { cls: 'strength-3', lbl: 'Buena'       },
                { cls: 'strength-4', lbl: 'Muy fuerte'  },
            ];
            const lvl = levels[score - 1] || levels[0];
            $bar.attr('class', 'am-strength-bar__fill ' + lvl.cls);
            $lbl.text(lvl.lbl);
        });
    }

    function strengthScore(pass) {
        let s = 0;
        if (pass.length >= 8) s++;
        if (/[A-Z]/.test(pass)) s++;
        if (/[0-9]/.test(pass)) s++;
        if (/[^A-Za-z0-9]/.test(pass)) s++;
        return Math.max(1, s);
    }

    // ── Stats ─────────────────────────────────────────────────────────────
    function updateStats() {
        const total  = $('.am-user-card').length;
        const active = $('.am-badge--active').length;
        $('#stat-total').text(total);
        $('#stat-active').text(active);
        $('#users-count').text(total);
    }

    function updateStatsFromData(stats) {
        if (!stats) return;
        $('#stat-total').text(stats.total  ?? 0);
        $('#stat-active').text(stats.activos ?? 0);
        $('#stat-admins').text(stats.admins ?? 0);
    }

    // ── Modal helpers ─────────────────────────────────────────────────────
    function openModal(id) {
        $('#' + id).addClass('is-open');
        $('body').css('overflow', 'hidden');
    }

    function closeModal(id) {
        $('#' + id).removeClass('is-open');
        $('body').css('overflow', '');
    }

    // Cerrar modal clickando backdrop
    $('.am-modal-backdrop').on('click', function (e) {
        if (e.target === this) {
            closeModal($(this).attr('id'));
            pendingDeleteId = null;
        }
    });

    // Cerrar con ESC
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape') {
            $('.am-modal-backdrop.is-open').each(function () {
                closeModal($(this).attr('id'));
            });
            pendingDeleteId = null;
        }
    });

    function resetForm() {
        $('#form-user')[0].reset();
        $('#user-id').val('');
        $('.am-form-control').removeClass('is-valid is-invalid');
        $('.am-form-error').text('');
        $('#form-user-global-error').hide().text('');
        $('#strength-wrap').hide();
        $('#strength-bar').attr('class', 'am-strength-bar__fill').css('width', '0');
        $('#password-optional').show();
    }

    // ── Re-attach events después de re-render ─────────────────────────────
    function attachCardEvents() {
        // Los eventos están delegados en $(document), no necesitan re-attach.
        // Esta función queda como hook para futuras extensiones.
    }

    // ── Toast ─────────────────────────────────────────────────────────────
    function toast(type, msg) {
        const icons = { success: 'bi-check-circle-fill', danger: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
        const $t = $('<div>')
            .addClass('am-toast am-toast--' + type)
            .html('<i class="bi ' + (icons[type] || 'bi-bell') + '"></i><span>' + msg + '</span>');

        $('#toast-container').append($t);
        setTimeout(function () { $t.fadeOut(400, function () { $(this).remove(); }); }, 3500);
    }

    // ── Helpers ───────────────────────────────────────────────────────────
    function esc(str) { return $('<div>').text(String(str ?? '')).html(); }
    function danger(msg) { return '<span class="text-danger"><i class="bi bi-exclamation-triangle me-1"></i>' + esc(msg) + '</span>'; }

})(jQuery);
