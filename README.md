# CRUD PHP + Ajax

Ejercicio técnico: CRUD en PHP con llamadas Ajax para crear, consultar, actualizar y eliminar datos básicos de personas.

## Tecnologías usadas

- PHP puro, sin framework.
- JavaScript con Fetch API para llamadas Ajax.
- PDO con consultas preparadas.
- Validación del lado servidor.
- Protección CSRF para operaciones de escritura.
- Límite ligero de operaciones por sesión para evitar abuso automatizado.
- Escape de datos en frontend para reducir riesgo de XSS.
- Headers básicos de seguridad.
- Diseño responsivo con CSS puro.
- Paginación real desde servidor con `page`, `per_page`, total de registros y total de páginas.

## Estructura

```text
qualitypost_crud/
├── api/
│   └── people.php
├── app/
│   ├── config.php
│   ├── Csrf.php
│   ├── Database.php
│   ├── PersonRepository.php
│   ├── RateLimiter.php
│   ├── Response.php
│   ├── SecurityHeaders.php
│   ├── Session.php
│   └── Validator.php
├── assets/
│   ├── css/
│   │   └── styles.css
│   └── js/
│       └── app.js
├── index.php
└── README.md
```

## Configuración

Editar el archivo:

```text
app/config.php
```

Y cambiar los datos de conexión según el ambiente:

```php
'host' => 'localhost',
'name' => 'qualitypost_crud',
'user' => 'root',
'password' => 'root',
```

En producción se recomienda mantener:

```php
'debug' => false,
```

## Referencia de tabla sugerida

No se incluye creación automática de base de datos porque el ejercicio indica que no es necesario crearla. Esta estructura es solo una referencia para probar el CRUD si se desea:

```sql
CREATE TABLE personas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    direccion VARCHAR(180) NOT NULL,
    edad TINYINT UNSIGNED NOT NULL,
    email VARCHAR(120) NULL,
    telefono VARCHAR(20) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Índices opcionales para mejorar búsqueda en tablas con mayor volumen:

```sql
CREATE INDEX idx_personas_nombre ON personas (nombre);
CREATE INDEX idx_personas_email ON personas (email);
CREATE INDEX idx_personas_telefono ON personas (telefono);

-- Opcional, ayuda al ordenamiento por registros recientes.
CREATE INDEX idx_personas_id_desc ON personas (id);
```

## Referencias de consultas usadas

### Consulta general sin búsqueda paginada

```sql
SELECT id, nombre, direccion, edad, email, telefono
FROM personas
ORDER BY id DESC
LIMIT :limit OFFSET :offset;
```

### Conteo total sin búsqueda

```sql
SELECT COUNT(*) FROM personas;
```

### Consulta general con búsqueda paginada

```sql
SELECT id, nombre, direccion, edad, email, telefono
FROM personas
WHERE nombre LIKE :searchNombre
   OR direccion LIKE :searchDireccion
   OR email LIKE :searchEmail
   OR telefono LIKE :searchTelefono
ORDER BY id DESC
LIMIT :limit OFFSET :offset;
```

### Conteo total con búsqueda

```sql
SELECT COUNT(*)
FROM personas
WHERE nombre LIKE :searchNombre
   OR direccion LIKE :searchDireccion
   OR email LIKE :searchEmail
   OR telefono LIKE :searchTelefono;
```

### Consulta por ID

```sql
SELECT id, nombre, direccion, edad, email, telefono
FROM personas
WHERE id = :id
LIMIT 1;
```

### Inserción

```sql
INSERT INTO personas (nombre, direccion, edad, email, telefono)
VALUES (:nombre, :direccion, :edad, :email, :telefono);
```

### Actualización

```sql
UPDATE personas
SET nombre = :nombre,
    direccion = :direccion,
    edad = :edad,
    email = :email,
    telefono = :telefono
WHERE id = :id;
```

### Eliminación

```sql
DELETE FROM personas WHERE id = :id;
```

## Cómo ejecutar en local

Con Laragon, copiar la carpeta dentro de:

```text
C:\laragon\www\qualitypost_crud
```

Después abrir:

```text
http://localhost/qualitypost_crud/
```

También se puede usar el servidor integrado de PHP:

```bash
php -S localhost:8000
```

Y abrir:

```text
http://localhost:8000
```

## Endpoints

| Método | Endpoint | Descripción |
|---|---|---|
| GET | `/api/people.php?page=1&per_page=10&search=` | Lista registros con paginación y búsqueda |
| GET | `/api/people.php?id=1` | Consulta un registro |
| POST | `/api/people.php` | Crea un registro |
| PUT | `/api/people.php?id=1` | Actualiza un registro |
| DELETE | `/api/people.php?id=1` | Elimina un registro |

Las operaciones `POST`, `PUT` y `DELETE` requieren el token CSRF enviado desde el frontend mediante el header `X-CSRF-Token`.


## Paginación

El listado soporta estos parámetros por query string:

| Parámetro | Ejemplo | Descripción |
|---|---:|---|
| `page` | `1` | Número de página actual. |
| `per_page` | `10` | Registros por página. Se limita entre 5 y 50. |
| `search` | `ari` | Búsqueda opcional por nombre, dirección, email o teléfono. |

Ejemplo:

```text
/api/people.php?page=2&per_page=10&search=monterrey
```

Respuesta esperada:

```json
{
  "success": true,
  "data": [],
  "meta": {
    "page": 2,
    "per_page": 10,
    "total": 37,
    "total_pages": 4,
    "offset": 10,
    "search": "monterrey"
  }
}
```

## Notas de seguridad

- Las consultas usan PDO y parámetros preparados.
- Los datos se validan del lado servidor antes de insertar o actualizar.
- La salida enviada al DOM se escapa para reducir riesgo de XSS.
- Las operaciones de escritura validan token CSRF.
- Existe un límite ligero de 30 escrituras por minuto por sesión.
- El archivo `app/.htaccess` bloquea acceso directo a clases y configuración cuando se usa Apache.
- Los errores internos se registran con `error_log()` y no se muestran al usuario si `debug` está en `false`.

## Notas de rendimiento

- El listado usa paginación real con `COUNT(*)`, `LIMIT` y `OFFSET` para evitar cargas grandes.
- La consulta sin búsqueda evita condiciones `LIKE` innecesarias.
- La búsqueda del frontend usa debounce de 350 ms.
- Si el usuario escribe rápido en el buscador, se cancela la petición anterior con `AbortController`.
