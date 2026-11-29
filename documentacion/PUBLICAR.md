# Publicar Koinonía

## 1. Preparar GitHub con una copia limpia

Guarda una copia de MongoDB, MySQL si ya lo usas, los materiales privados y la configuración de tu instalación. Para actualizar el repositorio sin mezclar dependencias, sesiones o claves de tu PC, trabaja en un **clon nuevo**. Conserva tu carpeta habitual para volver a ella.

```powershell
git clone https://github.com/naxooo10/Koinonia.git Koinonia-publicar
cd Koinonia-publicar
git switch -c lanzamiento-etapa3
```

En este clon, copia el contenido de la carpeta descomprimida que contiene `artisan`, incluyendo archivos con punto y la carpeta `.github`. Si trabajas desde PowerShell, ajusta la primera línea a tu ubicación:

```powershell
$paquete = 'C:\Descargas\Koinonia'
Get-ChildItem -LiteralPath $paquete -Force | Copy-Item -Destination . -Recurse -Force
git rm -r --ignore-unmatch -- app/Http/Controllers/ConsultaEtapa1Controller.php app/Http/Controllers/EjerciciosSqlController.php app/Http/Middleware/AccesoDemo.php app/Http/Middleware/CabecerasSeguridad.php config/demo.php routes/registro.php resources/views/consultas resources/views/panel/consultas.blade.php resources/views/welcome.blade.php resources/views/auth/enlace-registro.blade.php database/seeders/CasaIglesiaSeeder.php
git status --short
```

Los archivos retirados corresponden al producto anterior. Si mantienes informes históricos de la asignatura en el repositorio, identifícalos como tales y revisa que sus anexos sean aptos para hacerlos públicos. Comprueba que ningún `.env` real, volcado de BD, clave, material privado ni ZIP de tu PC esté preparado para subirse. Si alguno ya fue público o se incluyó en un commit anterior, revoca los secretos afectados y revisa el historial antes de hacer público el repositorio.

```powershell
git add .
git diff --cached --stat
git commit -m "Prepara Koinonía para la entrega final y simplifica el panel"
git push -u origin lanzamiento-etapa3
```

Abre un pull request hacia `main`. GitHub Actions prepara MySQL 8.4 y MongoDB 7 desechables, revisa dependencias, compila los activos, ejecuta las pruebas y comprueba el contenedor. Cuando el trabajo **tests** pase, integra el cambio. Mantén los commits reales del grupo.

## 2. Crear los servicios

| Servicio | Qué crear y qué guardar |
| --- | --- |
| MySQL administrado | Una instancia Aiven for MySQL u otro MySQL administrado con TLS. Crea una base dedicada y un usuario con permisos sobre ella para migraciones y operación. Copia host, puerto, nombre de base, usuario, contraseña y certificado CA. La oferta MySQL gratuita de Aiven fue retirada. Revisa el precio antes de contratar. |
| MongoDB Atlas | Un clúster, una base para Koinonía y un usuario con `readWrite` limitado a esa base. Guarda la URI del driver. Permite las IP de salida del hosting en Network Access. En una instalación restaurada comprueba que los documentos conservan sus identificadores numéricos originales. |
| Cloudflare R2 | Un bucket **privado** y una credencial S3 con lectura y escritura de objetos solo en él. Guarda endpoint S3, nombre del bucket, access key y secret key. Los miembros descargan mediante enlaces temporales emitidos después de validar sus permisos. |
| Resend | Verifica un dominio remitente siguiendo los registros DNS indicados por el proveedor. Crea una clave de envío y elige una dirección de ese dominio. El primer administrador y cada revisor deben controlar el buzón de su propia cuenta. |
| Render | Un **Web Service Docker de pago y siempre activo** conectado a `main`. La modalidad gratuita suspende servicios inactivos y bloquea el puerto SMTP 465 que usa este despliegue. Selecciona una región que también ofrezcan Atlas y MySQL en los planes que elegiste. |

Render ejecuta Laravel, Apache y la interfaz Blade juntos. Selecciona el mismo centro regional para las dos bases y la aplicación cuando esté disponible. Atlas Free sirve para una demostración si sus límites y tu estrategia de respaldo son suficientes. Para datos reales elige planes con respaldo recuperable, prueba la restauración y define quién atiende alertas.

