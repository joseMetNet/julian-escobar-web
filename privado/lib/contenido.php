<?php
/* Julián Escobar — secciones editables de la página: campos, datos iniciales y cómo se pintan */
declare(strict_types=1);

/* Cada sección: nombre, ayuda, campo que se muestra en la lista y campos del formulario.
   Tipos de campo: text, textarea, select, imagen, video, ficha, soundcloud */
function secciones(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $base = [
        'obras' => [
            'nombre' => 'Portafolio de videos', 'grupo' => 'Página', 'singular' => 'obra', 'titulo' => 'titulo',
            'ayuda' => 'Las obras de «Música para la imagen». En computador se ven en cuadrícula de 3 columnas y en celular en carrusel.',
            'campos' => [
                'titulo' => ['Título de la obra', 'text', true],
                'categoria' => ['Línea pequeña sobre el título (ej.: Videojuegos · Rescore)', 'text', true],
                'descripcion' => ['Descripción corta', 'textarea', true],
                'filtro' => ['Filtro al que pertenece', 'select', true, ['cine' => 'Cine y animación', 'juegos' => 'Videojuegos', 'hibrida' => 'Híbrida y documental']],
                'video' => ['Video (MP4, máximo 60 MB; ideal 720p)', 'video', true],
                'poster' => ['Imagen de portada del video (horizontal 16:9)', 'imagen', true],
            ],
        ],
        'discografia' => [
            'nombre' => 'Discografía (SoundCloud)', 'grupo' => 'Página', 'singular' => 'playlist', 'titulo' => 'titulo',
            'ayuda' => 'Las playlists de «Escucha por estilo». En SoundCloud: Compartir → Insertar, copie el código y péguelo aquí.',
            'campos' => [
                'titulo' => ['Nombre de la playlist', 'text', true],
                'subtitulo' => ['Línea debajo del nombre', 'text', false],
                'etiqueta' => ['Etiqueta pequeña (ej.: Film scoring)', 'text', false],
                'playlist' => ['Código para insertar de SoundCloud (o el número de la playlist)', 'soundcloud', true],
                'enlace' => ['Enlace de la playlist en SoundCloud', 'text', false],
            ],
        ],
        'proyectos' => [
            'nombre' => 'Proyectos', 'grupo' => 'Página', 'singular' => 'proyecto', 'titulo' => 'titulo',
            'ayuda' => 'Tarjetas con póster y ficha técnica: cortometrajes, videojuegos, charlas y conferencias.',
            'campos' => [
                'tipo' => ['Tipo (ej.: Cortometraje, Videojuego, Charla)', 'text', true],
                'titulo' => ['Título', 'text', true],
                'ficha' => ['Ficha técnica: una línea por dato, con dos puntos. Ej.: Dirección: Isabella Blanco', 'ficha', false],
                'imagen' => ['Póster (vertical, ideal 800 × 1120)', 'imagen', true],
                'alt' => ['Descripción del póster para personas ciegas (opcional)', 'text', false],
            ],
        ],
        'servicios' => [
            'nombre' => 'Servicios', 'grupo' => 'Página', 'singular' => 'servicio', 'titulo' => 'titulo',
            'ayuda' => 'Los servicios sobre el video de fondo. Se numeran solos (I, II, III…).',
            'campos' => [
                'titulo' => ['Nombre del servicio', 'text', true],
                'texto' => ['Descripción', 'textarea', true],
            ],
        ],
        'agenda' => [
            'nombre' => 'Agenda', 'grupo' => 'Página', 'singular' => 'evento', 'titulo' => 'titulo',
            'ayuda' => 'Conciertos, charlas y sesiones. Se muestran en el orden de la lista (arrastre con las flechas).',
            'campos' => [
                'fecha' => ['Fecha corta (ej.: 21 oct, 2027)', 'text', true],
                'titulo' => ['Nombre del evento', 'text', true],
                'lugar' => ['Lugar o detalle (ej.: Bogotá · Teatro Colsubsidio)', 'text', false],
                'estado' => ['Estado', 'select', true, ['Próximamente' => 'Próximamente', 'Entradas disponibles' => 'Entradas disponibles', 'Agotado' => 'Agotado', 'Realizado' => 'Realizado']],
                'enlace' => ['Enlace para entradas o más información (opcional)', 'text', false],
            ],
        ],
        'franja' => [
            'nombre' => 'Franja de logros', 'grupo' => 'Página', 'singular' => 'logro', 'titulo' => 'texto',
            'ayuda' => 'La franja de textos cortos debajo de la portada.',
            'campos' => [
                'texto' => ['Texto del logro', 'text', true],
            ],
        ],
    ];
    // Cada texto que se ve en la página tiene al lado su versión en inglés (opcional)
    foreach ($base as $k => &$S) {
        $c2 = [];
        foreach ($S['campos'] as $c => $def) {
            $c2[$c] = $def;
            if (in_array($c, TRADUCIBLES[$k] ?? [], true)) $c2[$c . '_en'] = ['En inglés (opcional)', $def[1], false];
        }
        $S['campos'] = $c2;
    }
    unset($S);
    return $cache = $base;
}

