# Koinonía · Proyecto final, Etapa 3

Koinonía ayuda a una comunidad a organizar sus Casas Iglesia. Una persona que se registra solicita acceso como participante. El administrador revisa la solicitud, asigna una Casa y decide quién puede liderarla. Cada líder puede llevar las reuniones y la asistencia de las Casas a su cargo. Los participantes consultan actividades y descargan los materiales que publica la administración.

## Qué cambió desde la etapa anterior

La administración encuentra **Gestión rápida** en la parte superior del inicio. Las consultas y ejercicios académicos se retiraron de la navegación y de las rutas. El informe de reuniones sigue disponible para filtrar por período, Casa, líder, integrante y cantidad de presentes. El participante puede descargar materiales. Las pantallas muestran confirmaciones, explican los errores y permiten reportar problemas desde el perfil. La navegación admite teclado y pantallas estrechas.

## Cómo cumple la plataforma cada requisito

| Requisito | Implementación y evidencia |
| --- | --- |
| Flujo de negocio completo | Registro, aprobación, perfil, asignación de roles y Casas, reuniones con asistencia, eventos, materiales e informes. Los avisos aparecen al guardar o corregir datos. |
| SQL y NoSQL simultáneos | MongoDB guarda usuarios, roles, Casas, reuniones, eventos, metadatos de materiales e incidencias. En producción, MySQL mantiene identidades de acceso, códigos temporales, registros de JWT, sesiones y caché. Una petición protegida comprueba al usuario de MongoDB y el estado de autorización SQL. |
| Verificación de usuarios mediante JWT | En producción, el usuario recibe un código de un solo uso por correo. Laravel valida el código y conserva el JWT firmado en la sesión cifrada del servidor. Comprueba firma, caducidad, identidad habilitada y registro de sesión en SQL al acceder a las rutas protegidas. El navegador recibe la cookie de sesión protegida con Secure, HttpOnly y SameSite. El código que introduce la persona sí viaja por HTTPS. |
| CRUD SQL en la app y API REST | MySQL guarda las **categorías de materiales**. El administrador las gestiona en `/materiales/categorias` y por la API JSON `/api/categorias-materiales`, protegida con sesión, CSRF y rol Administrador. Los materiales siguen en MongoDB y guardan `id_categoria`. Guía del video: `documentacion/GUION-VIDEO-CATEGORIAS.md`. |
| Consultas SQL parametrizadas | Los datos variables se envían mediante el constructor de consultas de Laravel. Las comprobaciones directas de conexión y cifrado usan sentencias fijas. Para explicarlo en la presentación, abre el método verificar de app/Services/SesionJwt.php y sigue la unión de sesión e identidad y sus condiciones. |
| Servicio adicional en la nube | Cloudflare R2 almacena los archivos en un bucket privado y entrega un enlace breve al usuario autorizado. El correo de acceso sale por SMTP mediante Resend. Las credenciales corresponden a cada instalación. |
| Observabilidad y operación | GET /health comprueba ambas bases y entrega su estado y el tiempo activo de la instancia. Devuelve 200 cuando ambas responden y 503 si alguna falla. Los logs de producción incluyen fecha, resultado y duración de peticiones. Administración puede consultar y resolver incidencias desde la aplicación. |
| Git, CI y despliegue | El repositorio incluye un Dockerfile y .github/workflows/ci.yml. La evaluación requiere el enlace al repositorio público, al menos cinco commits reales por integrante y el dominio público disponible hasta una semana después de la entrega. Verifica estos tres puntos al publicar. |

## Demostración con tres sesiones

Abre tres perfiles independientes del navegador. Ten a mano tres buzones de prueba que controles y un archivo de estudio apto para compartir.

1. **Administrador.** Entra con tu código, crea una Casa desde Gestión rápida y asigna un líder activo. Sube un material y comprueba que aparece en la lista.
2. **Participante.** En otro perfil crea una cuenta. Comprueba el aviso de revisión. Desde Administración aprueba la cuenta y asígnala a la Casa. Solicita el código por correo desde la sesión del participante y entra.
3. **Líder.** Registra una reunión en la Casa asignada y marca la asistencia. Crea un evento para esa Casa. En Administración abre Informes de reuniones, selecciona mes y año y verifica los presentes y pendientes.
4. **Participante.** Abre Materiales y descarga el archivo. Comprueba que el contenido coincide con el original. En Mi perfil reporta un problema y en Administración márcalo como resuelto. Una visita del participante a /usuarios debe mostrar acceso restringido.
5. **Operación.** Abre /health desde otro equipo. En el panel del hosting localiza la petición por su hora. Tras un redespliegue comprueba la descarga y el acceso con los datos de prueba.

## Qué se verificó al preparar el ZIP

- PHPUnit completó **93 pruebas con 459 aserciones**. Se utilizaron MongoDB 7 y MariaDB 11.8 con el controlador PDO MySQL. El flujo de CI está configurado para repetir la suite con MySQL 8.4 y MongoDB 7.
- El recorrido en Chromium cubrió aprobación y acceso por correo, creación de Casa, asignación de líder, reunión, asistencia, informe, evento, descarga con comparación del archivo, separación de permisos, reporte y resolución de incidencias y cierre de sesión. El correo se recibió en un servidor SMTP de prueba y la descarga se comprobó en un disco local aislado.
- Se comprobó el flujo en escritorio y la ausencia de desbordamiento horizontal en las pantallas móviles recorridas a 375 px. Queda por evaluar la interfaz con personas de la comunidad y tecnologías de asistencia.
- La salida de las auditorías de dependencias de Composer y npm en la preparación del proyecto no informó vulnerabilidades conocidas. Conviene volver a ejecutarlas en cada publicación.

## Evidencias que debe completar el equipo en producción

Sigue [Publicar Koinonía](PUBLICAR.md). Registra el commit desplegado, el resultado de GitHub Actions, las direcciones públicas del sitio y del repositorio, la fecha de entrega y la fecha hasta la que mantendrás el servicio. Revisa el historial real por integrante. Comparte con el profesor un mecanismo de acceso a cuentas de revisión con buzones que pueda usar. Reserva las cuentas con datos personales para sus titulares.

Guarda evidencia del correo entregado, una descarga privada de R2 y /health con ambas bases activas desde el dominio público. Adjunta el informe de reuniones sin datos personales de la comunidad. La disponibilidad de la semana se acredita con la monitorización del despliegue real.