Fuentes de los proveedores: [Render Free](https://render.com/docs/free), [regiones de Render](https://render.com/docs/regions), [Aiven MySQL](https://aiven.io/free-mysql-database-retired), [límites de Atlas](https://www.mongodb.com/docs/atlas/reference/free-shared-limitations/), [R2 con PHP](https://developers.cloudflare.com/r2/examples/aws/aws-sdk-php/), [SMTP de Resend](https://resend.com/docs/send-with-smtp).

## 3. Configurar las variables privadas

En **Render → Environment**, carga las claves de `.env.production.example`. Esta tabla indica de dónde sale cada valor. Los secretos se configuran en Render y en los proveedores que los emiten. GitHub Actions usa únicamente valores efímeros.

| Variables | Valor |
| --- | --- |
| `APP_NAME`, `APP_ENV`, `APP_LOCALE`, `APP_DEBUG` | `Koinonia`, `production`, `es`, `false`. |
| `APP_URL` | Origen HTTPS público exacto que usarán los visitantes, incluyendo el subdominio. |
| `APP_KEY` | Clave propia en formato `base64:`. En una instalación nueva, genera el valor en tu terminal privada con `php artisan key:generate --show` desde el proyecto con Composer instalado y un .env local. Guarda la clave de forma duradera. |
| `KOINONIA_JWT_KEY` | Secreto independiente. Genera 64 caracteres hexadecimales con `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`. |
| `APP_TRUSTED_PROXIES` | IP o rangos CIDR de los proxies de entrada confiables, separados por comas. Pídelos al hosting para tu servicio. Son distintos de las IP de salida que autorizas en Atlas. Si PHP termina TLS directamente, déjalo vacío. |
| `LOG_CHANNEL`, `LOG_LEVEL` | `stderr`, `warning`. |
| `DB_CONNECTION`, `MONGODB_URI`, `MONGODB_DATABASE` | `mongodb`, URI privada de Atlas y nombre exacto de la base. Codifica símbolos reservados en usuario/clave de la URI. Usa las opciones `serverSelectionTimeoutMS=2000` y `connectTimeoutMS=2000` para detectar cortes con rapidez. |
| `ETAPA3_SQL_CONNECTION` | `mysql`. |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Datos del usuario de aplicación MySQL. Usa los nombres y el puerto que entrega el proveedor. |
| `MYSQL_ATTR_SSL_CA` | Sube el certificado CA como **Secret File** llamado `mysql-ca.pem` e indica `/etc/secrets/mysql-ca.pem`. Exige TLS también en el servidor de base de datos. |
| `SESSION_LIFETIME`, `SESSION_COOKIE` | `120` minutos y `__Host-koinonia-session`. En producción Laravel cifra el contenido de sesión y lo guarda en MySQL. |
| `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT` | `smtp`, `smtps`, `smtp.resend.com`, `465`. |
| `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | `resend`, clave de envío, dirección del dominio verificado y `Koinonía`. |
| `MATERIALES_DISCO`, `R2_ENDPOINT`, `R2_BUCKET` | `r2`, endpoint S3 completo de tu cuenta R2 y nombre del bucket. |
| `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY` | Las dos partes de la credencial del bucket. |
| `SEED_ADMIN_EMAIL` | Correo real del administrador inicial en una instalación nueva. En producción el acceso se confirma en ese buzón. |
| `PORT` | Lo asigna Render. El script de arranque adapta Apache al valor recibido. |

Configura el dominio final antes de entregar accesos. Si al abrirlo el navegador redirige a la misma página repetidamente, revisa `APP_URL`, TLS y el proxy de entrada.

## 4. Construir e inicializar

- **Runtime:** Docker. **Dockerfile:** `./Dockerfile`. Directorio raíz del servicio: la carpeta del repositorio donde están `Dockerfile` y `artisan`. En el clon preparado arriba es la raíz.
- **Build y Start:** deja los reemplazos vacíos. El Dockerfile compila con `npm ci` y `npm run build`, instala PHP con `composer install --no-dev` y arranca Apache con `sh infra/start.sh`.
- **Health Check Path:** `/health`. **Auto-Deploy:** `After CI Checks Pass`.
- **Pre-Deploy Command:** `php artisan migrate --database=mysql --force && php artisan mongodb:indices`. Es seguro repetir las migraciones aplicadas y verificar los índices existentes. Si hay cuentas históricas con el mismo correo que solo difieren en mayúsculas, los índices pueden rechazar el despliegue. Identifica a sus dueños y resuelve el conflicto en la copia restaurada antes de continuar.

En una **base nueva**, abre la Shell del servicio tras el primer despliegue:

```sh
php artisan db:seed --force
php artisan koinonia:verificar-produccion
```

La primera orden crea roles y la cuenta inicial. La segunda revisa las tablas, la conexión MySQL cifrada, los roles y el acceso real a R2 mediante un archivo temporal. Para confirmar el correo pide un código desde el sitio y abre el buzón. Programa `php artisan schedule:run` cada minuto en un servicio de tareas con la misma imagen y variables para que Laravel ejecute la limpieza diaria de códigos y registros JWT vencidos.

**Si ya tienes datos**, ensaya primero sobre una restauración separada. Conserva las cuentas, roles, Casas y demás colecciones de MongoDB. Aplica la migración SQL adicional de identidades aunque ya existan las tablas de sesión. Las identidades se vinculan al entrar y las sesiones anteriores pueden requerir un nuevo código. Si tus materiales antiguos estaban en `storage/app/private/materiales_estudio`, conserva una copia de los archivos y sus nombres. Desde **Materiales → Editar** vuelve a subir cada original a R2 y comprueba la descarga con un participante antes de retirar el almacenamiento anterior. Un disco local del contenedor es temporal.

Fuentes: [despliegues](https://render.com/docs/deploys), [variables y archivos secretos](https://render.com/docs/configure-environment-variables), [comprobaciones de salud](https://render.com/docs/health-checks).

## 5. Aceptación y semana de evaluación

1. Desde otro equipo abre la URL pública y `/health`. Debes ver HTTPS válido, `status=ok` y ambas bases en `up`. Un fallo de conexión en cualquiera devuelve 503. El tiempo mostrado corresponde a la instancia actual.
2. Recorre las pruebas de [Entrega 3](ENTREGA-3.md) con un material pequeño y buzones controlados. Verifica que la sesión sigue funcionando después de un redespliegue y que el participante sigue descargando ese material.
3. Configura una comprobación HTTPS externa de `/health` con alerta a una persona del equipo. Contrasta el gráfico de disponibilidad con los logs del hosting. Supervisa cuotas de correo, archivos y bases. Mantén el servicio, los dominios y las suscripciones activos hasta al menos siete días después de la entrega.
4. Si una nueva versión falla, conserva las bases, archivos y claves. Para el cambio de código usa el último despliegue compatible que hayas probado. Verifica los permisos, el correo y una descarga después del retorno. Cualquier restauración de datos requiere revisar el respaldo y los cambios ocurridos desde su creación.
