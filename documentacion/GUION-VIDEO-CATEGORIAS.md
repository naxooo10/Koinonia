# Guía para grabar: CRUD SQL (categorías) y CRUD MongoDB (reuniones)

En el video se muestran peticiones reales, con el inicio de sesión real de la app. No hace falta un token aparte: las peticiones salen desde el navegador con la sesión iniciada y llevan su token CSRF.

**Fuera de la grabación:** contraseñas, códigos de acceso, cookies y tokens. Inicia sesión antes de empezar a grabar. En la pestaña *Network* no abras las cabeceras de la petición (*Request Headers*), porque ahí aparecen la cookie y el token. Muestra solo *Payload* y *Response*.

## 1. Preparación (Windows PowerShell, una sola vez)

En la carpeta del proyecto:

```powershell
# 1. Base SQL local (MySQL o MariaDB). Crea las dos bases desde tu cliente SQL:
#    CREATE DATABASE koinonia;          -- la que usa la app
#    CREATE DATABASE koinonia_testing;  -- la que usan las pruebas

# 2. En .env (no se sube al repositorio):
#    ETAPA3_SQL_CONNECTION=mysql
#    DB_HOST=127.0.0.1
#    DB_PORT=3306
#    DB_DATABASE=koinonia
#    DB_USERNAME=<tu usuario>
#    DB_PASSWORD=<tu clave>

php artisan config:clear
php artisan migrate --database=mysql
php artisan migrate:status --database=mysql   # debe aparecer create_categorias_materiales_table como "Ran"
php artisan mongodb:indices                    # agrega el índice materiales_id_categoria
php artisan serve
```

Para deshacer solo esta migración: `php artisan migrate:rollback --database=mysql --step=1`.

Comprueba `http://127.0.0.1:8000/health`: debe mostrar `"sql": "up"` y `"mongodb": "up"`.

## 2. Pruebas automáticas (PowerShell)

```powershell
# Con SQLite en memoria para SQL (rápido) y MongoDB local (Koinonia_testing):
php artisan test --filter="CategoriasMaterialesTest|ReunionesMongoCrudTest"

# Contra MySQL real (base koinonia_testing en 127.0.0.1), igual que el CI:
$env:KOINONIA_TEST_MYSQL = "1"
$env:DB_HOST = "127.0.0.1"
php artisan test
Remove-Item Env:KOINONIA_TEST_MYSQL
```

Las pruebas necesitan MongoDB en `127.0.0.1:27017`. Usan la base `Koinonia_testing`, no tus datos reales.

## 3. Ventanas abiertas antes de grabar

1. El navegador con la app, con la sesión iniciada como **Administrador**, en `/materiales/categorias`.
2. DevTools (F12) con las pestañas **Console** y **Network** visibles.
3. El cliente SQL (MySQL Workbench, HeidiSQL o DBeaver) con esta consulta lista:
   `SELECT * FROM categorias_materiales ORDER BY id;`
4. **MongoDB Compass** abierto en la base `Koinonia`, colección `reuniones`.

## 4. CRUD SQL: categorías de materiales (≈ 4 min)

Pega este bloque una vez en la consola. Lee el token CSRF de un formulario de la página y no lo muestra:

```js
var csrf = document.querySelector('input[name="_token"]').value;
var api = async (metodo, ruta, cuerpo) => {
  const r = await fetch(ruta, {
    method: metodo,
    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
    body: cuerpo ? JSON.stringify(cuerpo) : undefined,
  });
  const texto = await r.text();
  console.log(metodo, ruta, '→', r.status, texto ? JSON.parse(texto) : '(sin cuerpo)');
  return texto ? JSON.parse(texto) : null;
};
```

Después de cada paso, ejecuta el `SELECT` en el cliente SQL para mostrar el cambio.

