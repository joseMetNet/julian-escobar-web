<?php
/* Recibe el formulario «¿Tienes una historia que necesita música?», lo guarda y avisa por correo a Julián */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/bootstrap.php';
require __DIR__ . '/../privado/lib/correo.php';

$d = api_entrada();
if (!empty($d['web'])) api_responder(200, ['ok' => true]);          // campo trampa: lo llenan solo los robots
if (!limite_ok('contacto', 6, 3600)) api_responder(429, ['ok' => false, 'error' => 'Has enviado varios mensajes seguidos. Intenta de nuevo en un rato o escríbele por WhatsApp.']);

$m = [
    'nombre' => texto_limpio($d, 'nombre', 120),
    'correo' => texto_limpio($d, 'correo', 160),
    'tipo' => texto_limpio($d, 'tipo', 60),
    'fecha_entrega' => texto_limpio($d, 'fecha', 80),
    'mensaje' => texto_limpio($d, 'mensaje', 4000),
];
if (!$m['nombre'] || !$m['mensaje']) api_responder(422, ['ok' => false, 'error' => 'Escribe tu nombre y cuéntame del proyecto.']);
if ($m['correo'] && !filter_var($m['correo'], FILTER_VALIDATE_EMAIL)) api_responder(422, ['ok' => false, 'error' => 'Revisa el correo, parece que tiene un error.']);

$m['creado'] = ahora();
db()->prepare('INSERT INTO mensajes (creado, nombre, correo, tipo, fecha_entrega, mensaje, ip_hash) VALUES (?,?,?,?,?,?,?)')
    ->execute([$m['creado'], $m['nombre'], $m['correo'], $m['tipo'], $m['fecha_entrega'], $m['mensaje'], ip_hash()]);
$m['id'] = (int)db()->lastInsertId();
limite_registrar('contacto');

api_responder_y_seguir(['ok' => true]);
if (aviso_mensaje($m)) db()->prepare('UPDATE mensajes SET correo_enviado = 1 WHERE id = ?')->execute([$m['id']]);
