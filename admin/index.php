<?php
/* Panel Julián Escobar — inicio: resumen de mensajes, secciones y visitas */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
require __DIR__ . '/../privado/lib/ga4.php';
$u = requiere_login();
contenido_sembrar();

$noLeidos = (int)db()->query('SELECT COUNT(*) FROM mensajes WHERE leido = 0 AND archivado = 0')->fetchColumn();
$mes = (int)db()->query("SELECT COUNT(*) FROM mensajes WHERE creado >= '" . date('Y-m-d', strtotime('-29 days')) . "'")->fetchColumn();
$total = (int)db()->query('SELECT COUNT(*) FROM mensajes')->fetchColumn();
$ultimos = db()->query('SELECT id, creado, nombre, tipo, mensaje, leido FROM mensajes WHERE archivado = 0 ORDER BY id DESC LIMIT 5')->fetchAll();
$conteo = db()->query('SELECT seccion, COUNT(*) total, SUM(visible) visibles, MAX(COALESCE(actualizado, creado)) ultimo FROM contenido GROUP BY seccion')->fetchAll(PDO::FETCH_UNIQUE);
$cambio = db()->query('SELECT seccion, actualizado, actualizado_por FROM contenido WHERE actualizado IS NOT NULL ORDER BY actualizado DESC LIMIT 1')->fetch();
$ga = null;
if (ga4_configurado()) { try { $ga = ga4_tablero(date('Y-m-d', strtotime('-29 days')), date('Y-m-d')); } catch (Throwable $ex) { registrar_error('GA4 inicio: ' . $ex->getMessage()); } }
$c = je_config()['correo'] ?? [];
$correoOk = !empty($c['host']) && !empty($c['usuario']) && !empty($c['clave']);
$h = (int)date('G');
cabecera('Inicio', 'index.php');
?>
<div class="det-head"><div><p class="migas"><?= $h < 12 ? 'Buenos días' : ($h < 19 ? 'Buenas tardes' : 'Buenas noches') ?>, <?= e(explode(' ', $u['nombre'] ?: $u['usuario'])[0]) ?></p><h1>Panel de tu página</h1></div>
  <a class="btn-sec" href="/" target="_blank" rel="noopener">Ver la página ↗</a></div>

<div class="kpis">
  <a href="mensajes.php" class="<?= $noLeidos ? 'ojo' : '' ?>"><b><?= num($noLeidos) ?></b><span>Mensajes sin leer</span></a>
  <a href="mensajes.php?periodo=30"><b><?= num($mes) ?></b><span>Mensajes en 30 días</span></a>
  <a href="mensajes.php"><b><?= num($total) ?></b><span>Mensajes en total</span></a>
  <a href="analytics.php"><b><?= $ga ? num($ga['usuarios']) : '—' ?></b><span>Visitantes en 30 días<?= $ga ? '' : ' (conecte Analytics)' ?></span></a>
</div>

<div class="grid2">
  <section class="caja">
    <div class="caja-head"><h2>Últimos mensajes</h2><a href="mensajes.php">Ver todos</a></div>
    <?php if (!$ultimos): ?><p class="vacio">Aún no llegan mensajes. Cuando alguien escriba en el formulario de la página, aparece aquí y le llega un correo a Julián.</p>
    <?php else: ?><ul class="bandeja compacta"><?php foreach ($ultimos as $m): ?>
      <li class="<?= $m['leido'] ? '' : 'nuevo' ?>"><a href="mensajes.php?id=<?= (int)$m['id'] ?>"><span class="punto"></span><span class="de"><b><?= e($m['nombre']) ?></b><small><?= e($m['tipo'] ?: 'Otro') ?></small></span><time><?= date('d/m g:i a', strtotime($m['creado'])) ?></time></a></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
  <section class="caja">
    <div class="caja-head"><h2>Visitas de los últimos 30 días</h2><a href="analytics.php">Ver métricas</a></div>
    <?= $ga ? barras_svg($ga['por_dia'], 'Visitantes por día', 150, 'roja', 460) : '<p class="vacio">Cuando se conecte Google Analytics (paso 7 de la guía) aquí verá la gráfica de visitas.</p>' ?>
  </section>
</div>

<h2>Contenido de la página</h2>
<p class="sub">Toque una sección para cambiar textos, fotos, videos o el orden. Lo que guarde se ve de inmediato en la página.</p>
<div class="secciones">
<?php foreach (secciones() as $k => $s): $x = $conteo[$k] ?? ['total' => 0, 'visibles' => 0, 'ultimo' => null]; ?>
  <a class="sec-card" href="seccion.php?s=<?= e($k) ?>">
    <b><?= e($s['nombre']) ?></b>
    <span><?= (int)$x['visibles'] ?> visibles<?= (int)$x['total'] > (int)$x['visibles'] ? ' · ' . ((int)$x['total'] - (int)$x['visibles']) . ' ocultos' : '' ?></span>
    <small><?= e($s['ayuda']) ?></small>
    <em>Editar →</em>
  </a>
<?php endforeach; ?>
</div>

<section class="caja estado">
  <h3>Estado</h3>
  <ul>
    <li class="<?= $correoOk ? 'ok' : 'mal' ?>"><?= $correoOk ? 'Correo automático activo: los mensajes llegan a ' . e(implode(', ', je_destinatarios_panel())) : 'Falta configurar el buzón SMTP (guía, paso 5). Mientras tanto se intenta con el correo del servidor.' ?></li>
    <li class="<?= ga4_configurado() ? 'ok' : 'mal' ?>"><?= ga4_configurado() ? 'Google Analytics conectado al panel.' : 'Google Analytics mide la página, pero falta conectarlo al panel (guía, paso 7).' ?></li>
    <?php if ($cambio): ?><li class="ok">Último cambio: <?= e(secciones()[$cambio['seccion']]['nombre'] ?? $cambio['seccion']) ?>, el <?= date('d/m/Y g:i a', strtotime($cambio['actualizado'])) ?> por @<?= e($cambio['actualizado_por']) ?>.</li><?php endif; ?>
  </ul>
</section>
<?php pie();
function je_destinatarios_panel(): array { return array_values(array_filter((array)(je_config()['correo']['para'] ?? []))); }
