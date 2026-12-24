<?php
/* Julián Escobar — correo automático cuando alguien escribe desde el formulario de la web.
   Envía por SMTP autenticado con un buzón del hosting (sin librerías externas).
   Si el SMTP no está configurado, usa la función mail() del servidor. */
declare(strict_types=1);

final class SmtpJE {
    private $s;
    private string $log = '';
    private bool $ocultar = false;

    public function __construct(private array $c) {}

    private function leer(): string {
        $r = '';
        while (($l = fgets($this->s, 515)) !== false) {
            $r .= $l;
            if (strlen($l) < 4 || $l[3] === ' ') break;
        }
        $this->log .= 'S: ' . $r;
        return $r;
    }
    private function cmd(string $c, array $ok): string {
        fwrite($this->s, $c . "\r\n");
        $this->log .= 'C: ' . (str_starts_with($c, 'AUTH') || $this->ocultar ? '***' : $c) . "\n";
        $this->ocultar = false;
        $r = $this->leer();
        if (!in_array((int)substr($r, 0, 3), $ok, true)) throw new RuntimeException('SMTP respondió: ' . trim($r));
        return $r;
    }

    public function enviar(array $para, string $asunto, string $html, string $texto, string $responderA = ''): void {
        $c = $this->c;
        $host = $c['host']; $puerto = (int)$c['puerto'];
        $seg = $c['seguridad'] ?? 'ssl';   // 'ssl', 'tls' o 'ninguna' (solo pruebas locales)
        $ssl = $seg === 'ssl';
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
        $this->s = @stream_socket_client(($ssl ? 'ssl://' : 'tcp://') . $host . ':' . $puerto, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$this->s) throw new RuntimeException("No se pudo conectar a $host:$puerto ($errstr)");
        stream_set_timeout($this->s, 20);
        $this->leer();
        $yo = parse_url(je_sitio(), PHP_URL_HOST) ?: 'localhost';
        $this->cmd('EHLO ' . $yo, [250]);
        if ($seg === 'tls') {
            $this->cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($this->s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT))
                throw new RuntimeException('No se pudo iniciar TLS');
            $this->cmd('EHLO ' . $yo, [250]);
        }
        $this->cmd('AUTH LOGIN', [334]);
        $this->ocultar = true; $this->cmd(base64_encode($c['usuario']), [334]);
        $this->ocultar = true; $this->cmd(base64_encode($c['clave']), [235]);
        $this->cmd('MAIL FROM:<' . $c['usuario'] . '>', [250]);
        foreach ($para as $p) $this->cmd('RCPT TO:<' . $p . '>', [250, 251]);
        $this->cmd('DATA', [354]);

        $limite = '=_je_' . bin2hex(random_bytes(8));
        $enc = fn(string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $cab = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $enc($c['de_nombre'] ?? 'Web Julián Escobar') . ' <' . $c['usuario'] . '>',
            'To: ' . implode(', ', $para),
            'Subject: ' . $enc($asunto),
            ...($responderA !== '' ? ['Reply-To: ' . $responderA] : []),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $yo . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $limite . '"',
        ];
        $cuerpo = "--$limite\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($texto))
            . "--$limite\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html)) . "--$limite--\r\n";
        fwrite($this->s, implode("\r\n", $cab) . "\r\n\r\n" . $cuerpo . "\r\n.\r\n");
        $r = $this->leer();
        if ((int)substr($r, 0, 3) !== 250) throw new RuntimeException('El servidor no aceptó el mensaje: ' . trim($r));
        $this->cmd('QUIT', [221]);
        fclose($this->s);
    }
    public function log(): string { return $this->log; }
}

/* Destinatarios del aviso */
function je_destinatarios(): array {
    $ok = [];
    foreach ((array)(je_config()['correo']['para'] ?? ['julianesco13@gmail.com']) as $p) {
        $p = trim((string)$p);
        if (filter_var($p, FILTER_VALIDATE_EMAIL)) $ok[strtolower($p)] = $p;
    }
    return array_values($ok);
}

