# Koinonía · Etapa 3

## Arquitectura

| Módulo | Implementación |
| --- | --- |
| Comunidad y permisos | MongoDB mantiene usuarios, estado, roles, Casas Iglesia, eventos, reuniones, asistencia y metadatos de materiales. |
| Inicio de sesión | Producción valida un código de correo de un solo uso. SQL conserva su huella, vencimiento e intentos. El servidor vuelve a comprobar que el usuario esté activo en MongoDB. |
| Sesiones | Tras autenticar, Laravel genera un JWT y lo almacena en una sesión cifrada del lado del servidor. En cada ruta protegida el servidor verifica firma, emisor, audiencia, vencimiento y coincidencia entre usuario y registro SQL activo. |
| Navegador | Cookie opaca `HttpOnly`, `Secure`, `SameSite=Lax`. El formulario de producción solicita el correo y el código. El código se ve en el POST de quien lo está enviando y sirve una vez. El JWT queda en el servidor. |
| Materiales | R2 privado guarda PDF, documentos y audio MP3 de hasta 30 MiB. La descarga requiere sesión y rol, y redirige a una URL firmada de archivo que vence en tres minutos. Los nombres y categorías siguen en MongoDB. |
| Errores y avisos | Páginas de error y toasts existentes. Producción desactiva el detalle de excepciones en las respuestas y registra el tipo y la ubicación del fallo sin incluir su mensaje ni el cuerpo de la solicitud. |

El acceso por correo depende de la seguridad del buzón. Las cuentas ya activas pueden usarlo con el correo registrado. Las cuentas nuevas siguen pendientes hasta que un administrador las active. La contraseña se conserva para los flujos de cuenta existentes y para el acceso local. La variante de video de 500 MB del Control 3 requiere otro flujo de carga y queda fuera de la configuración actual de materiales.

Las consultas SQL de la aplicación utilizan el Query Builder de Laravel con parámetros enlazados. Los nombres de tablas y columnas son constantes. Los archivos SQL históricos en `database/sql` se conservan como material de la etapa relacional. Los ejercicios del panel consultan MongoDB. Contrasta el término «enmascaradas» con la diapositiva del curso si el profesor lo usa para un mecanismo específico.

## Variables de producción

Parte de `.env.production.example`. Configura estos valores como variables del servicio o secretos del hosting.