/* Campos de cada sección que tienen versión en inglés */
const TRADUCIBLES = [
    'obras' => ['titulo', 'categoria', 'descripcion'],
    'discografia' => ['titulo', 'subtitulo', 'etiqueta'],
    'proyectos' => ['tipo', 'titulo', 'ficha', 'alt'],
    'servicios' => ['titulo', 'texto'],
    'agenda' => ['fecha', 'titulo', 'lugar'],
    'franja' => ['texto'],
];

/* Diccionario español → inglés de la página (el mismo que usa el botón EN) */
function diccionario_en(): array {
    static $d = null;
    if ($d === null) {
        $j = @file_get_contents(je_raiz() . '/js/i18n-en.json');
        $d = $j ? (json_decode($j, true) ?: []) : [];
    }
    return $d;
}

/* Inglés sugerido para un campo vacío, a partir del diccionario de la página */
function en_sugerido(string $c, string $es): string {
    if ($es === '') return '';
    $D = diccionario_en();
    $t = fn($x) => $D[trim(preg_replace('/\s+/u', ' ', $x))] ?? '';
    if ($c === 'ficha') {
        $out = []; $alguno = false;
        foreach (ficha_filas($es) as [$k, $v]) {
            $tk = $k !== '' ? ($t($k) ?: $k) : ''; $tv = $t($v) ?: $v;
            if ($tk !== $k || $tv !== $v) $alguno = true;
            $out[] = $tk !== '' ? $tk . ': ' . $tv : $tv;
        }
        return $alguno ? implode("\n", $out) : '';
    }
    return $t($es);
}

/* Pares español → inglés escritos en el panel; index.php los pasa a la página para el botón EN */
function traducciones_registrar(string $es, string $en): void {
    $es = trim(preg_replace('/\s+/u', ' ', $es)); $en = trim($en);
    if ($es !== '' && $en !== '') $GLOBALS['__je_trad'][$es] = $en;
}
function traducciones_de(string $sec, array $d): void {
    foreach (TRADUCIBLES[$sec] ?? [] as $c) {
        $es = (string)($d[$c] ?? ''); $en = (string)($d[$c . '_en'] ?? '');
        if ($es === '' || $en === '') continue;
        if ($c === 'ficha') {   // etiqueta y valor de cada línea, en el mismo orden
            $a = ficha_filas($es); $b = ficha_filas($en);
            foreach ($a as $i => [$k, $v]) if (isset($b[$i])) { traducciones_registrar($k, $b[$i][0]); traducciones_registrar($v, $b[$i][1]); }
        } else traducciones_registrar($es, $en);
    }
}

