# Backend — Gestión de incapacidades

Backend compuesto por cuatro microservicios PHP independientes con Slim Framework, Eloquent ORM, PHP 8+ y MySQL.

## Microservicios y puertos

| Servicio | Puerto | Responsabilidad | Base de datos |
|---|---:|---|---|
| `ms-auth` | `8001` | Login, validación y cierre de sesión | `ms-auth_db` |
| `ms-empleados` | `8002` | CRUD y estado de empleados | `ms-empleados_db` |
| `ms-incapacidades` | `8003` | Registro, consulta, edición, estados y finalización | `ms-incapacidades_db` |
| `ms-seguimiento` | `8004` | Registro e historial de seguimientos | `ms-seguimiento_db` |

## Requisitos

- PHP 8.1 o superior con extensiones PDO y MySQL.
- Composer.
- MySQL/MariaDB.
- Un cliente HTTP para probar la API:
  - `curl`/`curl.exe` desde terminal, o
  - extensión **REST Client** de VS Code para abrir `endpoints.http`.

## Preparación de las bases de datos

Desde la carpeta `incapacidades-back` crea las cuatro bases e importa los scripts SQL:

```bash
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS ms-auth_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS ms-empleados_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS ms-incapacidades_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS ms-seguimiento_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

mysql -u root -p ms-auth_db < sql/ms-auth_db.sql
mysql -u root -p ms-empleados_db < sql/ms-empleados_db.sql
mysql -u root -p ms-incapacidades_db < sql/ms-incapacidades_db.sql
mysql -u root -p ms-seguimiento_db < sql/ms-seguimiento_db.sql
```

En PowerShell también puedes ejecutar los mismos comandos usando `Get-Content`:

```powershell
Get-Content .\sql\ms-auth_db.sql | mysql -u root -p ms-auth_db
Get-Content .\sql\ms-empleados_db.sql | mysql -u root -p ms-empleados_db
Get-Content .\sql\ms-incapacidades_db.sql | mysql -u root -p ms-incapacidades_db
Get-Content .\sql\ms-seguimiento_db.sql | mysql -u root -p ms-seguimiento_db
```

## Configuración de cada servicio

En cada microservicio, copia el archivo de ejemplo y completa las credenciales locales:

```bash
cp ms-auth/.env.example ms-auth/.env
cp ms-empleados/.env.example ms-empleados/.env
cp ms-incapacidades/.env.example ms-incapacidades/.env
cp ms-seguimiento/.env.example ms-seguimiento/.env
```

En Windows, copia manualmente cada `.env.example` como `.env` si `cp` no está disponible.

Los servicios `ms-incapacidades` y `ms-seguimiento` consultan entidades de otros servicios. Sus usuarios de MySQL necesitan permisos de lectura sobre las bases relacionadas, según las variables configuradas en sus archivos `.env`.

## Instalar dependencias

Ejecuta Composer dentro de cada microservicio:

```bash
cd ms-auth && composer install && cd ..
cd ms-empleados && composer install && cd ..
cd ms-incapacidades && composer install && cd ..
cd ms-seguimiento && composer install && cd ..
```

## Iniciar los cuatro servicios

Abre cuatro terminales. En cada una, ejecuta el comando desde la carpeta del servicio correspondiente:

```bash
# Terminal 1
cd ms-auth
php -S 127.0.0.1:8001 -t public public/index.php

# Terminal 2
cd ms-empleados
php -S 127.0.0.1:8002 -t public public/index.php

# Terminal 3
cd ms-incapacidades
php -S 127.0.0.1:8003 -t public public/index.php

# Terminal 4
cd ms-seguimiento
php -S 127.0.0.1:8004 -t public public/index.php
```

No cierres las terminales mientras estés probando la API.

## Autenticación

1. Ejecuta `POST http://127.0.0.1:8001/api/auth/login`.
2. Copia `data.token` de la respuesta.
3. Envía el token en todos los endpoints protegidos:

```http
Authorization: Bearer TU_TOKEN
```

El endpoint de login acepta `usuario` o `correo` junto con `contrasena`.

## Documentación y pruebas

El archivo [`endpoints.http`](./endpoints.http) contiene:

- Variables para los cuatro puertos.
- Login y obtención del token.
- Validación y cierre de sesión.
- Todos los endpoints de empleados.
- Todos los endpoints de incapacidades.
- Todos los endpoints de seguimiento.
- Ejemplos de cuerpos JSON y filtros.

Para probarlo con VS Code:

1. Instala la extensión **REST Client**.
2. Abre `endpoints.http`.
3. Ejecuta primero la solicitud de login con el enlace **Send Request**.
4. Copia el token en la variable `@token`.
5. Ejecuta las demás solicitudes.

También puedes probar rápidamente el login desde Windows:

```powershell
curl.exe -X POST http://127.0.0.1:8001/api/auth/login `
  -H "Content-Type: application/json" `
  -d '{"usuario":"admin","contrasena":"admin123"}'
```

Para endpoints protegidos, reemplaza `TU_TOKEN`:

```powershell
curl.exe http://127.0.0.1:8002/api/empleados `
  -H "Authorization: Bearer TU_TOKEN"
```

## Contratos generales

- Las respuestas tienen formato JSON.
- Las respuestas exitosas incluyen `ok: true`.
- Los errores incluyen `ok: false` y `mensaje`.
- Los endpoints protegidos requieren `Authorization: Bearer <token>`.
- `dias_incapacidad` se calcula en el backend a partir de `fecha_inicio` y `fecha_fin`; no debe enviarse al crear o editar una incapacidad.
- El responsable de un seguimiento se obtiene del usuario asociado al token; no debe enviarse manualmente.

## Endpoints disponibles

### Autenticación — `8001`

- `POST /api/auth/login`
- `GET /api/auth/validar`
- `POST /api/auth/logout`

### Empleados — `8002`

- `GET /api/empleados`
- `GET /api/empleados/{id}`
- `POST /api/empleados`
- `PUT /api/empleados/{id}`
- `PATCH /api/empleados/{id}/estado`

### Incapacidades — `8003`

- `GET /api/incapacidades`
- `GET /api/incapacidades/{id}`
- `POST /api/incapacidades`
- `PUT /api/incapacidades/{id}`
- `PATCH /api/incapacidades/{id}/estado`
- `PATCH /api/incapacidades/{id}/finalizar`

### Seguimiento — `8004`

- `GET /api/seguimientos`
- `GET /api/seguimientos/{id}`
- `GET /api/seguimientos/incapacidad/{incapacidad_id}`
- `POST /api/seguimientos`

## Códigos HTTP habituales

- `200`: operación correcta.
- `201`: recurso creado correctamente.
- `400`: datos faltantes o inválidos.
- `401`: token ausente, inválido o sesión expirada.
- `403`: operación no permitida o usuario inactivo.
- `404`: recurso no encontrado.
- `409`: conflicto, por ejemplo documento o correo duplicado.
- `500`: error interno o de configuración del servidor.
