<?php
/**
 * dashboard.php - Panel Principal
 *
 * Incluye:
 * - Navbar con info de sesion
 * - Cards de estadisticas dinamicas
 * - Barra de busqueda AJAX
 * - Grid de usuarios (SSR + re-render cliente via Handlebars)
 * - Modal CRUD (Crear / Editar usuario)
 * - Modal de confirmacion de eliminacion
 * - Plantilla Handlebars incrustada (isomorfica)
 */
?>

<!-- ===== NAVBAR ===================================================== -->
<nav class="am-navbar">
    <div class="am-navbar__brand">
        <div class="am-navbar__logo">
            <i class="bi bi-shield-shaded"></i>
        </div>
        <span>Access Manager</span>
    </div>
    <div class="am-navbar__right">
        <div class="am-user-pill">
            <div class="am-user-pill__avatar">
                <?= strtoupper(substr(htmlspecialchars($session['nombre'] ?? 'U', ENT_QUOTES), 0, 1)) ?>
            </div>
            <div class="am-user-pill__info">
                <span class="am-user-pill__name"><?= htmlspecialchars($session['nombre'] ?? '', ENT_QUOTES) ?></span>
                <span class="am-user-pill__role am-role--<?= htmlspecialchars($session['rol'] ?? '', ENT_QUOTES) ?>">
                    <?= htmlspecialchars($session['rol'] ?? '', ENT_QUOTES) ?>
                </span>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/logout" class="am-btn am-btn--danger-ghost">
            <i class="bi bi-box-arrow-right"></i>
            <span>Salir</span>
        </a>
    </div>
</nav>

<!-- ===== MAIN CONTENT =============================================== -->
<main class="am-main">

    <!-- Stats Row -->
    <div class="am-stats-grid">
        <div class="am-stat-card am-stat-card--primary">
            <div class="am-stat-card__icon"><i class="bi bi-people-fill"></i></div>
            <div class="am-stat-card__body">
                <div class="am-stat-card__value" id="stat-total"><?= (int)($stats['total'] ?? 0) ?></div>
                <div class="am-stat-card__label">Total Usuarios</div>
            </div>
        </div>
        <div class="am-stat-card am-stat-card--success">
            <div class="am-stat-card__icon"><i class="bi bi-person-check-fill"></i></div>
            <div class="am-stat-card__body">
                <div class="am-stat-card__value" id="stat-active"><?= (int)($stats['activos'] ?? 0) ?></div>
                <div class="am-stat-card__label">Activos</div>
            </div>
        </div>
        <div class="am-stat-card am-stat-card--warning">
            <div class="am-stat-card__icon"><i class="bi bi-shield-fill"></i></div>
            <div class="am-stat-card__body">
                <div class="am-stat-card__value" id="stat-admins"><?= (int)($stats['admins'] ?? 0) ?></div>
                <div class="am-stat-card__label">Administradores</div>
            </div>
        </div>
        <div class="am-stat-card am-stat-card--info">
            <div class="am-stat-card__icon"><i class="bi bi-graph-up-arrow"></i></div>
            <div class="am-stat-card__body">
                <div class="am-stat-card__value"><?= date('d/m') ?></div>
                <div class="am-stat-card__label">Hoy</div>
            </div>
        </div>
    </div>

    <!-- Toolbar: Titulo + Busqueda + Boton Crear -->
    <div class="am-toolbar">
        <div class="am-toolbar__left">
            <h1 class="am-toolbar__title">
                <i class="bi bi-people"></i>
                Gestión de Usuarios
                <span class="am-count-badge" id="users-count"><?= (int)($stats['total'] ?? 0) ?></span>
            </h1>
        </div>
        <div class="am-toolbar__right">
            <div class="am-search-box">
                <i class="bi bi-search am-search-box__icon" id="search-icon"></i>
                <input type="text"
                       class="am-search-box__input"
                       id="user-search"
                       placeholder="Buscar por nombre o email…"
                       autocomplete="off">
                <button class="am-search-box__clear" id="btn-clear-search" title="Limpiar">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <?php if (($session['rol'] ?? '') === 'admin'): ?>
            <button class="am-btn am-btn--primary" id="btn-create-user">
                <i class="bi bi-person-plus-fill"></i>
                <span>Nuevo Usuario</span>
            </button>
            <?php endif; ?>
        </div>
    </div>
    <div id="search-status" class="am-search-status"></div>

    <!-- Grid de Usuarios (SSR) -->
    <div id="users-grid" class="am-users-grid">
        <?= $userCardsHtml ?? '' ?>
    </div>

    <!-- Estado Vacío -->
    <div id="empty-state" class="am-empty-state" style="display:none">
        <div class="am-empty-state__icon"><i class="bi bi-search"></i></div>
        <h3 class="am-empty-state__title">Sin resultados</h3>
        <p class="am-empty-state__text">No se encontraron usuarios que coincidan con tu búsqueda.</p>
        <button class="am-btn am-btn--primary" id="btn-clear-from-empty">Limpiar búsqueda</button>
    </div>

</main>

