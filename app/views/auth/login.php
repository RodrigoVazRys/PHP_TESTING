<?php if (!empty($error)): ?>
            <div class="alert alert-danger d-flex align-items-center" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= htmlspecialchars($error, ENT_QUOTES) ?>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['registered'])): ?>
            <div class="alert alert-success d-flex align-items-center">
                <i class="bi bi-check-circle-fill me-2"></i>
                Cuenta creada exitosamente. Por favor inicia sesion.
            </div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/login" id="form-login" novalidate>
                <div class="mb-3">
                    <label for="email" class="form-label text-white-50">Correo Electronico</label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary">
                            <i class="bi bi-envelope text-primary"></i>
                        </span>
                        <input type="email" class="form-control bg-dark text-white border-secondary"
                               id="email" name="email" required
                               placeholder="admin@demo.com"
                               value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES) ?>">
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label text-white-50">Contrasena</label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary">
                            <i class="bi bi-key text-primary"></i>
                        </span>
                        <input type="password" class="form-control bg-dark text-white border-secondary"
                               id="password" name="password" required
                               placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;">
                        <button class="btn btn-outline-secondary toggle-password" type="button"
                                data-target="#password" title="Mostrar/Ocultar">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-primary btn-lg fw-semibold" id="btn-login">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Iniciar Sesion
                    </button>
                </div>
            </form>

            <hr class="border-secondary">
            <p class="text-center text-muted small mb-0">
                No tienes cuenta?
                <a href="<?= BASE_URL ?>/register" class="text-primary fw-semibold">Registrate aqui</a>
            </p>

            <!-- Credenciales demo -->
            <div class="demo-creds mt-3 p-3 rounded">
                <p class="small text-muted mb-1"><i class="bi bi-info-circle me-1"></i><strong>Demo:</strong></p>
                <p class="small mb-0">Admin: <code>admin@demo.com</code> / <code>secret</code></p>
                <p class="small mb-0">User:  <code>user@demo.com</code> / <code>secret</code></p>
            </div>
        </div>
    </div>
</div>