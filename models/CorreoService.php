<?php

class CorreoService
{
    private $cfg;
    private $sock;

    public function __construct(?array $cfg = null)
    {
        if ($cfg === null) {
            $ruta = __DIR__ . '/../config/correo.php';
            $cfg = is_file($ruta) ? (include $ruta) : [];
        }
        $cfg = is_array($cfg) ? $cfg : [];
        foreach (['puerto' => 'port', 'remitente_correo' => 'remitente', 'remitente_nombre' => 'nombre'] as $nuevo => $viejo) {
            if (!isset($cfg[$nuevo]) && isset($cfg[$viejo])) {
                $cfg[$nuevo] = $cfg[$viejo];
            }
        }
        $this->cfg = $cfg;
    }

    public function configurado(): bool
    {
        return !empty($this->cfg['host']) && !empty($this->cfg['remitente_correo']);
    }

    public function enviar(array $para, string $asunto, string $html, string $texto): void
    {
        $para = array_values(array_filter($para));
        if (!$para) {
            throw new RuntimeException('Sin destinatarios.');
        }
        if (!$this->configurado()) {
            $this->enviarMailNativo($para, $asunto, $html, $texto);
            return;
        }
        $this->enviarSmtp($para, $asunto, $html, $texto);
    }

    private function remitente(): array
    {
        $correo = (string) ($this->cfg['remitente_correo'] ?? 'no-responder@' . ($_SERVER['SERVER_NAME'] ?? 'localhost'));
        return [$correo, (string) ($this->cfg['remitente_nombre'] ?? '')];
    }

    private function cabecera(string $s): string
    {
        return preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
    }

    private function mensaje(array $para, string $asunto, string $html, string $texto): array
    {
        [$from, $nombre] = $this->remitente();
        $dom = substr(strrchr($from, '@') ?: '@localhost', 1);
        $b = 'b' . bin2hex(random_bytes(12));
        $h = [];
        $h[] = 'From: ' . ($nombre !== '' ? $this->cabecera($nombre) . ' <' . $from . '>' : $from);
        $h[] = 'To: ' . implode(', ', $para);
        $h[] = 'Subject: ' . $this->cabecera($asunto);
        $h[] = 'Date: ' . date('r');
        $h[] = 'Message-ID: <' . bin2hex(random_bytes(10)) . '@' . $dom . '>';
        $h[] = 'MIME-Version: 1.0';
        $h[] = 'Content-Type: multipart/alternative; boundary="' . $b . '"';
        $cuerpo = '--' . $b . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($texto)) .
            '--' . $b . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) .
            '--' . $b . "--\r\n";
        return [$h, $cuerpo];
    }

    private function enviarMailNativo(array $para, string $asunto, string $html, string $texto): void
    {
        [$h, $cuerpo] = $this->mensaje($para, $asunto, $html, $texto);
        $h = array_values(array_filter($h, function ($x) {
            return strpos($x, 'To: ') !== 0 && strpos($x, 'Subject: ') !== 0;
        }));
        $ok = @mail(implode(', ', $para), $this->cabecera($asunto), $cuerpo, implode("\r\n", $h));
        if (!$ok) {
            throw new RuntimeException('El servidor no pudo enviar el correo (mail). Configure config/correo.php con el SMTP.');
        }
    }

    private function leer(): array
    {
        $resp = '';
        while (($l = fgets($this->sock, 1024)) !== false) {
            $resp .= $l;
            if (strlen($l) < 4 || $l[3] !== '-') {
                break;
            }
        }
        if ($resp === '') {
            throw new RuntimeException('El servidor de correo no respondió.');
        }
        return [(int) substr($resp, 0, 3), trim($resp)];
    }

    private function cmd(string $c, array $ok): string
    {
        fwrite($this->sock, $c . "\r\n");
        [$code, $resp] = $this->leer();
        if (!in_array($code, $ok, true)) {
            throw new RuntimeException('SMTP: ' . substr($resp, 0, 160));
        }
        return $resp;
    }

    private function enviarSmtp(array $para, string $asunto, string $html, string $texto): void
    {
        $c = $this->cfg;
        $seg = strtolower((string) ($c['seguridad'] ?? ''));
        $puerto = (int) ($c['puerto'] ?? ($seg === 'ssl' ? 465 : 587));
        $timeout = (int) ($c['timeout'] ?? 20);
        $destino = ($seg === 'ssl' ? 'ssl://' : '') . $c['host'] . ':' . $puerto;
        $verificar = !array_key_exists('verificar_ssl', $c) || (bool) $c['verificar_ssl'];
        $ssl = ['verify_peer' => $verificar, 'verify_peer_name' => $verificar, 'allow_self_signed' => !$verificar];
        if (!empty($c['cafile'])) {
            $ssl['cafile'] = $c['cafile'];
        }
        $this->sock = @stream_socket_client($destino, $en, $es, $timeout, STREAM_CLIENT_CONNECT, stream_context_create(['ssl' => $ssl]));
        if (!$this->sock) {
            throw new RuntimeException('No se pudo conectar al servidor de correo (' . $es . ').');
        }
        stream_set_timeout($this->sock, $timeout);
        try {
            [$code, $resp] = $this->leer();
            if ($code !== 220) {
                throw new RuntimeException('SMTP: ' . substr($resp, 0, 160));
            }
            $yo = (string) ($_SERVER['SERVER_NAME'] ?? gethostname() ?: 'localhost');
            $this->cmd('EHLO ' . $yo, [250]);
            if ($seg === 'tls') {
                $this->cmd('STARTTLS', [220]);
                $metodo = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $metodo |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }
                if (!@stream_socket_enable_crypto($this->sock, true, $metodo)) {
                    throw new RuntimeException('No se pudo activar TLS.');
                }
                $this->cmd('EHLO ' . $yo, [250]);
            }
            if (!empty($c['usuario'])) {
                $this->cmd('AUTH LOGIN', [334]);
                $this->cmd(base64_encode((string) $c['usuario']), [334]);
                $this->cmd(base64_encode((string) ($c['clave'] ?? '')), [235]);
            }
            [$from] = $this->remitente();
            $this->cmd('MAIL FROM:<' . $from . '>', [250]);
            foreach ($para as $d) {
                $this->cmd('RCPT TO:<' . $d . '>', [250, 251]);
            }
            $this->cmd('DATA', [354]);
            [$h, $cuerpo] = $this->mensaje($para, $asunto, $html, $texto);
            $datos = implode("\r\n", $h) . "\r\n\r\n" . $cuerpo;
            $datos = preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $datos));
            fwrite($this->sock, str_replace("\n", "\r\n", $datos) . "\r\n.\r\n");
            [$code, $resp] = $this->leer();
            if ($code !== 250) {
                throw new RuntimeException('SMTP: ' . substr($resp, 0, 160));
            }
            @fwrite($this->sock, "QUIT\r\n");
        } finally {
            @fclose($this->sock);
        }
    }
}
