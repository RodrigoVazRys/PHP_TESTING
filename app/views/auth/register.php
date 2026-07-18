<?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err, ENT_QUOTES) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/register" novalidate>
                <div class="mb-3">
                    <label for="nombre" class="form-label text-white-50">Nombre completo</label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary">
                            <i class="bi bi-person text-primary"></i>
                        </span>
                        <input type="text" class="form-control bg-dark text-white border-secondary"
                               id="nombre" name="nombre" required minlength="2"
                               placeholder="Tu nombre"
                               value="<?= htmlspecialchars($old['nombre'] ?? '', ENT_QUOTES) ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label text-white-50">Correo electronico</label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary">
                            <i class="bi bi-envelope text-primary"></i>
                        </span>
                        <input type="email" class="form-control bg-dark text-white border-secondary"
                               id="email" name="email" required
                               placeholder="tu@email.com"
                               value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES) ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label text-white-50">Contrasena</label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary">
                            <i class="bi bi-key text-primary"></i>
                        </span>
                        <input type="password" class="form-control bg-dark text-white border-secondary"
                               id="password" name="password" required minlength="8"
                               placeholder="Min. 8 caracteres">
                        <button class="btn btn-outline-secondary toggle-password" type="button"
                                data-target="#password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password_confirm" class="form-label text-white-50">Confirmar contrasena</label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary">
                            <i class="bi bi-key-fill text-primary"></i>
                        </span>
                        <input type="password" class="form-control bg-dark text-white border-secondary"
                               id="password_confirm" name="password_confirm" required
                               placeholder="Repite la contrasena">
                    </div>
                </div>

                <!-- Indicador de fortaleza de password -->
                <div class="mb-4">
                    <div class="password-strength-bar">
                        <div id="strength-bar" class="strength-fill"></div>
                    </div>
                    <small id="strength-label" class="text-muted">Introduce una contrasena</small>
                </div>

                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-primary btn-lg fw-semibold">
                        <i class="bi bi-person-check me-2"></i>Crear Cuenta
                    </button>
                </div>
            </form>

            <hr class="border-secondary">
            <p class="text-center text-muted small mb-0">
                Ya tienes cuenta?
                <a href="<?= BASE_URL ?>/login" class="text-primary fw-semibold">Inicia sesion</a>
            </p>
        </div>
    </div>
</div>