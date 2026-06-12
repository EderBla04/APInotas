# API de Notas — Mini-reto M1/M2

API REST para gestionar notas/tareas, construida con **Laravel 13** y **PHP 8.4**.
Persiste en una base de datos real (SQLite) e incluye validación de reglas de
negocio y una suite de tests (Pest).

## Modelo de datos

```json
{
  "id": 1,
  "userId": 1,
  "title": "Terminar proyecto",
  "content": "Completar la API",
  "status": "pending",
  "tags": ["backend"],
  "createdAt": "2026-06-09"
}
```

`status` solo puede ser: `pending`, `in_progress` o `completed`.

## Requisitos

- PHP 8.3+
- Composer

## Cómo levantar la API

```bash
# 1. Instalar dependencias
composer install

# 2. Variables de entorno y clave de la app
cp .env.example .env
php artisan key:generate

# 3. Crear la base de datos SQLite y correr migraciones
touch database/database.sqlite
php artisan migrate

# 4. Crear un usuario de prueba (necesario para identificar al dueño de las notas)
php artisan tinker --execute="\App\Models\User::factory()->create(['email' => 'demo@notas.test']);"

# 5. Levantar el servidor
php artisan serve
```

La API queda en `http://127.0.0.1:8000/api`.

## Autenticación

El proyecto no incluye login. Para cumplir la regla *"solo el propietario puede
editar o eliminar su nota"*, cada petición debe enviar el header **`X-User-Id`**
con el id del usuario dueño. Es un sustituto simple de un sistema de auth real
(Sanctum/JWT); toda la lógica usa el usuario resuelto desde ese header, así que
cambiar a un guard real no requiere tocar los controladores.

Sin un `X-User-Id` válido la API responde `401`.

## Endpoints

| Método | Ruta | Descripción |
|--------|------|-------------|
| POST   | `/api/notes` | Crear una nota (201) |
| GET    | `/api/notes` | Listar notas — filtro opcional `?status=` |
| GET    | `/api/notes/{id}` | Consultar una nota |
| PATCH  | `/api/notes/{id}` | Editar una nota (solo el propietario) |
| PATCH  | `/api/notes/{id}/status` | Cambiar el estado (solo el propietario) |
| DELETE | `/api/notes/{id}` | Eliminar una nota (204, solo el propietario) |

## Reglas de negocio

1. Una nota no puede crearse sin `title` ni `content` (→ `422`).
2. Solo el usuario propietario puede editar o eliminar su nota (→ `403`).
3. El estado solo puede ser `pending`, `in_progress` o `completed` (→ `422`).

## Probar la API (flujo de uso completo)

Suponiendo el usuario de prueba con id `1`:

```bash
BASE=http://127.0.0.1:8000/api

# Crear una nota
curl -H "Content-Type: application/json" -H "Accept: application/json" -H "X-User-Id: 1" \
  -X POST $BASE/notes \
  -d '{"title":"Terminar proyecto","content":"Completar la API","tags":["backend"]}'

# Cambiar el estado a in_progress
curl -H "Content-Type: application/json" -H "Accept: application/json" -H "X-User-Id: 1" \
  -X PATCH $BASE/notes/1/status -d '{"status":"in_progress"}'

# Marcar como completada
curl -H "Content-Type: application/json" -H "Accept: application/json" -H "X-User-Id: 1" \
  -X PATCH $BASE/notes/1/status -d '{"status":"completed"}'

# Consultar las notas completadas
curl -H "Accept: application/json" -H "X-User-Id: 1" "$BASE/notes?status=completed"
```

## Ejecutar los tests

```bash
php artisan test
```

La suite ([tests/Feature/NoteTest.php](tests/Feature/NoteTest.php)) cubre las tres
reglas de negocio y el **flujo completo** (crear → cambiar estado → consultar),
corriendo sobre una base de datos en memoria.

## Estructura relevante

- [routes/api.php](routes/api.php) — rutas de la API
- [app/Http/Controllers/NoteController.php](app/Http/Controllers/NoteController.php) — lógica de los endpoints
- [app/Models/Note.php](app/Models/Note.php) — modelo Eloquent
- [app/Enums/NoteStatus.php](app/Enums/NoteStatus.php) — estados válidos
- [app/Http/Requests/](app/Http/Requests/) — validación de reglas de negocio
- [app/Http/Middleware/IdentifyUser.php](app/Http/Middleware/IdentifyUser.php) — identifica al dueño vía `X-User-Id`
- [app/Http/Resources/NoteResource.php](app/Http/Resources/NoteResource.php) — formato JSON de salida