/* Contenido con el que arranca el panel: exactamente lo que hoy tiene la página */
function contenido_inicial(): array {
    $sc = fn($n) => 'https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/playlists/soundcloud%253Aplaylists%253A' . $n;
    return [
        'franja' => [
            ['texto' => 'Raíces · Orquesta Latinoamericana de Instrumentos Andinos'],
            ['texto' => 'Co-fundador del Dueto Encordados'],
            ['texto' => 'Festival de la Nota Mayor'],
            ['texto' => 'Jóvenes Compositores 2026 · Banco de la República'],
            ['texto' => 'V Encuentro de Cine EMMAT'],
        ],
        'obras' => [
            ['titulo' => 'Videodanza y música híbrida', 'categoria' => 'Videodanza · Música híbrida', 'filtro' => 'hibrida', 'video' => '/vid/01-videodanza.mp4', 'poster' => '/img/poster-01.webp',
             'descripcion' => 'Bandola, tiple y cuerdas frotadas procesadas junto a sintetizadores y diseño sonoro, al ritmo del movimiento.'],
            ['titulo' => 'Contra reloj: acción y sigilo', 'categoria' => 'Videojuegos · Rescore', 'filtro' => 'juegos', 'video' => '/vid/02-contra-reloj.mp4', 'poster' => '/img/poster-02.webp',
             'descripcion' => 'Música que sostiene la tensión de una infiltración: pulso constante, cuerdas y percusión que crecen con el peligro.'],
            ['titulo' => 'Animación y drama', 'categoria' => 'Animación', 'filtro' => 'cine', 'video' => '/vid/03-animacion-drama.mp4', 'poster' => '/img/poster-03.webp',
             'descripcion' => 'Orquestación dramática y desarrollo temático que acompañan la emoción del personaje.'],
            ['titulo' => 'Escena de persecución', 'categoria' => 'Cine', 'filtro' => 'cine', 'video' => '/vid/04-persecucion.mp4', 'poster' => '/img/poster-04.webp',
             'descripcion' => 'Rescore narrativo con orquesta en tempo map, pensado cuadro a cuadro.'],
            ['titulo' => 'MITO · Tráiler oficial', 'categoria' => 'Videojuegos · Folclor', 'filtro' => 'juegos', 'video' => '/vid/05-mito.mp4', 'poster' => '/img/poster-05.webp',
             'descripcion' => 'Terror con folclor colombiano: bandola y tiple en vivo sobre una base orquestal.'],
            ['titulo' => 'Documental de naturaleza', 'categoria' => 'Documental', 'filtro' => 'hibrida', 'video' => '/vid/06-documental.mp4', 'poster' => '/img/poster-06.webp',
             'descripcion' => 'Atmósferas amplias para paisaje e imagen de naturaleza.'],
        ],
        'discografia' => [
            ['titulo' => 'Film Scoring & Música de Cámara', 'subtitulo' => 'Cine, animación y concierto', 'etiqueta' => 'Film scoring', 'playlist' => $sc('2347840965'),
             'enlace' => 'https://soundcloud.com/julian-escobar-gomez/sets/film-scoring-musica-de-camara'],
            ['titulo' => 'Guitarra Clásica & Tradición Andina', 'subtitulo' => 'Guitarra, bandola y tiple', 'etiqueta' => 'Tradición andina', 'playlist' => $sc('2347813173'),
             'enlace' => 'https://soundcloud.com/julian-escobar-gomez/sets/guitarra-clasica-tradicion'],
            ['titulo' => 'Canción de Autor', 'subtitulo' => 'Producción vocal y autoral', 'etiqueta' => 'Canción de autor', 'playlist' => $sc('2347811724'),
             'enlace' => 'https://soundcloud.com/julian-escobar-gomez/sets/cancion-de-autor'],
        ],
        'proyectos' => [
            ['tipo' => 'Cortometraje', 'titulo' => 'Casa de los Abuelos', 'imagen' => '/img/proyectos/casa.jpg', 'alt' => 'Póster del cortometraje Casa de los Abuelos',
             'ficha' => "Dirección: Isabella Blanco\nProductora general: Sofía Prada\nProductora ejecutiva: Julia Martínez\nProductora: 13 Frames\nMúsica original: Julián Escobar\nOrigen: Colombia"],
            ['tipo' => 'Videojuego', 'titulo' => 'MITO', 'imagen' => '/img/proyectos/mito.jpg', 'alt' => 'Arte del videojuego MITO',
             'ficha' => "Música para tráiler: Samuel Romero & Julián Escobar\nPresentación: SOFA 2026 · Ágora Radio (videojuegos colombianos)\nOrigen: Colombia"],
            ['tipo' => 'Charla · Ponencia invitada', 'titulo' => 'Escritura de cuerdas andinas colombianas para film scoring', 'imagen' => '/img/proyectos/cinemmatic.jpg',
             'alt' => 'Afiche de CINEMMATIC con Julián Escobar como ponente invitado',
             'ficha' => "Evento: CINEMMATIC · V Encuentro de Músicas para Medios Audiovisuales (5.ª edición)\nOrganiza: EMMAT (Berklee Global Partners)\nPonente: Julián Escobar\nFecha: 21 de octubre de 2026\nOrigen: Colombia"],
        ],
        'servicios' => [
            ['titulo' => 'Música original para medios', 'texto' => 'Cine, cortometrajes, animación, publicidad y videojuegos.'],
            ['titulo' => 'Grabación remota', 'texto' => 'Bandola, tiple y guitarra grabados desde estudio propio en Bogotá.'],
            ['titulo' => 'Clases y asesorías', 'texto' => 'Más de diez años enseñando teoría, composición e interpretación. Guitarra presencial (norte de Bogotá) y virtual.'],
            ['titulo' => 'Transcripción y registro', 'texto' => 'Partituras listas para registrar tus derechos de autor.'],
        ],
        'agenda' => [
            ['fecha' => '2027', 'titulo' => 'Temporada con Raíces y Dueto Encordados', 'lugar' => 'Bogotá · Fechas por anunciar', 'estado' => 'Próximamente', 'enlace' => ''],
            ['fecha' => '30 nov', 'titulo' => 'Sesión de grabación remota · El Sur (rescore)', 'lugar' => 'Quinteto mixto', 'estado' => 'Realizado', 'enlace' => ''],
            ['fecha' => '20 nov', 'titulo' => 'Concierto con Raíces', 'lugar' => 'Bogotá', 'estado' => 'Realizado', 'enlace' => ''],
            ['fecha' => '21 oct', 'titulo' => 'Conferencia: cuerdas andinas colombianas en el film scoring', 'lugar' => 'V Encuentro de Cine EMMAT · Bogotá', 'estado' => 'Realizado', 'enlace' => ''],
        ],
    ];
}

