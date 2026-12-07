# 📒 Agenda de Contactos

Proyecto Full Stack: aplicación web para gestionar contactos personales con autenticación por token.

- **Frontend:** Vue 3 (Composition API, `<script setup>`) + Vue Router 4 (hash history) + Pinia + Tailwind CSS. Se publica en **GitHub Pages**.
- **Backend:** API REST en PHP nativo (7.4+/8+) con PDO y MySQL. Sin frameworks, sin JWT ni `$_SESSION`: el token se guarda en la base de datos.

---

## 👥 Integrantes y roles

| Integrante | Rol | Responsabilidades | GitHub |
|------------|-----|-------------------|--------|
| _Nombre completo_ | _Backend / Frontend / DB / Despliegue_ | _Descripción breve_ | [@usuario](https://github.com/usuario) |
| _Nombre completo_ | _Rol_ | _Descripción breve_ | [@usuario](https://github.com/usuario) |
| _Nombre completo_ | _Rol_ | _Descripción breve_ | [@usuario](https://github.com/usuario) |

---

## 🔗 Enlaces de despliegue

| Servicio | URL |
|----------|-----|
| Frontend (GitHub Pages) | `https://<usuario>.github.io/<repositorio>/` |
| Backend (API) | `https://<tu-backend>.alwaysdata.net/api` |
| Repositorio | `https://github.com/<usuario>/<repositorio>` |

---

## 🗂️ Estructura del monorepo

```
.
├── README.md
├── backend/
│   ├── database.sql                 # Esquema de la base de datos
│   └── api/
│       ├── config/
│       │   ├── cors.php             # CORS + Content-Type JSON
│       │   ├── database.php         # Conexión PDO y BASE_URL
│       │   ├── auth.php             # autenticarUsuario($pdo)
│       │   └── upload.php           # subirImagen() y sanitizar()
│       ├── auth/
│       │   ├── registrar.php
│       │   ├── login.php
│       │   ├── perfil.php
│       │   ├── editar.php
│       │   └── logout.php
│       ├── contactos/
│       │   ├── listar.php
│       │   ├── detalle.php
│       │   ├── crear.php
│       │   ├── actualizar.php
│       │   └── eliminar.php
│       └── uploads/                 # Se crea automáticamente (usuarios/ y contactos/)
└── frontend/
    ├── index.html
    ├── package.json
    ├── vite.config.js
    ├── public/
    │   └── config.json              # URL del API (editable sin recompilar)
    └── src/
        ├── main.js
        ├── App.vue
        ├── style.css
        ├── config/api.js            # getApiUrl()
        ├── router/index.js
        ├── stores/auth.js
        ├── services/apiService.js
        ├── utils/                   # texto.js e imagen.js
        └── views/
            ├── LoginView.vue
            ├── RegisterView.vue
            ├── ContactsListView.vue
            ├── ContactFormView.vue
            ├── ContactDetailView.vue
            └── ProfileView.vue
```

---

## ⚙️ Requisitos

- PHP 7.4 o superior (recomendado 8.x) con extensiones `pdo_mysql`, `fileinfo` y `mbstring`
- MySQL 5.7+ / MariaDB 10.3+
- Servidor web: Apache o Nginx (o `php -S` para desarrollo)
- Node.js 18 o superior y npm

---

## 🚀 Instalación local

### 1. Clonar el repositorio

```bash
git clone https://github.com/<usuario>/<repositorio>.git
cd <repositorio>
```

### 2. Base de datos

```bash
mysql -u root -p < backend/database.sql
```

Esto crea la base `agenda_contactos` con las tablas `usuarios` y `contactos`.

### 3. Backend

1. Edita `backend/api/config/database.php`:
   - `$host`, `$db_name`, `$username`, `$password`: credenciales de MySQL.
   - `BASE_URL`: URL pública del API, **sin diagonal final**. En local, por ejemplo: `http://localhost:8000/api`.
2. Levanta el servidor desde la carpeta `backend/`:

   ```bash
   cd backend
   php -S localhost:8000
   ```

3. Prueba que responde:

   ```bash
   curl -X POST http://localhost:8000/api/auth/login.php \
     -H "Content-Type: application/json" \
     -d '{"nombre_de_usuario":"demo","password":"demo"}'
   ```

> **Apache:** si el header `Authorization` no llega a PHP, agrega en el `.htaccess` de `backend/api/`:
> `RewriteEngine On`
> `RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]`

> **Seguridad:** bloquea la ejecución de PHP dentro de `backend/api/uploads/` (por ejemplo con un `.htaccess` con `php_flag engine off` o la regla equivalente en Nginx).

### 4. Frontend

```bash
cd frontend
npm install
```

Edita `frontend/public/config.json` con la URL del API:

```json
{"API_URL": "http://localhost:8000/api"}
```

Inicia el servidor de desarrollo:

```bash
npm run dev
```

Abre la URL que muestra Vite (normalmente `http://localhost:5173`).

---

## 🌐 Despliegue

### Backend (alwaysdata u otro hosting PHP)

1. Sube el contenido de `backend/` (por ejemplo a `www/`).
2. Importa `database.sql` desde phpMyAdmin o el panel del hosting.
3. Ajusta credenciales y `BASE_URL` en `api/config/database.php`.
4. Verifica permisos de escritura en `api/uploads/`.

### Frontend (GitHub Pages)

1. Edita `frontend/public/config.json` con la URL real del backend.
2. Genera el build:

   ```bash
   cd frontend
   npm run build
   ```

3. Publica la carpeta `frontend/dist/` en GitHub Pages (rama `gh-pages` o GitHub Actions).
   - El proyecto usa `base: './'` y `createWebHashHistory`, por lo que funciona en cualquier subruta sin errores 404 al recargar.
4. Para cambiar la URL del API **sin recompilar**, edita `config.json` directamente en el sitio publicado.

---

## 📡 Contrato del API

Todas las respuestas son JSON con `{"success": true|false, "message": "..."}`. Las rutas protegidas requieren el header `Authorization: Bearer <TOKEN>`.

| Método | Endpoint | Cuerpo | Auth |
|--------|----------|--------|------|
| POST | `/auth/registrar.php` | `multipart/form-data`: `nombre_de_usuario`, `password`, `foto` (opcional) | No |
| POST | `/auth/login.php` | JSON: `nombre_de_usuario`, `password` | No |
| GET | `/auth/perfil.php` | — | Sí |
| POST | `/auth/editar.php` | `multipart/form-data`: `nombre_de_usuario`, `password` (opcional), `foto` (opcional) | Sí |
| POST | `/auth/logout.php` | JSON | Sí |
| GET | `/contactos/listar.php` | — | Sí |
| GET | `/contactos/detalle.php?id=1` | — | Sí |
| POST | `/contactos/crear.php` | `multipart/form-data`: `nombre`, `telefono`, `foto` + opcionales | Sí |
| POST | `/contactos/actualizar.php` | `multipart/form-data`: `id`, `nombre`, `telefono` + opcionales | Sí |
| POST | `/contactos/eliminar.php` | JSON: `id` | Sí |

El token dura 24 horas. Cada usuario solo puede ver y modificar sus propios contactos.

---

## 🧪 Scripts del frontend

| Comando | Descripción |
|---------|-------------|
| `npm run dev` | Servidor de desarrollo |
| `npm run build` | Build de producción en `dist/` |
| `npm run preview` | Vista previa local del build |

---

## 📄 Licencia

_Indica aquí la licencia del proyecto (por ejemplo, MIT) o elimina esta sección._
