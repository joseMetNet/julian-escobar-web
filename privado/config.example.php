<?php
/* Configuración del panel de Julián Escobar.
   Copie este archivo como /home/SU_USUARIO/je-config.php (FUERA de public_html) y complete los datos.
   Nunca suba este archivo con contraseñas a GitHub. */
return [
    'sitio' => 'https://julianescobarcomposer.com',
    'zona_horaria' => 'America/Bogota',

    // Base de datos MySQL creada en cPanel → Bases de datos MySQL
    'db' => [
        'host' => 'localhost',
        'nombre' => 'USUARIO_julian',
        'usuario' => 'USUARIO_julian',
        'clave' => 'CAMBIE-ESTA-CLAVE',
    ],

    // Frase que se pide una sola vez en /admin/instalar.php para crear el primer administrador
    'clave_instalacion' => 'CAMBIE-ESTA-FRASE-LARGA',

    // Aviso por correo de cada mensaje del formulario
    'correo' => [
        'activo' => true,
        'para' => ['julianesco13@gmail.com'],
        // Buzón creado en cPanel → Cuentas de correo (ej.: web@julianescobarcomposer.com)
        'host' => 'mail.julianescobarcomposer.com',
        'puerto' => 465,
        'seguridad' => 'ssl',          // 'ssl' con 465 o 'tls' con 587
        'usuario' => 'web@julianescobarcomposer.com',
        'clave' => 'CLAVE-DEL-BUZON',
        'de_nombre' => 'Web Julián Escobar',
    ],

    // Google Analytics 4 en el panel (paso 7 de la guía). Déjelo vacío hasta tenerlo.
    'ga4' => [
        'property_id' => '',           // ID NUMÉRICO de la propiedad (Administrar → Detalles de la propiedad), no el G-...
        'credenciales' => '/home/SU_USUARIO/ga4-julian.json',
    ],
];