/* Llena una sección vacía con el contenido inicial (solo la primera vez) */
function contenido_sembrar(): void {
    $hay = db()->query('SELECT seccion, COUNT(*) n FROM contenido GROUP BY seccion')->fetchAll(PDO::FETCH_KEY_PAIR);
    $st = db()->prepare('INSERT INTO contenido (seccion, orden, visible, datos, creado) VALUES (?, ?, 1, ?, ?)');
    foreach (contenido_inicial() as $sec => $items) {
        if (!empty($hay[$sec])) continue;
        foreach ($items as $i => $d) $st->execute([$sec, ($i + 1) * 10, json_encode($d, JSON_UNESCAPED_UNICODE), ahora()]);
    }
}

function contenido_items(string $sec, bool $soloVisibles = false): array {
    $st = db()->prepare('SELECT id, orden, visible, datos, actualizado, actualizado_por FROM contenido WHERE seccion = ?' . ($soloVisibles ? ' AND visible = 1' : '') . ' ORDER BY orden, id');
    $st->execute([$sec]);
    $r = [];
    foreach ($st as $f) { $f['d'] = json_decode($f['datos'], true) ?: []; unset($f['datos']); $r[] = $f; }
    return $r;
}

/* Saca la URL del reproductor de SoundCloud a partir del código para insertar, la URL o el número */
function soundcloud_src(string $v): string {
    $v = html_entity_decode(trim($v), ENT_QUOTES, 'UTF-8');
    if (preg_match('/playlists(?:%253A|%3A|:|\/|%2F)(\d{5,})/i', $v, $m) || preg_match('/^(\d{5,})$/', $v, $m))
        return 'https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/playlists/soundcloud%253Aplaylists%253A' . $m[1];
    if (preg_match('/tracks(?:%253A|%3A|:|\/|%2F)(\d{5,})/i', $v, $m))
        return 'https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/' . $m[1];
    return '';
}

function ficha_filas(string $txt): array {
    $r = [];
    foreach (preg_split('/\R/u', $txt) as $l) {
        $l = trim($l);
        if ($l === '') continue;
        $p = mb_strpos($l, ':');
        $r[] = $p === false ? ['', $l] : [trim(mb_substr($l, 0, $p)), trim(mb_substr($l, $p + 1))];
    }
    return $r;
}

function url_segura(string $u): string {
    $u = trim($u);
    return preg_match('#^(https?://|/)[^\s<>"\']*$#i', $u) ? $u : '';
}

