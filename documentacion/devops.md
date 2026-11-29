# Despliegue y operación de Koinonía

## Orden de instalación

1. **MySQL.** Crea Aiven for MySQL Developer y elige una región disponible también en Render y Atlas. Busca primero Frankfurt (AWS eu-central-1) en los tres selectores. Confirma la disponibilidad en tu plan antes de crear los servicios. Crea una base y un usuario dedicado con permisos sobre esa base, incluidas las migraciones. Guarda host, puerto, base, usuario, contraseña y certificado CA de Aiven.
2. **MongoDB.** Crea un clúster Atlas M0 en la región acordada y un usuario con readWrite limitado a la base Koinonia. Restaura los datos existentes o inicializa la base según la guía de Etapa 3. En Network Access autoriza las IP de salida del servicio Render. Añade serverSelectionTimeoutMS=2000 y connectTimeoutMS=2000 a las opciones de la URI para acotar el tiempo de detección.
3. **Archivos y correo.** En Cloudflare crea un bucket R2 privado y una credencial S3 limitada a ese bucket. En Resend verifica el dominio remitente mediante los registros DNS indicados y crea una clave de envío. Los códigos de acceso requieren un buzón real.
4. **Web.** En Render crea un Web Service Docker de pago, conecta el repositorio y selecciona main. Configura la región, la ruta Dockerfile y el health check /health. El build usa el Dockerfile y el comando de inicio proviene de CMD. Puedes dejar vacíos los campos de sustitución. El contenedor adapta Apache a PORT. Blade y sus activos se publican en el mismo servicio.
5. **Variables.** Copia el bloque completo de .env.production.example en Environment del servicio y sustituye los valores de ejemplo. APP_URL debe ser el origen HTTPS real. Usa un Secret File llamado mysql-ca.pem con la CA de Aiven y configura MYSQL_ATTR_SSL_CA=/etc/secrets/mysql-ca.pem. Genera APP_KEY y KOINONIA_JWT_KEY una vez siguiendo etapa-3-produccion.md. Conserva DB_USERNAME y DB_DATABASE, los nombres de configuración usados por Laravel. En Render configura APP_TRUSTED_PROXIES según la red del proxy que recibe el tráfico.
6. **Primer lanzamiento.** En Pre-Deploy Command configura `php artisan migrate --database=mysql --force && php artisan mongodb:indices`. En una base nueva, inicializa después los roles y la cuenta administradora con SEED_ADMIN_EMAIL y `php artisan db:seed --force`. En una restauración revisa los datos antes de inicializar. Ejecuta `php artisan koinonia:verificar-produccion` en la Shell del servicio y prueba desde el dominio el envío de correo y la descarga. Programa `php artisan schedule:run` cada minuto en el servicio de tareas del hosting con la misma configuración. Considera su coste aparte.
7. **GitHub.** Publica los archivos en una rama y abre un PR hacia main. En Actions espera que pase el job tests. Configura el despliegue automático de Render en After CI Checks Pass. Una fusión a main vuelve a validar y despliega la versión aprobada. El workflow usa contraseñas ficticias para servicios efímeros y no necesita secretos de producción en GitHub.

## Dónde poner los valores

| Panel | Valores |
|---|---|
| GitHub Actions | Ningún secreto de producción. El YAML declara los valores exclusivos de CI. |
| Aiven | Base koinonia y usuario de aplicación. Copia los parámetros de conexión a DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME y DB_PASSWORD en Render. |
| Atlas | Base Koinonia, usuario, contraseña e IP autorizadas. Copia la cadena privada a MONGODB_URI en Render. MONGODB_DATABASE identifica la base de la aplicación. |
| Cloudflare R2 | Bucket privado y token de objetos. Copia R2_ENDPOINT, R2_BUCKET, R2_ACCESS_KEY_ID y R2_SECRET_ACCESS_KEY en Render. |
| Resend | Dominio verificado y API key. Copia la clave en MAIL_PASSWORD y el remitente verificado en MAIL_FROM_ADDRESS. Usa smtp.resend.com, puerto 465, usuario resend y esquema smtps. |
| Render | Todas las variables de .env.production.example y el Secret File con la CA. Render proporciona PORT. El frontend recibe únicamente los recursos públicos compilados. |

## Semana de revisión

Mantén la instancia web de pago, ambas bases y los proveedores activos hasta siete días después de la última entrega. Render Free se suspende con inactividad y bloquea SMTP en el puerto utilizado. Atlas Free puede pausarse tras 30 días sin actividad. Un plan siempre encendido reduce el riesgo de arranque en frío, pero una caída del proveedor o una cuota agotada todavía pueden interrumpir la plataforma.

Configura un monitor HTTPS externo sobre GET /health, por ejemplo cada cinco minutos, y una alerta al equipo después de dos fallos consecutivos. Prueba la alerta en staging. /up mide el arranque de Laravel. /health comprueba SELECT 1 y el comando ping de MongoDB de forma independiente y devuelve 503 si una conexión falla. uptime_seconds mide la instancia desde su arranque Docker y se reinicia al reemplazarla. El histórico del monitor permite calcular la disponibilidad observada a lo largo de toda la semana.

Las solicitudes de Apache escriben fecha, estado y duración en stdout. En producción Laravel usa el canal stderr y su formateador omite mensajes arbitrarios y datos de la solicitud. En Perfil → Reportar un problema, los usuarios autenticados envían incidencias a la colección incidencias. El equipo puede revisarlas en Atlas filtrando por estado abierta.

Referencias: https://render.com/docs/deploys · https://render.com/docs/regions · https://render.com/hosting/laravel · https://aiven.io/free-mysql-database-retired · https://www.mongodb.com/docs/atlas/pause-terminate-cluster/ · https://developers.cloudflare.com/r2/pricing/ · https://resend.com/pricing
