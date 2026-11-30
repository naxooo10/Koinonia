# Publicar Koinonía gratis

Alternativa sin costo a [PUBLICAR.md](PUBLICAR.md), pensada para la entrega y la semana de evaluación. Todos los servicios se crean sin tarjeta de crédito.

| Pieza | Servicio gratuito | Límite relevante |
| --- | --- | --- |
| App (Docker) | **Render**, instancia *Free* | Se duerme tras 15 min sin visitas; la primera visita tarda ~1 min. 750 h/mes. Sin SMTP, sin Pre-Deploy y sin Shell. |
| MongoDB | **MongoDB Atlas**, clúster *M0* | 512 MB. |
| MySQL | **TiDB Cloud Starter** (compatible con MySQL) | 5 GiB por instancia. Puerto 4000, TLS obligatorio. |
| Archivos | **Backblaze B2** (API S3) | 10 GB. |
| Correo | **Brevo** por API HTTP | 300 correos al día. |

Diferencias con PUBLICAR.md y por qué:

- **Correo por API, no SMTP:** Render Free bloquea los puertos 25, 465 y 587. `MAIL_MAILER=brevo` usa `app/Mail/BrevoTransport.php`, que envía por HTTPS.
- **Preparación al arrancar:** sin Pre-Deploy ni Shell, `infra/start.sh` ejecuta `migrate`, `mongodb:indices` y `db:seed` cuando `KOINONIA_PREPARAR_AL_ARRANCAR=1`. Las tres órdenes son idempotentes.
- **Archivos en B2:** se reutiliza el disco `r2` (S3). `R2_REGION` indica la región de B2.
- **Proxies:** `APP_TRUSTED_PROXIES=*` confía en el balanceador de Render, única entrada pública del servicio.

La plantilla completa de variables está en `documentacion/render-gratis.env.example`.

## 1. Código en GitHub

La rama con los cambios debe estar integrada en `main` (Pull Request con las pruebas en verde). Render despliega desde `main`.

## 2. MongoDB Atlas

1. Crea una cuenta en <https://www.mongodb.com/cloud/atlas/register> y un clúster **M0 (Free)**.
2. **Database Access → Add New Database User:** usuario y contraseña (solo letras y números evita tener que codificarla), rol *Read and write to any database* o `readWrite` sobre `Koinonia`.
3. **Network Access → Add IP Address → Allow access from anywhere (0.0.0.0/0).** Render Free no tiene IP de salida fijas.
4. **Connect → Drivers:** copia la URI y agrega al final `&serverSelectionTimeoutMS=2000&connectTimeoutMS=2000`. Esa URI va en `MONGODB_URI`.

## 3. TiDB Cloud Starter (MySQL)

1. Crea una cuenta en <https://tidbcloud.com> y una instancia **Starter** compatible con **MySQL**, en una región de AWS cercana (por ejemplo `us-east-1`).
2. En **Connect**, genera la contraseña y anota *Host*, *Port* (4000) y *User* (tiene la forma `xxxx.root`).
3. Abre **SQL Editor** y ejecuta: `CREATE DATABASE koinonia;`
4. Valores: `DB_HOST`, `DB_PORT=4000`, `DB_DATABASE=koinonia`, `DB_USERNAME`, `DB_PASSWORD` y `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt` (certificados del sistema de la imagen Docker).

## 4. Backblaze B2

1. Crea una cuenta en <https://www.backblaze.com/sign-up/cloud-storage>.
2. **Buckets → Create a Bucket:** nombre único, **Private**. Anota el **Endpoint** (por ejemplo `s3.us-east-005.backblazeb2.com`).
3. **Application Keys → Add a New Application Key:** acceso *Read and Write* solo a ese bucket. Copia `keyID` y `applicationKey` (esta última se muestra una sola vez).
4. Valores: `R2_ENDPOINT=https://<endpoint>`, `R2_REGION=<parte de la región del endpoint, p. ej. us-east-005>`, `R2_BUCKET`, `R2_ACCESS_KEY_ID=<keyID>`, `R2_SECRET_ACCESS_KEY=<applicationKey>`.

## 5. Brevo

1. Crea una cuenta en <https://www.brevo.com>.
2. **Senders, Domains & Dedicated IPs → Senders → Add a sender:** usa un correo que controles y confírmalo desde el enlace que llega a ese buzón. Ese correo va en `MAIL_FROM_ADDRESS`.
3. **SMTP & API → API Keys → Generate a new API key.** Va en `BREVO_API_KEY`.

## 6. Claves propias

En tu PC, dentro del proyecto:

```powershell
php artisan key:generate --show                       # APP_KEY (incluye "base64:")
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"     # KOINONIA_JWT_KEY
```

Guárdalas en un lugar seguro: si cambias `APP_KEY`, se pierden las sesiones.

## 7. Render

1. Crea una cuenta en <https://render.com> con GitHub y autoriza el repositorio.
2. **New → Web Service →** el repositorio, rama `main`, **Language: Docker**, **Instance Type: Free**.
3. **Environment:** carga todas las variables de `documentacion/render-gratis.env.example` con tus valores. `APP_URL` es la dirección `https://<nombre>.onrender.com` que Render muestra al crear el servicio; si cambia, actualízala y redespliega.
4. **Advanced → Health Check Path:** `/health`.
5. **Create Web Service.** El primer build tarda varios minutos. En **Logs** verás las migraciones, los índices y la siembra antes de que Apache arranque.

## 8. Comprobar

1. Abre `https://<nombre>.onrender.com/health`: debe mostrar `status: ok` con `sql` y `mongodb` en `up`.
2. Entra con `SEED_ADMIN_EMAIL`: pide el código, revísalo en el buzón y accede.
3. Crea una categoría, sube un material pequeño y descárgalo.

Si algo falla, revisa **Logs** en Render: el error de la base, del correo o de B2 aparece ahí.

## Semana de evaluación

El servicio gratuito se duerme sin visitas. Antes de que el profesor revise, abre la URL para despertarlo, o configura un monitor gratuito (por ejemplo UptimeRobot) que consulte `/health` cada 10 minutos; con una sola app, las 750 h/mes alcanzan.
