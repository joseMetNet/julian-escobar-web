<?php
/* Panel Julián Escobar — agregar o editar un elemento de una sección */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$k = (string)($_GET['s'] ?? '');
$S = secciones()[$k] ?? null;
if (!$S) { header('Location: index.php'); exit; }
$id = (int)($_GET['id'] ?? 0);
$d = [];
if ($id) {
    $st = db()->prepare('SELECT datos FROM contenido WHERE id = ? AND seccion = ?'); $st->execute([$id, $k]);
    $x = $st->fetchColumn();
    if ($x === false) { header('Location: seccion.php?s=' . $k); exit; }
    $d = json_decode($x, true) ?: [];
}
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $err = 'La página estuvo abierta mucho tiempo. Intente de nuevo.';
    elseif (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) $err = 'El archivo supera el límite de subida del hosting.';
    else {
        $nuevo = $d;
        try {
            foreach ($S['campos'] as $c => [$label, $tipo, $oblig]) {
                if ($tipo === 'imagen' || $tipo === 'video') {
                    $f = $_FILES[$c] ?? null;
                    if ($f && ($f['error'] ?? 4) !== UPLOAD_ERR_NO_FILE) $nuevo[$c] = $tipo === 'imagen' ? subir_imagen($f, $k === 'proyectos' ? 1200 : 1600) : subir_video($f);
                    if ($oblig && empty($nuevo[$c])) throw new RuntimeException('Falta: ' . $label . '.');
                    continue;
                }
                $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)($_POST[$c] ?? '')) ?? '');
                $v = mb_substr($v, 0, $tipo === 'ficha' || $tipo === 'textarea' || $tipo === 'soundcloud' ? 3000 : 300);
                if ($tipo === 'select' && $v !== '' && !isset($S['campos'][$c][3][$v])) $v = '';
                if ($tipo === 'soundcloud' && $v !== '') {
                    if (!soundcloud_src($v)) throw new RuntimeException('No reconozco ese código de SoundCloud. Copie el código completo de «Insertar» o el número de la playlist.');
                    // si pegaron el código completo, se guarda solo la URL del reproductor
                    if (preg_match('/src="([^"]+)"/', $v, $m)) $v = html_entity_decode($m[1]);
                }
                if ($c === 'enlace' && $v !== '' && !url_segura($v)) throw new RuntimeException('El enlace debe empezar por https://');
                if ($oblig && $v === '') throw new RuntimeException('Falta: ' . $label . '.');
                $nuevo[$c] = $v;
            }
            $j = json_encode($nuevo, JSON_UNESCAPED_UNICODE);
            if ($id) db()->prepare('UPDATE contenido SET datos = ?, actualizado = ?, actualizado_por = ? WHERE id = ? AND seccion = ?')->execute([$j, ahora(), $u['usuario'], $id, $k]);
            else {
                $orden = (int)db()->query('SELECT COALESCE(MAX(orden), 0) FROM contenido WHERE seccion = ' . db()->quote($k))->fetchColumn() + 10;
                // proyectos y agenda nuevos van de primeros; lo demás al final
                if (in_array($k, ['proyectos', 'agenda'], true)) $orden = (int)db()->query('SELECT COALESCE(MIN(orden), 10) FROM contenido WHERE seccion = ' . db()->quote($k))->fetchColumn() - 10;
                db()->prepare('INSERT INTO contenido (seccion, orden, visible, datos, creado, actualizado_por) VALUES (?, ?, 1, ?, ?, ?)')->execute([$k, $orden, $j, ahora(), $u['usuario']]);
            }
            pagina_cambiada();
            header('Location: seccion.php?s=' . $k . '&ok=1'); exit;
        } catch (Throwable $ex) {
            $err = $ex instanceof RuntimeException ? $ex->getMessage() : 'No se pudo guardar.';
            if (!$ex instanceof RuntimeException) registrar_error('Editar: ' . $ex->getMessage());
            foreach ($S['campos'] as $c => $x) if (isset($_POST[$c])) $d[$c] = (string)$_POST[$c];
        }
    }
}
cabecera(($id ? 'Editar ' : 'Agregar ') . $S['singular'], 'seccion.php?s=' . $k);
?>
<div class="det-head"><div><p class="migas"><a href="seccion.php?s=<?= e($k) ?>">← <?= e($S['nombre']) ?></a></p><h1><?= $id ? 'Editar ' : 'Agregar ' ?><?= e($S['singular']) ?></h1></div></div>
<?= $err ? aviso($err, 'error') : '' ?>
<p class="ayuda-en">Los campos <b>En inglés</b> son los que se ven cuando el visitante toca <b>EN</b> en la página. Si deja uno vacío, se muestra el texto en español.</p>
<form method="post" enctype="multipart/form-data" class="caja form editor"><?= csrf_campo() ?>
<?php foreach ($S['campos'] as $c => [$label, $tipo, $oblig]): $v = (string)($d[$c] ?? ''); $req = $oblig ? ' required' : '';
  $esEn = str_ends_with($c, '_en'); $cls = $esEn ? ' class="en"' : '';
  if ($esEn && $v === '' && !$_POST) $v = en_sugerido(substr($c, 0, -3), (string)($d[substr($c, 0, -3)] ?? '')); ?>
  <?php if ($tipo === 'text'): ?>
    <label<?= $cls ?>><?= e($label) ?><input type="text" name="<?= $c ?>" value="<?= e($v) ?>" maxlength="300"<?= $req ?>></label>
  <?php elseif ($tipo === 'textarea'): ?>
    <label<?= $cls ?>><?= e($label) ?><textarea name="<?= $c ?>" rows="3" maxlength="3000"<?= $req ?>><?= e($v) ?></textarea></label>
  <?php elseif ($tipo === 'ficha'): ?>
    <label<?= $cls ?>><?= e($label) ?><textarea name="<?= $c ?>" rows="7" maxlength="3000" placeholder="Dirección: Nombre&#10;Productora: Nombre&#10;Origen: Colombia"><?= e($v) ?></textarea></label>
  <?php elseif ($tipo === 'soundcloud'): ?>
    <label<?= $cls ?>><?= e($label) ?><textarea name="<?= $c ?>" rows="3" maxlength="3000" placeholder='<iframe ... src="https://w.soundcloud.com/player/?url=...playlists...'<?= $req ?>><?= e($v) ?></textarea></label>
    <?php if ($src = soundcloud_src($v)): ?><div class="prev-sc"><iframe title="Vista previa" src="<?= e($src) ?>&amp;color=%23ff5500&amp;visual=false" loading="lazy"></iframe></div><?php endif; ?>
  <?php elseif ($tipo === 'select'): ?>
    <label<?= $cls ?>><?= e($label) ?><select name="<?= $c ?>"<?= $req ?>><?php foreach ($S['campos'][$c][3] as $ok => $ot): ?><option value="<?= e((string)$ok) ?>"<?= $v === (string)$ok ? ' selected' : '' ?>><?= e($ot) ?></option><?php endforeach; ?></select></label>
  <?php elseif ($tipo === 'imagen'): ?>
    <div class="campo-archivo"><span class="lbl"><?= e($label) ?></span>
      <?php if ($v): ?><img src="<?= e(url_segura($v)) ?>" alt="Imagen actual" class="prev<?= $k === 'proyectos' ? ' vert' : '' ?>"><?php endif; ?>
      <input type="file" name="<?= $c ?>" accept="image/jpeg,image/png,image/webp"<?= $oblig && !$v ? ' required' : '' ?>>
      <small><?= $v ? 'Deje vacío para conservar la actual.' : 'JPG, PNG o WEBP, hasta 10 MB.' ?></small></div>
  <?php elseif ($tipo === 'video'): ?>
    <div class="campo-archivo"><span class="lbl"><?= e($label) ?></span>
      <?php if ($v): ?><video src="<?= e(url_segura($v)) ?>" class="prev" controls preload="metadata"></video><?php endif; ?>
      <input type="file" name="<?= $c ?>" accept="video/mp4"<?= $oblig && !$v ? ' required' : '' ?>>
      <small><?= $v ? 'Deje vacío para conservar el actual.' : 'MP4. Si pesa mucho, comprímalo a 720p.' ?></small></div>
  <?php endif; ?>
<?php endforeach; ?>
  <div class="botones"><button class="btn" type="submit">Guardar y publicar</button><a class="btn-sec" href="seccion.php?s=<?= e($k) ?>">Cancelar</a></div>
</form>
<?php pie();