function je_correo_html(string $titulo, string $grande, array $datos, string $url, string $boton): array {
    $filas = ''; $txt = '';
    foreach ($datos as $k => $v) {
        $filas .= '<tr><td style="padding:8px 14px 8px 0;color:#77706a;vertical-align:top;white-space:nowrap">' . e($k) . '</td><td style="padding:8px 0">' . nl2br(e((string)$v)) . '</td></tr>';
        $txt .= $k . ': ' . $v . "\n";
    }
    $html = '<div style="font-family:Georgia,serif;max-width:580px;margin:auto;color:#1b1816">'
        . '<div style="background:#0e0c0b;color:#f3ede4;padding:20px 24px;border-radius:12px 12px 0 0;border-bottom:4px solid #c8102e">'
        . '<div style="font-family:Arial,sans-serif;font-size:12px;letter-spacing:.16em;color:#e0475c">' . e($titulo) . '</div>'
        . '<div style="font-size:24px;margin-top:6px">' . e($grande) . '</div></div>'
        . '<div style="border:1px solid #e4ddd3;border-top:0;padding:20px 24px;border-radius:0 0 12px 12px;font-family:Arial,sans-serif">'
        . '<table style="width:100%;border-collapse:collapse;font-size:15px">' . $filas . '</table>'
        . '<p style="margin:22px 0 0"><a href="' . e($url) . '" style="background:#c8102e;color:#fff;font-weight:bold;padding:12px 22px;border-radius:999px;text-decoration:none;display:inline-block">' . e($boton) . '</a></p>'
        . '<p style="font-size:12px;color:#77706a;margin-top:16px">Aviso automático de julianescobarcomposer.com. Puede responder este correo para escribirle directo a la persona.</p>'
        . '</div></div>';
    return [$html, "$titulo\n$grande\n\n$txt\n$boton: $url\n"];
}

/* Envía el aviso; devuelve true si salió */
function je_enviar(string $asunto, string $html, string $texto, string $responderA = ''): bool {
    $c = je_config()['correo'] ?? [];
    if (isset($c['activo']) && !$c['activo']) return false;
    $para = je_destinatarios();
    if (!$para) return false;
    try {
        if (!empty($c['host']) && !empty($c['usuario']) && !empty($c['clave'])) {
            (new SmtpJE($c))->enviar($para, $asunto, $html, $texto, $responderA);
            return true;
        }
        // Respaldo: correo del servidor (puede llegar a spam; se recomienda el SMTP)
        $de = $c['usuario'] ?? ('no-responder@' . (parse_url(je_sitio(), PHP_URL_HOST) ?: 'localhost'));
        $lim = '=_je_' . bin2hex(random_bytes(8));
        $cab = "MIME-Version: 1.0\r\nFrom: =?UTF-8?B?" . base64_encode($c['de_nombre'] ?? 'Web Julián Escobar') . "?= <$de>\r\n"
            . ($responderA !== '' ? "Reply-To: $responderA\r\n" : '') . "Content-Type: multipart/alternative; boundary=\"$lim\"";
        $cuerpo = "--$lim\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($texto))
            . "--$lim\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "--$lim--";
        return mail(implode(', ', $para), '=?UTF-8?B?' . base64_encode($asunto) . '?=', $cuerpo, $cab, '-f' . $de);
    } catch (Throwable $ex) {
        registrar_error('Correo de aviso: ' . $ex->getMessage());
        return false;
    }
}

function aviso_mensaje(array $m): bool {
    $datos = [
        'Nombre' => $m['nombre'],
        'Correo' => $m['correo'] ?: 'No lo dejó',
        'Tipo de proyecto' => $m['tipo'] ?: 'Sin especificar',
        'Fecha de entrega' => $m['fecha_entrega'] ?: 'Sin especificar',
        'Mensaje' => $m['mensaje'],
        'Recibido' => date('d/m/Y g:i a', strtotime($m['creado'])),
    ];
    [$html, $txt] = je_correo_html('NUEVO MENSAJE DESDE LA PÁGINA WEB', $m['nombre'] . ' · ' . ($m['tipo'] ?: 'Proyecto'), $datos,
        je_sitio() . '/admin/mensajes.php?id=' . (int)$m['id'], 'Ver en el panel');
    $resp = ($m['correo'] && filter_var($m['correo'], FILTER_VALIDATE_EMAIL)) ? $m['correo'] : '';
    return je_enviar('Nuevo mensaje web: ' . $m['nombre'] . ' · ' . ($m['tipo'] ?: 'Proyecto'), $html, $txt, $resp);
}
