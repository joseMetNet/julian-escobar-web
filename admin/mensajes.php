<?php
/* Panel Julián Escobar — mensajes que llegan del formulario de contacto */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$msg = '';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid = (int)($_POST['id'] ?? 0); $acc = (string)($_POST['accion'] ?? '');
    if (!csrf_ok()) $msg = aviso('La página estuvo abierta mucho tiempo. Intente de nuevo.', 'error');
    else {
        if ($acc === 'nota') db()->prepare('UPDATE mensajes SET nota_interna = ? WHERE id = ?')->execute([mb_substr(trim((string)($_POST['nota'] ?? '')), 0, 1000) ?: null, $pid]);
        elseif ($acc === 'no_leido') db()->prepare('UPDATE mensajes SET leido = 0 WHERE id = ?')->execute([$pid]);
        elseif ($acc === 'archivar') db()->prepare('UPDATE mensajes SET archivado = 1 - archivado WHERE id = ?')->execute([$pid]);
        elseif ($acc === 'borrar' && es_super($u)) { db()->prepare('DELETE FROM mensajes WHERE id = ?')->execute([$pid]); header('Location: mensajes.php'); exit; }
        header('Location: mensajes.php' . ($acc === 'nota' ? '?id=' . $pid : '')); exit;
    }
}

if ($id) {
    $st = db()->prepare('SELECT * FROM mensajes WHERE id = ?'); $st->execute([$id]); $m = $st->fetch();
    if (!$m) { header('Location: mensajes.php'); exit; }
    if (!$m['leido']) db()->prepare('UPDATE mensajes SET leido = 1 WHERE id = ?')->execute([$id]);
    $wa = 'https://wa.me/?text=' . rawurlencode('Hola ' . $m['nombre'] . ', soy Julián Escobar. Recibí tu mensaje desde mi página web.');
    cabecera('Mensaje de ' . $m['nombre'], 'mensajes.php');
    ?>
    <div class="det-head"><div><p class="migas"><a href="mensajes.php">← Mensajes del formulario</a></p><h1><?= e($m['nombre']) ?></h1></div></div>
    <?= $msg ?>
    <div class="grid2">
      <section class="caja">
        <dl class="datos">
          <div><dt>Recibido</dt><dd><?= date('d/m/Y g:i a', strtotime($m['creado'])) ?></dd></div>
          <div><dt>Correo</dt><dd><?= $m['correo'] ? '<a href="mailto:' . e($m['correo']) . '?subject=' . rawurlencode('Re: tu proyecto · Julián Escobar') . '">' . e($m['correo']) . '</a>' : 'No lo dejó' ?></dd></div>
          <div><dt>Tipo de proyecto</dt><dd><?= e($m['tipo'] ?: 'Sin especificar') ?></dd></div>
          <div><dt>Fecha de entrega</dt><dd><?= e($m['fecha_entrega'] ?: 'Sin especificar') ?></dd></div>
          <div><dt>Aviso por correo</dt><dd><?= $m['correo_enviado'] ? 'Enviado a ' . e(implode(', ', (array)(je_config()['correo']['para'] ?? []))) : '<span class="tag apagado">No salió</span> Revise la configuración del correo' ?></dd></div>
        </dl>
        <h3>Mensaje</h3>
        <p class="mensaje-txt"><?= nl2br(e($m['mensaje'])) ?></p>
        <div class="botones">
          <?php if ($m['correo']): ?><a class="btn" href="mailto:<?= e($m['correo']) ?>?subject=<?= rawurlencode('Re: tu proyecto · Julián Escobar') ?>">Responder por correo</a><?php endif; ?>
          <form method="post"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn-sec" name="accion" value="no_leido">Marcar como no leído</button></form>
          <form method="post"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn-sec" name="accion" value="archivar"><?= $m['archivado'] ? 'Sacar del archivo' : 'Archivar' ?></button></form>
          <?php if (es_super($u)): ?><form method="post" class="js-confirmar" data-confirmar="¿Eliminar este mensaje? No se puede deshacer."><?= csrf_campo() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn-sec peligro" name="accion" value="borrar">Eliminar</button></form><?php endif; ?>
        </div>
      </section>
      <section class="caja">
        <h3>Nota interna</h3>
        <p class="sub peq">Solo se ve en el panel. Útil para anotar presupuesto, estado o próximos pasos.</p>
        <form method="post" class="form"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="accion" value="nota">
          <textarea name="nota" rows="6" maxlength="1000"><?= e($m['nota_interna']) ?></textarea>
          <button class="btn" type="submit">Guardar nota</button></form>
      </section>
    </div>
    <?php pie(); exit;
}

