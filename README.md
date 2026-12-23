# ProyectoWeb3API

API REST sencilla en PHP 8.2, PDO y MySQL para administrar clientes, proveedores y categorías. Las operaciones de datos requieren un JWT; los cuerpos de las operaciones de proveedor se cifran con AES-256-GCM.

## Requisitos

- PHP 8.2+ con `pdo_mysql` y `openssl`.
- Composer 2.
- MySQL 8+.
- Docker, opcional.

## Configuración local

1. Instala las dependencias con `composer install`.
2. Copia `.env.example` a `.env` y configura `DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASS`.
3. Genera un secreto para JWT, por ejemplo con `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`, y úsalo como `JWT_SECRET`. Configura `CORS_ORIGIN` con el origen exacto del frontend, sin ruta final.
4. Crea la base indicada por `DB_NAME` e importa `database/schema.sql`.
5. Inicia el servidor de desarrollo desde la raíz del proyecto:

   ```powershell
   php -S 127.0.0.1:8080 -t .
   ```

`vlucas/phpdotenv` carga `.env` al iniciar un controlador. En un servidor donde `.env` no esté disponible, define esas variables en la configuración del proceso PHP/Apache.

## Configuración Docker

Configura `.env` como arriba y construye/ejecuta la imagen:

```powershell
docker build -t proyecto-web-api .
docker run --rm --env-file .env -p 8080:8080 proyecto-web-api
```

`.dockerignore` impide copiar `.env` o `vendor` a la imagen; Composer instala las dependencias durante el build. Para MySQL corriendo en el host Windows, configura `DB_HOST=host.docker.internal`; si MySQL está en otro contenedor, usa el nombre de servicio en una red Docker compartida. La base y el usuario de MySQL deben existir antes de importar el esquema.

## Base de datos y cuentas

`database/schema.sql` crea las tablas que usan los modelos e inserta únicamente información ficticia para pruebas locales. La cuenta demo es `1000000001` / `DemoOnly123!`; su llave de cifrado y su contraseña son públicas y solo sirven para una instalación desechable de prueba. No uses estos valores en producción.

Para una base existente, agrega el hash de contraseña a `usuarios` antes de desplegar:

```sql
ALTER TABLE usuarios ADD COLUMN password_hash VARCHAR(255) NULL;
```

Genera un hash para cada contraseña con PHP (`password_hash($password, PASSWORD_DEFAULT)`) y guarda el resultado en `usuarios.password_hash` mediante una consulta parametrizada. Las cuentas sin hash no podrán iniciar sesión. Mantén `llave` como secreto por usuario y distribúyelo al cliente por un canal seguro.

## Autenticación

`POST /controlador/auth.php` es el único endpoint de datos que no requiere token. El resto exige:

```http
Authorization: Bearer <access_token>
```

Ejemplo para solicitar un token:

```bash
curl -X POST http://127.0.0.1:8080/controlador/auth.php \
  -H "Content-Type: application/json" \
  -d '{"cedula":"1000000001","password":"DemoOnly123!"}'
```

La respuesta contiene `access_token`, `token_type` y `expires_in` (3600 segundos). El token firmado con HS256 identifica la cédula del usuario; `JWT_SECRET` debe ser un secreto distinto de las llaves de cifrado. No hay endpoint de renovación: al vencer, se vuelve a iniciar sesión.

## Endpoints

| Método | Ruta | Acceso y propósito |
| --- | --- | --- |
| `POST` | `/controlador/auth.php` | Público: valida cédula/contraseña y emite JWT. |
| `GET` | `/controlador/clientes.php?op=ObtenerTodos` | JWT: lista clientes. |
| `POST` | `/controlador/clientes.php?op=ObtenerPorCedula` | JWT: obtiene cliente; JSON `{ "cedula": "..." }`. |
| `POST` | `/controlador/clientes.php?op=Insertar` | JWT: crea cliente. |
| `POST` | `/controlador/clientes.php?op=Actualizar` | JWT: actualiza cliente. |
| `POST` | `/controlador/clientes.php?op=Eliminar` | JWT: elimina cliente. |
| `GET` | `/controlador/proveedor.php?op=ObtenerTodos` | JWT: lista proveedores. |
| `POST` | `/controlador/proveedor.php?op=ObtenerPorCedula` | JWT + cuerpo cifrado: obtiene proveedor. |
| `POST` | `/controlador/proveedor.php?op=Insertar` | JWT + cuerpo cifrado: crea proveedor. |
| `POST` | `/controlador/proveedor.php?op=Actualizar` | JWT + cuerpo cifrado: actualiza proveedor. |
| `POST` | `/controlador/proveedor.php?op=Eliminar` | JWT + cuerpo cifrado: elimina proveedor. |
| `GET` | `/controlador/categoria.php` o `?id=1` | JWT: lista o consulta una categoría. |
| `POST` | `/controlador/categoria.php` | JWT: crea; JSON `{ "id": 2, "nombre": "..." }`. |
| `PUT` | `/controlador/categoria.php` | JWT: actualiza; JSON `{ "id": 2, "nombre": "..." }`. |
| `DELETE` | `/controlador/categoria.php?id=2` | JWT: elimina. |

Ejemplo autenticado para listar clientes:

```bash
curl http://127.0.0.1:8080/controlador/clientes.php?op=ObtenerTodos \
  -H "Authorization: Bearer <access_token>"
```

Los errores de validación usan códigos 4xx; los errores internos se registran en el log de PHP y responden `500` con un mensaje genérico. CORS solo permite el origen exacto de `CORS_ORIGIN`. Usa HTTPS fuera del desarrollo local; el cifrado de cuerpos no reemplaza TLS.

## Cifrado de cuerpos de proveedor

El formato anterior AES-256-ECB/base64 ya no es aceptado. Para cada solicitud de proveedor que lleva cuerpo, el cliente debe:

1. Derivar la llave AES como los 32 bytes del SHA-256 de la `llave` asignada a ese usuario.
2. Generar un IV aleatorio nuevo de 12 bytes y cifrar el JSON con AES-256-GCM y un tag de 16 bytes.
3. Enviar los tres componentes por separado, codificados en Base64:

   ```json
   {
     "iv": "<base64 de 12 bytes>",
     "tag": "<base64 de 16 bytes>",
     "ciphertext": "<base64 del texto cifrado>"
   }
   ```

En navegadores, Web Crypto devuelve el texto cifrado y el tag concatenados al usar GCM. Este helper los separa:

```javascript
const toBase64 = bytes => btoa(String.fromCharCode(...bytes));

async function encryptProviderBody(value, userKey) {
  const rawKey = await crypto.subtle.digest(
    "SHA-256",
    new TextEncoder().encode(userKey)
  );
  const key = await crypto.subtle.importKey(
    "raw",
    rawKey,
    { name: "AES-GCM" },
    false,
    ["encrypt"]
  );
  const iv = crypto.getRandomValues(new Uint8Array(12));
  const encryptedAndTag = new Uint8Array(await crypto.subtle.encrypt(
    { name: "AES-GCM", iv, tagLength: 128 },
    key,
    new TextEncoder().encode(JSON.stringify(value))
  ));
  const split = encryptedAndTag.length - 16;

  return {
    iv: toBase64(iv),
    ciphertext: toBase64(encryptedAndTag.slice(0, split)),
    tag: toBase64(encryptedAndTag.slice(split))
  };
}
```

Los cuerpos de clientes y categorías siguen siendo JSON sin cifrado adicional, pero requieren JWT. La identidad para obtener la llave de cifrado se toma del token; ya no se acepta el encabezado `cedula`.
