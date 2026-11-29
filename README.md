# Koinonía

Aplicación para organizar Casas Iglesia, reuniones, asistencia, eventos y materiales de estudio. Al abrir el sitio, cada persona ve las acciones de su rol.

## Empezar

1. **Descomprime el ZIP en una carpeta nueva.** La carpeta correcta contiene `artisan`, `Dockerfile`, `composer.lock` y este documento. Conserva tu instalación anterior hasta probar la nueva.
2. **Para publicar**, sigue [Publicar paso a paso](documentacion/PUBLICAR.md). El alojamiento construye la aplicación completa desde GitHub. Laravel sirve tanto la web como el backend.
3. **Para la presentación**, abre [Entrega 3 y pruebas](documentacion/ENTREGA-3.md). Ahí están el recorrido de los tres roles, los resultados comprobados y la evidencia que falta recoger en el dominio público.

Este ZIP contiene el código y las versiones de sus dependencias. Composer y npm las instalan durante la construcción. Las cuentas y materiales de tu instalación anterior viven en sus bases y en su almacenamiento privado. Respáldalos por separado. Tu archivo de configuración local también se conserva aparte.

## Primer ingreso en el sitio publicado

Usa el **buzón real** que configuraste como administrador. En **Iniciar sesión**, escribe su dirección, pulsa **Enviar código**, abre el correo e introduce los ocho dígitos. El código dura diez minutos. Si pides otro desde esa ventana, usa el más reciente.

- **Administración.** Gestión rápida permite crear Casas, registrar personas, crear eventos, subir materiales y consultar informes. En **Usuarios** aparecen primero las personas pendientes de aprobación. Abre **Revisar y aprobar** para darles acceso. Desde **Editar** puedes asignar su rol y sus Casas.
- **Liderazgo.** Para registrar reuniones, la persona necesita el rol **Líder** y una Casa activa bajo su responsabilidad. Asigna al responsable en **Casas Iglesias → Editar**. En la sesión del líder, abre **Registrar reunión**, elige la Casa y carga sus integrantes.
- **Participantes.** Pueden ver sus Casas, reuniones próximas, eventos disponibles y descargar materiales. Desde el menú de su nombre pueden abrir **Mi perfil → Reportar un problema**. Administración recibe el aviso en **Problemas reportados**.

## Probar en tu computador

Necesitas PHP 8.4, Composer 2, la extensión de MongoDB 1.21.5, PDO MySQL y PDO SQLite, Node 24, npm y MongoDB. Docker instala las dependencias de ejecución en la nube. Los pasos siguientes son para **una base de desarrollo nueva**.

1. Abre la carpeta en VS Code. En PowerShell ejecuta `Copy-Item .env.example .env`. Si ya tienes un archivo local, guárdalo antes y revisa sus valores.
2. En el archivo recién creado, configura `MONGODB_URI`, `MONGODB_DATABASE`, `SEED_ADMIN_EMAIL` y una `SEED_PASSWORD` de uso local. En producción se ingresa con un código por correo.
3. En la terminal de esa carpeta ejecuta:

```powershell
composer install
php artisan key:generate
php artisan mongodb:indices
php artisan db:seed
npm ci
npm run build
php artisan serve
```

4. Abre la dirección que imprime Laravel y entra con la cuenta configurada. Se crean los roles y la cuenta administradora inicial. Las Casas y las demás personas se incorporan desde el panel. Para ensayar los servicios de producción, usa una instalación de prueba con las variables y migraciones de la guía de publicación.

Si cambias variables y sigues viendo la configuración anterior, ejecuta `php artisan config:clear`. Regenera la clave de la aplicación únicamente al crear una instalación.
