<?php
/* Julián Escobar — página principal en el hosting.
   Usa index.html como plantilla y cambia las secciones marcadas <!--E:seccion--> por lo que hay en el panel.
   Si la base de datos no responde, se muestra la página tal como está en index.html. */
declare(strict_types=1);
$html = (string)file_get_contents(__DIR__ . '/index.html');
try {
    require __DIR__ . '/privado/lib/bootstrap.php';
    require __DIR__ . '/privado/lib/contenido.php';
    $listo = cache_get($clave = 'pagina_' . filemtime(__DIR__ . '/index.html'));
    if (!is_string($listo)) {
        contenido_sembrar();
        $listo = $html;
        foreach (array_keys(secciones()) as $sec) {
            $items = contenido_items($sec, true);
            $listo = preg_replace_callback('/<!--E:' . $sec . '-->.*?<!--\/E:' . $sec . '-->/s',
                fn() => '<!--E:' . $sec . '-->' . render_seccion($sec, $items) . '<!--/E:' . $sec . '-->', $listo, 1);
        }
        // El formulario guarda el mensaje y avisa por correo (en Vercel sigue abriendo WhatsApp)
        $listo = str_replace('<form id="cotizar" class="quote" novalidate>', '<form id="cotizar" class="quote" novalidate data-api="/api/contacto.php"><input type="text" name="web" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px">', $listo);
        $listo = str_replace('<button class="btn btn-red" type="submit">Enviar por WhatsApp</button>', '<button class="btn btn-red" type="submit">Enviar mensaje</button>', $listo);
        $listo = str_replace('Al enviar se abre WhatsApp con tu mensaje listo. Tus datos solo se usan para responderte.', 'Tu mensaje le llega a Julián por correo. Tus datos solo se usan para responderte.', $listo);
        // Traducciones escritas en el panel para el botón EN
        $tr = $GLOBALS['__je_trad'] ?? [];
        if ($tr) $listo = str_replace('<script src="/js/i18n.js', '<script>window.__I18N_EXTRA=' . json_encode($tr, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>' . "\n" . '<script src="/js/i18n.js', $listo);
        cache_set($clave, $listo, 6 * 3600);
    }
    $html = $listo;
} catch (Throwable $ex) {
    if (function_exists('registrar_error')) registrar_error('Página: ' . $ex->getMessage()); else error_log('[JulianEscobar] ' . $ex->getMessage());
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: public, max-age=0, must-revalidate');
echo $html;
