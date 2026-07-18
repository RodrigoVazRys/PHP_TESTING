# 🛡️ Access Manager

Sistema de gestión de accesos y usuarios construido con **PHP puro** (sin frameworks), arquitectura MVC, renderizado isomórfico SSR+CSR con Handlebars, y una API REST JSON para operaciones CRUD.

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?logo=mysql&logoColor=white)
![Sass](https://img.shields.io/badge/Sass-SCSS-CC6699?logo=sass&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

---

## ✨ Características

- 🔐 **Autenticación segura** — BCRYPT, sesiones HttpOnly, protección CSRF
- 👥 **CRUD completo de usuarios** — Crear, editar, activar/desactivar, eliminar
- 🔍 **Búsqueda en tiempo real** — AJAX isomórfico (mismo template PHP+JS)
- ✅ **Validaciones REGEX** — En cliente (JS) y servidor (PHP) simultáneamente
- 🎨 **Diseño Dark Premium** — Sistema de diseño propio, fuente Inter, toasts
- 🔑 **Roles** — `admin` y `usuario` con permisos diferenciados
- ⚡ **Sin Composer obligatorio** — Motor de plantillas fallback en PHP puro

---

## 📦 Estructura del proyecto

```
/PHP
├── .env.example              ← Plantilla de variables de entorno
├── .gitignore
├── .htaccess                 ← Rewrite para Apache (producción)
├── composer.json
├── config/
│   └── config.php            ← Configuración central (lee .env)
├── database/
│   └── schema.sql            ← Script SQL para crear la BD
├── public/                   ← DocumentRoot del servidor web
│   ├── index.php             ← Front Controller
│   ├── css/app.css           ← Compilado desde scss/app.scss
│   └── js/app.js             ← Lógica AJAX + validaciones
├── scss/
│   └── app.scss              ← Fuente de estilos (SCSS)
└── app/
    ├── controllers/          ← AuthController, DashboardController
    ├── core/                 ← Router, View, Database (PDO Singleton)
    ├── models/               ← User (CRUD + búsqueda)
    └── views/
        ├── auth/             ← login.php, register.php
        ├── templates/        ← user_card.hbs (Handlebars isomórfico)
        ├── dashboard.php
        └── layout.php        ← HTML base (head, scripts)
```

---

## 🚀 Instalación paso a paso

### Requisitos previos

| Herramienta | Versión mínima | Descarga |
|---|---|---|
| PHP | 8.1+ | [php.net](https://www.php.net/downloads) · o `choco install php` |
| MySQL | 8.0+ | [MySQL Workbench](https://dev.mysql.com/downloads/workbench/) |
| Node.js + npm | 18+ | [nodejs.org](https://nodejs.org) |
| Git | cualquier | [git-scm.com](https://git-scm.com) |

> **Windows (recomendado):** instala PHP con [Chocolatey](https://chocolatey.org): `choco install php`
> Luego habilita estas extensiones en `C:\tools\php85\php.ini`:
> ```ini
> extension=mbstring
> extension=pdo_mysql
> extension=openssl
> ```

---

### 1️⃣ Clonar el repositorio

```bash
git clone https://github.com/TU_USUARIO/TU_REPO.git
cd TU_REPO
```

---

### 2️⃣ Configurar variables de entorno y config local

```bash
# Copiar la plantilla de variables de entorno
cp .env.example .env        # Linux/Mac
copy .env.example .env      # Windows CMD

# Copiar la plantilla de configuración PHP
cp config/config.example.php config/config.php        # Linux/Mac
copy config\config.example.php config\config.php      # Windows CMD
```

Edita el archivo `config/config.php` con tus credenciales de MySQL:

```php
define('DB_PASS', getenv('DB_PASS') ?: 'tu_contraseña_aqui');
```

> ⚠️ **`config/config.php` está en `.gitignore`** — nunca se sube al repo. Es solo para tu máquina local.

---

### 3️⃣ Crear la base de datos

Abre **MySQL Workbench**, conéctate a tu instancia local y ejecuta:

**File → Open SQL Script…** → selecciona `database/schema.sql` → ▶️ **Execute**

O desde terminal (si tienes el CLI de MySQL):

```bash
mysql -u root -p < database/schema.sql
```

Esto crea la base `access_management` con las tablas `roles` y `usuarios`, e inserta dos usuarios de prueba.

---

### 4️⃣ Instalar Sass (compilador de estilos)

```bash
npm install -g sass
```

Compilar el CSS una sola vez:

```bash
sass scss/app.scss public/css/app.css --style=compressed
```

---

### 5️⃣ (Opcional) Instalar dependencias PHP

```bash
# Solo si tienes Composer instalado
composer install
```

> ℹ️ **Sin Composer también funciona.** El proyecto incluye un motor de plantillas fallback en PHP puro que se activa automáticamente si no existe la carpeta `vendor/`.

---

### 6️⃣ Iniciar el servidor de desarrollo

```bash
php -S localhost:8000 -t public
```

Abre tu navegador en **http://localhost:8000** 🎉

**Credenciales de prueba:**

| Usuario | Email | Contraseña | Rol |
|---|---|---|---|
| Administrador | `admin@demo.com` | `secret` | admin |
| Usuario Demo | `user@demo.com` | `secret` | usuario |

---

## ⚡ Hot Reload (recarga automática del navegador)

Para que el navegador se recargue automáticamente al guardar cualquier archivo, necesitas **dos terminales** abiertas en la carpeta del proyecto:

**Terminal 1 — Servidor PHP:**
```bash
php -S localhost:8000 -t public
```

**Terminal 2 — BrowserSync (Hot Reload):**
```bash
# Instalar BrowserSync una sola vez
npm install -g browser-sync

# Iniciar el proxy con recarga automática
browser-sync start --proxy "localhost:8000" --files "**/*.php, public/css/*.css, public/js/*.js"
```

BrowserSync abrirá automáticamente **http://localhost:3000** en tu navegador. Desde ahí, cualquier cambio que guardes en archivos `.php`, `.css` o `.js` recargará el navegador al instante.

---

## 🔥 Flujo de desarrollo recomendado (3 terminales)

```
Terminal 1: php -S localhost:8000 -t public
Terminal 2: sass scss/app.scss public/css/app.css --watch
Terminal 3: browser-sync start --proxy "localhost:8000" --files "**/*.php, public/css/*.css, public/js/*.js"
```

Con este setup:
- **Guardas un `.php`** → BrowserSync recarga el navegador
- **Guardas el `.scss`** → Sass lo compila → BrowserSync detecta el `.css` nuevo → recarga

---

## 🔒 Seguridad implementada

| Protección | Detalle |
|---|---|
| Contraseñas | `password_hash()` BCRYPT (cost=12) · nunca texto plano |
| SQL Injection | PDO `prepare()` + `execute()` en todas las consultas |
| XSS | `htmlspecialchars()` en toda salida HTML |
| CSRF básico | Sesión `SameSite=Strict` · HttpOnly |
| Sesiones seguras | `session_regenerate_id()` tras login |
| Auto-protecciones | No puedes eliminar tu propia cuenta ni desactivar al único admin |

---

## 🌐 Despliegue en producción (Apache)

1. Apuntar `DocumentRoot` a la carpeta `/public`
2. Asegurarse de que `mod_rewrite` está activo (`a2enmod rewrite`)
3. Cambiar `APP_ENV=production` en `.env`
4. Cambiar `BASE_URL` a tu dominio real
5. Compilar el SCSS con `--style=compressed`

El archivo `.htaccess` en la raíz del proyecto ya incluye las reglas de rewrite necesarias.

---

## 📝 Licencia

MIT © 2026