$r = rango_fechas('todo');
$ver = ($_GET['ver'] ?? '') === 'archivo' ? 1 : 0;
$q = trim((string)($_GET['q'] ?? ''));
$where = 'archivado = ? AND creado BETWEEN ? AND ?'; $args = [$ver, $r['desde'] . ' 00:00:00', $r['hasta'] . ' 23:59:59'];
if ($q !== '') { $where .= ' AND (nombre LIKE ? OR correo LIKE ? OR mensaje LIKE ? OR tipo LIKE ?)'; $l = '%' . $q . '%'; array_push($args, $l, $l, $l, $l); }
$st = db()->prepare("SELECT * FROM mensajes WHERE $where ORDER BY id DESC LIMIT 500"); $st->execute($args); $lista = $st->fetchAll();

if (($_GET['csv'] ?? '') === '1') {
    exportar_csv('mensajes-web', ['Fecha', 'Nombre', 'Correo', 'Tipo', 'Fecha de entrega', 'Mensaje', 'Nota interna'],
        array_map(fn($m) => [date('d/m/Y H:i', strtotime($m['creado'])), $m['nombre'], $m['correo'], $m['tipo'], $m['fecha_entrega'], $m['mensaje'], $m['nota_interna']], $lista));
}
$porTipo = [];
foreach ($lista as $m) { $t = $m['tipo'] ?: 'Otro'; $porTipo[$t] = ($porTipo[$t] ?? 0) + 1; }
arsort($porTipo);
cabecera('Mensajes', 'mensajes.php');
?>
<div class="det-head"><div><p class="migas">General</p><h1>Mensajes del formulario</h1></div>
  <a class="btn-sec" href="?<?= e(http_build_query(array_merge($_GET, ['csv' => 1]))) ?>">Descargar en Excel (CSV)</a></div>
<p class="sub">Cada mensaje que dejan en «¿Tienes una historia que necesita música?» se guarda aquí y llega por correo a <?= e(implode(', ', (array)(je_config()['correo']['para'] ?? []))) ?>.</p>
<?= $msg ?>
<?= filtro_fechas($r, '<label>Buscar<input type="search" name="q" value="' . e($q) . '" placeholder="Nombre, correo o texto"></label>', $ver ? ['ver' => 'archivo'] : []) ?>
<nav class="pestanas"><a href="mensajes.php"<?= $ver ? '' : ' class="on"' ?>>Bandeja</a><a href="mensajes.php?ver=archivo"<?= $ver ? ' class="on"' : '' ?>>Archivados</a></nav>
<?php if ($porTipo && count($lista) > 2): ?><section class="caja"><h3>Qué tipo de proyectos piden</h3><?= ranking(array_map(fn($k, $v) => [$k, $v], array_keys($porTipo), $porTipo)) ?></section><?php endif; ?>
<?php if (!$lista): ?>
  <section class="caja vacio"><p>No hay mensajes <?= $ver ? 'archivados ' : '' ?>en este periodo.</p></section>
<?php else: ?>
<ul class="bandeja">
<?php foreach ($lista as $m): ?>
  <li class="<?= $m['leido'] ? '' : 'nuevo' ?>"><a href="mensajes.php?id=<?= (int)$m['id'] ?>">
    <span class="punto" aria-label="<?= $m['leido'] ? 'Leído' : 'Sin leer' ?>"></span>
    <span class="de"><b><?= e($m['nombre']) ?></b><small><?= e($m['correo'] ?: 'sin correo') ?></small></span>
    <span class="resumen"><span class="tag"><?= e($m['tipo'] ?: 'Otro') ?></span> <?= e(mb_strimwidth($m['mensaje'], 0, 110, '…')) ?></span>
    <time><?= date('d/m/Y g:i a', strtotime($m['creado'])) ?></time></a></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<?php pie();
