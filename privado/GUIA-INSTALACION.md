# Julián Escobar — Instalación en BanaHosting (página + panel administrador)

Tiempo estimado: 30 a 45 minutos. Todo se hace desde **cPanel**.

El zip trae:

- `public_html/`: la página, el panel (`/admin`), el formulario (`/api`) y la carpeta `subidas` donde quedan las fotos y videos que se suben desde el panel.
- `je-config.php`: configuración con las claves. **No va dentro de public_html.**
- Esta guía.

## Qué hace

- **Formulario de contacto**: cada mensaje se guarda en el panel y llega automáticamente por correo a **julianesco13@gmail.com** (responder ese correo le escribe directo a la persona). El visitante ve «¡Gracias! Tu mensaje le llegó a Julián» y un enlace por si prefiere WhatsApp.
- **https://julianescobarcomposer.com/admin/** pide usuario y contraseña. El menú tiene:
  - **General**: Inicio (resumen) y Mensajes del formulario (bandeja, archivo, nota interna, búsqueda y descarga a Excel).
  - **Contenido de la página**: Portafolio de videos, Discografía (SoundCloud), Proyectos, Servicios, Agenda y Franja de logros. En cada una se agrega, edita, oculta, borra y ordena con flechas. Las fotos se suben desde el celular o el computador y se optimizan solas.
  - **Medición**: Google Analytics (visitantes, visitas, de dónde llegan, ciudades, países, dispositivos, días y horas, y los clics a WhatsApp, SoundCloud, videos y mensajes).
  - **Ajustes**: Usuarios (Administrador o Editor de contenido) y Mi cuenta (cambiar contraseña).

## 1. Versión de PHP

cPanel → **MultiPHP Manager** (o «Select PHP Version») → **PHP 8.1 o superior** (ideal 8.2 / 8.3).
Extensiones activas: **pdo_mysql**, **gd**, **curl**, **openssl**, **mbstring**, **fileinfo** (normalmente ya vienen).

## 2. Base de datos

cPanel → **Bases de datos MySQL**:

1. Cree la base `julian` (queda con prefijo, ej. `usuario_julian`).
2. Cree un usuario `julian` con una contraseña larga (use el generador).
3. «Agregar usuario a la base de datos» → marque **TODOS LOS PRIVILEGIOS**.

No hay que importar nada: el panel crea las tablas y carga el contenido actual de la página la primera vez.

## 3. Buzón para enviar los avisos

cPanel → **Cuentas de correo** → cree `web@julianescobarcomposer.com` con una contraseña larga. Ese buzón es el que **envía** los avisos; los recibe julianesco13@gmail.com.
En «Conectar dispositivos» (Connect Devices) verifique el **servidor SMTP** (normalmente `mail.julianescobarcomposer.com`, puerto **465**, SSL).

## 4. Archivo de configuración

1. Abra `je-config.php` con el Bloc de notas y complete:
   - `db`: nombre de la base, usuario y contraseña del paso 2 (con el prefijo).
   - `correo`: `usuario` y `clave` del buzón del paso 3 (y `host` si cPanel muestra otro).
   - `clave_instalacion` ya trae una frase segura: guárdela para el paso 6.
2. Administrador de archivos → suba `je-config.php` a la **carpeta de inicio** (la que contiene `public_html`, ej. `/home/usuario/`). **No** dentro de `public_html`.

## 5. Subir la página

1. Administrador de archivos → `public_html`. Active «Mostrar archivos ocultos» (Configuración, arriba a la derecha).
2. Si hay algo anterior, comprímalo y descárguelo como copia, y bórrelo (no toque `cgi-bin` ni `.well-known`).
3. Suba el zip, extráigalo y mueva **todo el contenido** de la carpeta `public_html` del zip a su `public_html` (incluidos `.htaccess` y `.user.ini`).
4. **Dominio**: en Cloudflare, en los DNS de julianescobarcomposer.com, deje el registro **A** de `@` apuntando a la **IP compartida** de BanaHosting (cPanel la muestra en la columna derecha como «Dirección IP compartida») y un **CNAME** `www` → `julianescobarcomposer.com`. Borre los registros que apuntaban a Vercel (216.198.79.1 y el CNAME vercel-dns). Para que salga el SSL, póngalos primero en «Solo DNS» (nube gris).
5. cPanel → **SSL/TLS Status** → «Run AutoSSL». Abra https://julianescobarcomposer.com y verifique el candado. Ya con el candado puede activar la nube naranja de Cloudflare si quiere (modo SSL «Completo/Full»).