/* Versión .webp de una imagen si existe en el servidor */
function webp_de(string $ruta): string {
    if (str_ends_with($ruta, '.webp')) return $ruta;
    $w = preg_replace('/\.(jpe?g|png)$/i', '.webp', $ruta);
    return ($w !== $ruta && is_file(dirname(__DIR__, 2) . $w)) ? $w : '';
}

/* ---------- cómo se pinta cada sección en la página ---------- */
function romano(int $n): string {
    $m = [10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I']; $r = '';
    foreach ($m as $v => $s) while ($n >= $v) { $r .= $s; $n -= $v; }
    return $r;
}

function render_seccion(string $sec, array $items): string {
    $h = '';
    $play = '<span><svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="7 4 20 12 7 20 7 4"/></svg></span>';
    foreach (array_values($items) as $i => $it) {
        $d = $it['d']; $n = str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT);
        $g = fn($k) => e((string)($d[$k] ?? ''));
        traducciones_de($sec, $d);
        switch ($sec) {
            case 'franja':
                $h .= '<span>' . $g('texto') . '</span>';
                break;
            case 'obras':
                $h .= "\n" . '<article class="film" data-cat="' . $g('filtro') . '">'
                    . '<div class="media"><img src="' . e(url_segura($d['poster'] ?? '')) . '" alt="" width="960" height="540" loading="lazy"><span class="num">' . $n . '</span>'
                    . '<button class="play" type="button" data-src="' . e(url_segura($d['video'] ?? '')) . '" data-poster="' . e(url_segura($d['poster'] ?? '')) . '" aria-label="Reproducir ' . $g('titulo') . '">' . $play . '</button></div>'
                    . '<div class="body"><p class="cat">' . $g('categoria') . '</p><h3>' . $g('titulo') . '</h3><p>' . $g('descripcion') . '</p></div></article>';
                break;
            case 'discografia':
                $src = soundcloud_src((string)($d['playlist'] ?? ''));
                if (!$src) break;
                $src .= '&color=%23ff5500&auto_play=false&hide_related=false&show_comments=true&show_user=true&show_reposts=false&show_teaser=true';
                $enl = url_segura($d['enlace'] ?? '');
                $h .= "\n" . '<article class="pl"><header><span class="pl-n">' . $n . '</span><div><h3>' . $g('titulo') . '</h3>' . ($d['subtitulo'] ?? '' ? '<p>' . $g('subtitulo') . '</p>' : '') . '</div></header>'
                    . '<div class="pl-player"><iframe title="Playlist ' . $g('titulo') . ' en SoundCloud" data-src="' . e($src) . '" scrolling="no" frameborder="no" allow="autoplay; encrypted-media" loading="lazy"></iframe></div>'
                    . '<footer>' . ($enl ? '<a href="' . e($enl) . '" target="_blank" rel="noopener">Escuchar en SoundCloud</a>' : '<span></span>') . ($d['etiqueta'] ?? '' ? '<span class="pl-tag">' . $g('etiqueta') . '</span>' : '') . '</footer></article>';
                break;
            case 'proyectos':
                $img = url_segura($d['imagen'] ?? ''); $wb = webp_de($img);
                $dl = '';
                foreach (ficha_filas((string)($d['ficha'] ?? '')) as [$k, $v]) $dl .= '<div><dt>' . e($k) . '</dt><dd>' . e($v) . '</dd></div>';
                $h .= "\n" . '<article class="proj"><a class="proj-img" href="' . e($img) . '" target="_blank" rel="noopener"><picture>' . ($wb && $wb !== $img ? '<source srcset="' . e($wb) . '" type="image/webp">' : '')
                    . '<img src="' . e($img) . '" alt="' . e(($d['alt'] ?? '') ?: 'Póster de ' . ($d['titulo'] ?? '')) . '" width="800" height="1120" loading="lazy"></picture></a>'
                    . '<div class="proj-body"><p class="proj-tipo">' . $g('tipo') . '</p><h3>' . $g('titulo') . '</h3>' . ($dl ? '<dl>' . $dl . '</dl>' : '') . '</div></article>';
                break;
            case 'servicios':
                $h .= "\n" . '<div><span class="n">' . romano($i + 1) . '</span><h3>' . $g('titulo') . '</h3><p>' . $g('texto') . '</p></div>';
                break;
            case 'agenda':
                $enl = url_segura($d['enlace'] ?? '');
                $tit = $enl ? '<a href="' . e($enl) . '" target="_blank" rel="noopener">' . $g('titulo') . '</a>' : $g('titulo');
                $h .= "\n" . '<div class="ev"><span class="d">' . $g('fecha') . '</span><div><h3>' . $tit . '</h3>' . ($d['lugar'] ?? '' ? '<p>' . $g('lugar') . '</p>' : '') . '</div><span class="s">' . $g('estado') . '</span></div>';
                break;
        }
    }
    return $h . ($sec === 'franja' ? '' : "\n");
}