| Grupo | Variables |
| --- | --- |
| Sitio | `APP_NAME`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` con el origen HTTPS público y `APP_KEY`. |
| Proxy | `APP_TRUSTED_PROXIES` con los CIDR/IP del proxy documentados por el hosting, separados por comas. Se deja vacío si PHP recibe HTTPS directamente. |
| MongoDB | `DB_CONNECTION=mongodb`, `MONGODB_URI`, `MONGODB_DATABASE`. |
| MySQL | `ETAPA3_SQL_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. Define `MYSQL_ATTR_SSL_CA` si el proveedor requiere una CA propia. |
| JWT y sesión | `KOINONIA_JWT_KEY` son 32 bytes aleatorios en hexadecimal, distintos de `APP_KEY`. `SESSION_LIFETIME=120` y `SESSION_COOKIE=__Host-koinonia-session`. Las sesiones y la caché en SQL se activan con `APP_ENV=production`. |
| SMTP | `MAIL_SCHEME=smtps`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` y `MAIL_FROM_NAME`. El ejemplo usa Resend por el puerto 465 con remitente de dominio verificado. El hosting debe permitir esa salida SMTP. |
| R2 | `MATERIALES_DISCO=r2`, `R2_ENDPOINT` con el endpoint S3 de la cuenta, `R2_BUCKET`, `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`. Usa permisos de lectura y escritura limitados al bucket privado. |
| Operación | `LOG_CHANNEL=stderr`, `LOG_LEVEL=warning`. `SEED_ADMIN_EMAIL` solo al crear la primera cuenta en una base nueva. `SEED_PASSWORD` es opcional. |

En un entorno nuevo puedes generar `APP_KEY` con `php artisan key:generate --show` y `KOINONIA_JWT_KEY` con `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`. Mantén las claves persistentes entre despliegues. El repositorio público debe contener ejemplos sin secretos.

## Despliegue

1. Crea una base MySQL, una base MongoDB y un bucket R2 privado. Configura el remitente SMTP con DNS verificado. Para conservar datos de una instalación anterior, respalda MongoDB y sus archivos y restaura la información antes de abrir el sitio.
2. Despliega este código con el `Dockerfile` o con PHP 8.4, Composer, PDO MySQL y `ext-mongodb` 1.21.5. Con el Dockerfile, el servicio HTTP escucha en el puerto 80 y el hosting termina TLS. Configura redirección a HTTPS en el proxy. El directorio público es `public/`. PHP necesita aceptar al menos 30 MiB por archivo y 32 MiB por solicitud. Los activos del sitio están en `public/`.
3. En un hosting sin Docker ejecuta `composer install --no-dev --prefer-dist --optimize-autoloader`. Ejecuta los siguientes comandos desde el servicio con sus variables de producción. Usa el mismo usuario que PHP para generar las cachés o conserva los permisos de escritura en `storage/` y `bootstrap/cache/`.

   ```bash
   php artisan config:clear
   php artisan migrate --database=mysql --force
   php artisan mongodb:indices
   ```

4. En una instalación vacía, ejecuta `php artisan db:seed --force` con `SEED_ADMIN_EMAIL` configurado. Para una base restaurada donde solo falte el administrador inicial, usa `php artisan db:seed --class=UsuarioSeeder --force`. Los revisores necesitan acceso a buzones de prueba o un correo suyo para recibir códigos.
5. Ejecuta `php artisan koinonia:verificar-produccion`, luego `php artisan config:cache` y `php artisan view:cache`. Usa `/up` para comprobar que Laravel arranca y `/salud` para comprobar las dos bases. Ejecuta `php artisan schedule:run` cada minuto con el scheduler del hosting para eliminar diariamente códigos y JWT vencidos.
6. Los registros anteriores de materiales sin disco registrado buscan el archivo en `storage/app/private/materiales_estudio/`. Restaura esos archivos en un volumen persistente o reemplázalos desde Administrador → Materiales para que las versiones nuevas queden en R2.

El frontend y Laravel comparten origen. CORS toma el origen exacto de `APP_URL` para las rutas de lectura configuradas. Los formularios de sesión siguen protegidos por CSRF.

## Pruebas de aceptación

| Prueba | Resultado esperado |
| --- | --- |
| Abrir el dominio desde otro equipo y consultar `/up` y `/salud` | HTTPS válido. Ambas rutas responden 200 con los servicios disponibles. |
| Crear una cuenta, aprobarla como administrador y solicitar un código | Registro pendiente, aprobación funcional y recepción del código real. Un código incorrecto, vencido o reutilizado no concede una sesión. |
| Revisar DevTools durante el acceso | El POST envía correo o código de un solo uso. Las respuestas, DOM, consola y Web Storage carecen de JWT y de contraseña de inicio. La cookie de sesión tiene los atributos previstos. |
| Cerrar sesión y volver a abrir el panel | Laravel invalida la sesión y elimina el registro JWT activo en SQL. El sitio vuelve a pedir acceso. |
| Editar perfil y probar los tres roles | Administración gestiona cuentas, Casas y materiales. Liderazgo registra reuniones de sus Casas y su asistencia. Participante consulta sus Casas, eventos y materiales. |
| Subir, descargar, reemplazar y eliminar un material | La descarga requiere acceso en Laravel. R2 conserva el objeto privado y sirve el archivo con una URL temporal. Los cambios generan toast verde y las validaciones o errores, toast rojo. |
| Consultar informes y probar estados vacíos | Los informes se construyen desde MongoDB y las pantallas con cero resultados muestran su estado vacío. |
| Revisar entregables | Informe actualizado con evidencias reales, GitHub público, cinco commits reales por integrante y sitio disponible hasta una semana después de la última entrega. |

Para respaldar la revisión de la aplicación, ejecuta `php artisan test` y `composer audit --locked`. El workflow de GitHub ejecuta la suite con MongoDB y verifica JWT, códigos y materiales contra MySQL de prueba. Las verificaciones con el dominio y los proveedores reales se realizan tras el despliegue.