<!-- ===== MODAL: CREAR / EDITAR USUARIO ============================== -->
<div class="am-modal-backdrop" id="modal-user" role="dialog" aria-modal="true" aria-labelledby="modal-user-title">
    <div class="am-modal">
        <div class="am-modal__header">
            <h2 class="am-modal__title" id="modal-user-title">
                <i class="bi bi-person-plus-fill me-2"></i>
                <span id="modal-user-title-text">Nuevo Usuario</span>
            </h2>
            <button class="am-modal__close" id="btn-modal-user-close" aria-label="Cerrar">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="am-modal__body">
            <form id="form-user" novalidate>
                <input type="hidden" id="user-id" value="">

                <!-- Nombre -->
                <div class="am-form-group">
                    <label class="am-form-label" for="u-nombre">
                        <i class="bi bi-person"></i> Nombre completo
                    </label>
                    <input type="text" class="am-form-control" id="u-nombre" name="nombre"
                           placeholder="Ej: Juan García" autocomplete="off">
                    <div class="am-form-hint">Solo letras y espacios (2–80 caracteres)</div>
                    <div class="am-form-error" id="err-nombre"></div>
                </div>

                <!-- Email -->
                <div class="am-form-group">
                    <label class="am-form-label" for="u-email">
                        <i class="bi bi-envelope"></i> Correo electrónico
                    </label>
                    <input type="email" class="am-form-control" id="u-email" name="email"
                           placeholder="Ej: juan@empresa.com" autocomplete="off">
                    <div class="am-form-error" id="err-email"></div>
                </div>

                <!-- Contraseña -->
                <div class="am-form-group">
                    <label class="am-form-label" for="u-password">
                        <i class="bi bi-lock"></i> Contraseña
                        <span class="am-form-optional" id="password-optional">(dejar vacío para no cambiar)</span>
                    </label>
                    <div class="am-input-group">
                        <input type="password" class="am-form-control" id="u-password" name="password"
                               placeholder="Mín. 8 chars, 1 mayúsc., 1 núm., 1 símbolo">
                        <button type="button" class="am-input-addon" id="btn-toggle-pass" title="Mostrar/Ocultar">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <!-- Indicador de fortaleza -->
                    <div class="am-strength-bar" id="strength-wrap" style="display:none">
                        <div class="am-strength-bar__track">
                            <div class="am-strength-bar__fill" id="strength-bar"></div>
                        </div>
                        <span class="am-strength-bar__label" id="strength-label">—</span>
                    </div>
                    <div class="am-form-error" id="err-password"></div>
                </div>

                <!-- Rol -->
                <div class="am-form-group">
                    <label class="am-form-label" for="u-rol">
                        <i class="bi bi-shield-check"></i> Rol
                    </label>
                    <select class="am-form-control am-form-select" id="u-rol" name="rol_id">
                        <?php foreach (($roles ?? []) as $rol): ?>
                        <option value="<?= (int)$rol['id'] ?>"><?= htmlspecialchars($rol['nombre_rol'], ENT_QUOTES) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="am-form-error" id="err-rol"></div>
                </div>

                <!-- Alerta de errores globales -->
                <div class="am-alert am-alert--danger" id="form-user-global-error" style="display:none"></div>
            </form>
        </div>
        <div class="am-modal__footer">
            <button class="am-btn am-btn--ghost" id="btn-modal-user-cancel">Cancelar</button>
            <button class="am-btn am-btn--primary" id="btn-modal-user-save">
                <span class="btn-text"><i class="bi bi-check-lg me-1"></i> Guardar</span>
                <span class="btn-loading" style="display:none"><i class="bi bi-arrow-repeat spin"></i> Guardando…</span>
            </button>
        </div>
    </div>
</div>

<!-- ===== MODAL: CONFIRMAR ELIMINACION =============================== -->
<div class="am-modal-backdrop" id="modal-delete" role="dialog" aria-modal="true">
    <div class="am-modal am-modal--sm">
        <div class="am-modal__header am-modal__header--danger">
            <h2 class="am-modal__title">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                Eliminar usuario
            </h2>
            <button class="am-modal__close" id="btn-modal-delete-close" aria-label="Cerrar">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="am-modal__body">
            <p class="am-modal__text">
                ¿Estás seguro de que deseas eliminar permanentemente al usuario
                <strong id="delete-user-name">—</strong>?
            </p>
            <p class="am-modal__text am-text-muted">Esta acción no se puede deshacer.</p>
            <div class="am-alert am-alert--danger" id="delete-global-error" style="display:none"></div>
        </div>
        <div class="am-modal__footer">
            <button class="am-btn am-btn--ghost" id="btn-modal-delete-cancel">Cancelar</button>
            <button class="am-btn am-btn--danger" id="btn-modal-delete-confirm">
                <span class="btn-text"><i class="bi bi-trash3-fill me-1"></i> Eliminar</span>
                <span class="btn-loading" style="display:none"><i class="bi bi-arrow-repeat spin"></i> Eliminando…</span>
            </button>
        </div>
    </div>
</div>

<!-- ===== TOAST NOTIFICACIONES ======================================= -->
<div class="am-toast-container" id="toast-container"></div>

<!-- ===== PLANTILLA HANDLEBARS (isomorfica) ========================== -->
<script id="tpl-user-card" type="text/x-handlebars-template">
    <?= $templateRaw ?? '' ?>
</script>