## 6. Crear el administrador

1. Abra **https://julianescobarcomposer.com/admin/**. La primera vez lo lleva a «Crear el administrador».
2. Escriba la `clave_instalacion`, el nombre, un usuario (ej. `julian`) y una contraseña de al menos 10 caracteres con letras y números.
3. En **Usuarios** puede crear más cuentas (por ejemplo una de MetNet como Administrador y la de Julián como Editor de contenido, o ambas como Administrador).

## 7. Prueba completa

1. En la página, llene el formulario de contacto y envíelo. Debe salir «¡Gracias!…», aparecer en **Mensajes del formulario** y llegar el correo a julianesco13@gmail.com (revise Spam la primera vez y márquelo como «No es spam»).
2. En el panel → Proyectos → **+ Agregar proyecto**, suba un póster y guarde. Recargue la página: la tarjeta sale de primera. Luego elimínela o tóquela con «Ocultar».
3. Si en el mensaje aparece «Aviso por correo: No salió», revise el usuario/clave/host del buzón en `je-config.php`.

## 8. Google Analytics en el panel (opcional, gratis)

La página ya mide con la etiqueta de Google **GTM-TZ4T9CW8** (envía a **G-NS068KKNSY**) y manda estos eventos: mensaje_enviado, clic_whatsapp, video_obra, clic_soundcloud, clic_redes y descarga_resena. Para ver las cifras dentro del panel:

1. Entre a https://console.cloud.google.com con la cuenta de Google dueña de Analytics. Cree un proyecto (ej. «Panel Julián Escobar»).
2. **APIs y servicios** → **Biblioteca** → **Google Analytics Data API** → **Habilitar**.
3. **APIs y servicios** → **Credenciales** → **Crear credenciales** → **Cuenta de servicio** (nombre `panel-julian`) → Listo.
4. Abra la cuenta de servicio → **Claves** → **Agregar clave** → **JSON**. Se descarga un archivo.
5. Renómbrelo `ga4-julian.json` y súbalo a la **carpeta de inicio** (junto a `je-config.php`, fuera de `public_html`).
6. Copie el correo de la cuenta de servicio (termina en `iam.gserviceaccount.com`).
7. Google Analytics → **Administrar** → **Gestión del acceso a la propiedad** → **+** → pegue ese correo con rol **Lector**.
8. Analytics → Administrar → **Detalles de la propiedad** → copie el **ID DE LA PROPIEDAD** (solo números, ej. `512345678`; no es el G-…).
9. En `je-config.php`, sección `ga4`: ponga el número en `property_id` y en `credenciales` la ruta completa del JSON (ej. `/home/usuario/ga4-julian.json`).
10. Panel → **Google Analytics**. Las cifras se refrescan cada hora; los eventos nuevos aparecen 24 a 48 horas después.

## Seguridad que ya trae

- Contraseñas cifradas (bcrypt), mínimo 10 caracteres con letras y números.
- Bloqueo de 15 minutos tras 5 intentos fallidos desde el mismo equipo (8 con el mismo usuario). Registro de ingresos en **Usuarios**.
- La sesión se cierra tras 1 hora sin uso y siempre a las 12 horas. Cambiar contraseña, rol o desactivar a alguien cierra sus sesiones.
- Protección CSRF, cookies seguras, el panel no aparece en Google, `privado` no se abre desde la web y en `subidas` no se puede ejecutar código.
- El formulario tiene campo trampa contra robots y límite de 6 mensajes por hora por visitante.

## Problemas frecuentes

- **«Falta el archivo de configuración je-config.php»**: no está en la carpeta de inicio o tiene otro nombre.
- **La página se ve pero el panel da error de base**: revise nombre, usuario y contraseña con el prefijo de cPanel y los privilegios.
- **«El archivo supera el límite de subida del hosting»** al subir un video: confirme que `.user.ini` quedó en `public_html`, o en cPanel → **MultiPHP INI Editor** suba `upload_max_filesize` a 80M y `post_max_size` a 90M. Los videos ideales: MP4 720p de menos de 40 MB.
- **Olvidé la contraseña del único administrador**: en phpMyAdmin vacíe la tabla `usuarios` (no borra mensajes ni contenido) y repita el paso 6.
