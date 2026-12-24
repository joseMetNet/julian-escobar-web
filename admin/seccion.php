<?php
/* Panel Julián Escobar — lista de una sección: orden, visibilidad, editar, agregar y borrar */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$k = (string)($_GET['s'] ?? '');
$S = secciones()[$k] ?? null;
if (!$S) { header('Location: index.php'); exit; }
contenido_sembrar();
$msg = isset($_GET['ok']) ? aviso('Cambios guardados. Ya se ven en la página.') : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0); $acc = (string)($_POST['accion'] ?? '');
    if (!csrf_ok()) $msg = aviso('La página estuvo abierta mucho tiempo. Intente de nuevo.', 'error');
    else {
        $items = contenido_items($k);
        $pos = array_search($id, array_column($items, 'id'));
        if ($pos !== false) {
            if ($acc === 'subir' || $acc === 'bajar') {
                $otro = $pos + ($acc === 'subir' ? -1 : 1);
                if (isset($items[$otro])) { $t = $items[$pos]; $items[$pos] = $items[$otro]; $items[$otro] = $t; }
                $st = db()->prepare('UPDATE contenido SET orden = ? WHERE id = ?');
                foreach ($items as $i => $it) $st->execute([($i + 1) * 10, $it['id']]);
            } elseif ($acc === 'visible') {
                db()->prepare('UPDATE contenido SET visible = 1 - visible, actualizado = ?, actualizado_por = ? WHERE id = ? AND seccion = ?')->execute([ahora(), $u['usuario'], $id, $k]);
            } elseif ($acc === 'borrar') {
                db()->prepare('DELETE FROM contenido WHERE id = ? AND seccion = ?')->execute([$id, $k]);
            }
            pagina_cambiada();
            header('Location: seccion.php?s=' . $k . '&ok=1'); exit;
        }
    }
}
$items = contenido_items($k);
$miniatura = function (array $d) use ($k): string {
    $img = $k === 'obras' ? ($d['poster'] ?? '') : ($k === 'proyectos' ? ($d['imagen'] ?? '') : '');
    return $img ? '<img src="' . e(url_segura($img)) . '" alt="" loading="lazy" class="mini' . ($k === 'proyectos' ? ' vert' : '') . '">' : '';
};
$detalle = function (array $d) use ($k): string {
    return e(match ($k) {
        'obras' => ($d['categoria'] ?? '') . ' · filtro ' . (secciones()['obras']['campos']['filtro'][3][$d['filtro'] ?? ''] ?? ''),
        'discografia' => ($d['subtitulo'] ?? '') . (($d['etiqueta'] ?? '') ? ' · ' . $d['etiqueta'] : ''),
        'proyectos' => $d['tipo'] ?? '',
        'servicios' => $d['texto'] ?? '',
        'agenda' => ($d['fecha'] ?? '') . ' · ' . ($d['lugar'] ?? '') . ' · ' . ($d['estado'] ?? ''),
        default => '',
    });
};
cabecera($S['nombre'], 'seccion.php?s=' . $k);
?>
<div class="det-head"><div><p class="migas"><?= e($S['grupo']) ?></p><h1><?= e($S['nombre']) ?></h1></div>
  <a class="btn" href="editar.php?s=<?= e($k) ?>">+ Agregar <?= e($S['singular']) ?></a></div>
<p class="sub"><?= e($S['ayuda']) ?></p>
<?= $msg ?>
<?php if (!$items): ?>
  <section class="caja vacio"><p>Todavía no hay nada en esta sección.</p></section>
<?php else: ?>
<ol class="lista-items">
<?php foreach ($items as $i => $it): $d = $it['d']; ?>
  <li class="item<?= $it['visible'] ? '' : ' oculto' ?>">
    <span class="pos"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
    <?= $miniatura($d) ?>
    <a class="info" href="editar.php?s=<?= e($k) ?>&amp;id=<?= (int)$it['id'] ?>"><b><?= e((string)($d[$S['titulo']] ?? 'Sin título')) ?></b><small><?= $detalle($d) ?></small>
      <?= $it['visible'] ? '' : '<span class="tag apagado">Oculto en la página</span>' ?></a>
    <div class="acciones">
      <form method="post"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
        <button class="ic" name="accion" value="subir" title="Subir" aria-label="Subir"<?= $i === 0 ? ' disabled' : '' ?>>↑</button>
        <button class="ic" name="accion" value="bajar" title="Bajar" aria-label="Bajar"<?= $i === count($items) - 1 ? ' disabled' : '' ?>>↓</button>
        <button class="btn-sec" name="accion" value="visible"><?= $it['visible'] ? 'Ocultar' : 'Mostrar' ?></button>
      </form>
      <a class="btn-sec" href="editar.php?s=<?= e($k) ?>&amp;id=<?= (int)$it['id'] ?>">Editar</a>
      <form method="post" class="js-confirmar" data-confirmar="¿Eliminar «<?= e((string)($d[$S['titulo']] ?? '')) ?>» de la página? No se puede deshacer."><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$it['id'] ?>"><button class="btn-sec peligro" name="accion" value="borrar">Eliminar</button></form>
    </div>
  </li>
<?php endforeach; ?>
</ol>
<?php endif; ?>
<p class="sub peq">Consejo: «Ocultar» quita el elemento de la página sin borrarlo, por si lo quiere volver a mostrar.</p>
<?php pie();