/* ---------- archivos subidos desde el panel ---------- */
function je_raiz(): string { return dirname(__DIR__, 2); }   // public_html

/* Guarda una imagen subida: la redimensiona y crea .jpg y .webp. Devuelve la ruta pública o lanza un error legible */
function subir_imagen(array $f, int $anchoMax = 1600): string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException(error_subida((int)($f['error'] ?? 4)));
    if ($f['size'] > 10 * 1024 * 1024) throw new RuntimeException('La imagen pesa más de 10 MB.');
    $info = @getimagesize($f['tmp_name']);
    $tipos = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if (!$info || !isset($tipos[$info[2]])) throw new RuntimeException('La imagen debe ser JPG, PNG o WEBP.');
    if ($info[0] * $info[1] > 40000000) throw new RuntimeException('La imagen es demasiado grande en píxeles.');
    $img = @$tipos[$info[2]]($f['tmp_name']);
    if (!$img) throw new RuntimeException('No se pudo leer la imagen.');
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {   // enderezar fotos de celular
        $o = (int)(@exif_read_data($f['tmp_name'])['Orientation'] ?? 1);
        $giro = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($giro) $img = imagerotate($img, $giro, 0);
    }
    $w = imagesx($img); $h = imagesy($img);
    if ($w > $anchoMax) {
        $nh = (int)round($h * $anchoMax / $w);
        $n = imagecreatetruecolor($anchoMax, $nh);
        imagecopyresampled($n, $img, 0, 0, 0, 0, $anchoMax, $nh, $w, $h);
        $img = $n;
    } else {
        $n = imagecreatetruecolor($w, $h);   // fondo sólido para PNG transparentes en el JPG
        imagefill($n, 0, 0, imagecolorallocate($n, 14, 12, 11));
        imagecopy($n, $img, 0, 0, 0, 0, $w, $h);
        $img = $n;
    }
    $dir = '/subidas/' . date('Y-m');
    if (!is_dir(je_raiz() . $dir) && !mkdir(je_raiz() . $dir, 0755, true)) throw new RuntimeException('No se pudo crear la carpeta de subidas.');
    $base = $dir . '/' . date('d-His') . '-' . bin2hex(random_bytes(3));
    imagejpeg($img, je_raiz() . $base . '.jpg', 84);
    if (function_exists('imagewebp')) imagewebp($img, je_raiz() . $base . '.webp', 80);
    return $base . '.jpg';
}

function subir_video(array $f): string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException(error_subida((int)($f['error'] ?? 4)));
    if ($f['size'] > 80 * 1024 * 1024) throw new RuntimeException('El video pesa más de 80 MB. Comprímalo a 720p antes de subirlo.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!in_array($mime, ['video/mp4', 'video/x-m4v', 'video/quicktime'], true)) throw new RuntimeException('El video debe ser MP4.');
    $dir = '/subidas/videos';
    if (!is_dir(je_raiz() . $dir) && !mkdir(je_raiz() . $dir, 0755, true)) throw new RuntimeException('No se pudo crear la carpeta de videos.');
    $ruta = $dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.mp4';
    if (!move_uploaded_file($f['tmp_name'], je_raiz() . $ruta)) throw new RuntimeException('No se pudo guardar el video.');
    return $ruta;
}

function error_subida(int $c): string {
    return [UPLOAD_ERR_INI_SIZE => 'El archivo supera el límite de subida del hosting (vea la guía, paso de «límite de subida»).',
        UPLOAD_ERR_FORM_SIZE => 'El archivo es demasiado grande.', UPLOAD_ERR_PARTIAL => 'El archivo se subió a medias. Intente de nuevo.',
        UPLOAD_ERR_NO_FILE => 'No se eligió ningún archivo.'][$c] ?? 'No se pudo subir el archivo (código ' . $c . ').';
}