| Paso | En la consola | Respuesta esperada | En MySQL |
| --- | --- | --- | --- |
| 0. Antes | — | — | `SELECT`: la categoría de prueba no existe |
| 1. Crear | `var c = await api('POST', '/api/categorias-materiales', {nombre: 'Prueba video', descripcion: 'Categoría de demostración'})` | `201` con `data.id` | Aparece la fila nueva |
| 2. Leer | `await api('GET', '/api/categorias-materiales')` y `await api('GET', '/api/categorias-materiales/' + c.data.id)` | `200` con la lista y el detalle | Coinciden con la tabla |
| 3. Actualizar | `await api('PATCH', '/api/categorias-materiales/' + c.data.id, {nombre: 'Prueba video editada'})` | `200` con el nombre nuevo | Cambian `nombre` y `updated_at` |
| 4. Caso de error | `await api('POST', '/api/categorias-materiales', {nombre: 'prueba VIDEO editada'})` | `422`: «Ya existe una categoría con ese nombre» | No se agrega ninguna fila |
| 5. Eliminar | `await api('DELETE', '/api/categorias-materiales/' + c.data.id)` | `204 (sin cuerpo)` | La fila desaparece |
| 6. Error 404 | `await api('GET', '/api/categorias-materiales/' + c.data.id)` | `404` «La categoría no existe.» | — |

**Error opcional (409):** crea una categoría, sube un material con ella desde `/materiales/crear` y pide `DELETE`. Responde `409` con `materiales_asociados: 1`, y la fila sigue en MySQL.

**Error opcional (401):** abre una ventana privada sin iniciar sesión y visita `/api/categorias-materiales`. Responde `401`.

### Lo mismo desde la interfaz (≈ 1 min)

En `/materiales/categorias`: crea, renombra y elimina una categoría con los formularios. Después, en `/materiales/crear`, elige la categoría en la lista y sube un material. Explica que **la categoría vive en MySQL y el material en MongoDB, enlazado por `id_categoria`**. Muestra en Compass el documento de `materiales_estudio` con su `id_categoria`.

## 5. CRUD MongoDB: reuniones (≈ 3 min)

Inicia sesión como **Líder** antes de grabar y abre `/reuniones/crear`. Necesitas el `id_casa` de una Casa a cargo del líder y el `_id` de un integrante de esa Casa; los dos se ven en Compass (`casas_iglesia` y `usuarios`). Vuelve a pegar el bloque `api` en la consola de esta sesión.

```js
var casa = 1;        // _id de la Casa a cargo del líder
var integrante = 20; // _id de un integrante de esa Casa
var r = await api('POST', '/reuniones', {
  id_casa: casa, fecha: '2026-11-26', tema: 'Reunión de prueba video',
  asistencia: [{ usuario_id: integrante, estado: 'presente' }],
});
```

| Paso | Acción | Respuesta | En Compass (`reuniones`) |
| --- | --- | --- | --- |
| 1. Crear | El `POST` de arriba | `201` con `id_reunion` | Refresca: aparece el documento con su `asistencia` |
| 2. Leer | Abre `/reuniones` en el navegador | La reunión aparece en la tabla | El mismo documento |
| 3. Actualizar | `await api('PATCH', '/reuniones/' + r.id_reunion, {fecha: '2026-11-26', tema: 'Reunión editada', asistencia: [{usuario_id: integrante, estado: 'ausente', justificacion: 'Viaje'}]})` | `200` | Cambian `tema` y `asistencia` |
| 4. Caso de error | `await api('POST', '/reuniones', {id_casa: casa, fecha: '2026-11-26', tema: '', asistencia: []})` | `422` | Sin cambios |
| 5. Eliminar | `await api('DELETE', '/reuniones/' + r.id_reunion)` | `200` con `mensaje` | El documento desaparece |

## 6. Cierre

Abre `/health` para mostrar que la app trabaja con las dos bases a la vez. Resume qué guarda cada una: **MySQL** guarda las categorías, las sesiones y los códigos de acceso. **MongoDB** guarda los usuarios, las Casas, las reuniones, los eventos y los materiales.

Recuerda: no cortes el video dentro de una operación del CRUD.
