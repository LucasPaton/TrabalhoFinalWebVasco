<?php
/**
 * Checagem simples de segurança (sem banco).
 *
 *   php tests/checagem.php                          -> checa helpers e views
 *   php tests/checagem.php http://127.0.0.1:8080    -> também testa o servidor rodando
 *                                                     (php -S 127.0.0.1:8080 -t gomos/public)
 */
require __DIR__ . '/../gomos/app/helpers/functions.php';

$falhas = 0;
function confere($ok, $msg) {
    global $falhas;
    echo ($ok ? '[ok]    ' : '[FALHA] ') . $msg . PHP_EOL;
    if (!$ok) $falhas++;
}

// 1. e() escapa HTML e não recodifica o que já foi sanitizado na entrada
confere(e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;', 'e() escapa tags');
confere(e('" onmouseover="x') === '&quot; onmouseover=&quot;x', 'e() escapa aspas');
confere(e('Supino &amp; Crucifixo') === 'Supino &amp; Crucifixo', 'e() não codifica duas vezes');

// 2. Token CSRF
$_SESSION = [];
$token = csrf_token();
confere(strlen($token) === 64 && csrf_token() === $token, 'token CSRF estável na sessão');
$_POST = [];
confere(!csrf_valido(), 'POST sem token é inválido');
$_POST = ['csrf_token' => 'errado'];
confere(!csrf_valido(), 'POST com token errado é inválido');
$_POST = ['csrf_token' => $token];
confere(csrf_valido(), 'POST com token certo é válido');
$_POST = [];
$_SERVER['HTTP_X_CSRF_TOKEN'] = $token;
confere(csrf_valido(), 'token no cabeçalho X-CSRF-Token é válido');
unset($_SERVER['HTTP_X_CSRF_TOKEN']);

// 3. Toda view com formulário POST inclui o token
$views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../gomos/app/views', FilesystemIterator::SKIP_DOTS));
foreach ($views as $arq) {
    if ($arq->getExtension() !== 'php') continue;
    $src = file_get_contents($arq);
    $forms = preg_match_all('/<form\b[^\n]*method="POST"/i', $src);
    if ($forms === 0) continue;
    $campos = substr_count($src, 'csrf_field()');
    confere($forms === $campos, basename(dirname($arq)) . '/' . $arq->getFilename() . ": $forms form(s) POST, $campos token(s)");
}

// 4. Servidor rodando (opcional)
if (!empty($argv[1])) {
    $base = rtrim($argv[1], '/');
    $req = function ($metodo, $url, $corpo = '', $cookie = '') {
        $ctx = stream_context_create(['http' => [
            'method' => $metodo, 'ignore_errors' => true, 'follow_location' => 0,
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n" . ($cookie ? "Cookie: $cookie\r\n" : ''),
            'content' => $corpo,
        ]]);
        $html = file_get_contents($url, false, $ctx);
        preg_match('#HTTP/\S+ (\d+)#', $http_response_header[0], $m);
        return [(int) $m[1], $html, $http_response_header];
    };

    [$st, $html, $hdr] = $req('GET', "$base/login");
    confere($st === 200, "GET /login = $st");
    confere(preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $m) === 1, 'formulário de login tem o token');
    $setCookie = implode("\n", preg_grep('/^Set-Cookie:/i', $hdr));
    confere(stripos($setCookie, 'HttpOnly') !== false && stripos($setCookie, 'SameSite=Lax') !== false, 'cookie de sessão HttpOnly e SameSite=Lax');
    preg_match('/Set-Cookie: ([^;]+)/i', $setCookie, $c);
    $cookie = $c[1] ?? '';

    [$st] = $req('POST', "$base/login", 'email=a&senha=b', $cookie);
    confere($st === 403, "POST /login sem token = $st (esperado 403)");
    [$st] = $req('POST', "$base/login", 'email=a&senha=b&csrf_token=' . str_repeat('0', 64), $cookie);
    confere($st === 403, "POST /login com token errado = $st (esperado 403)");
    [$st] = $req('POST', "$base/treino/finalizar/1", 'observacao=x', $cookie);
    confere($st === 403, "POST /treino/finalizar sem token = $st (esperado 403)");
    [$st] = $req('POST', "$base/login", '', $cookie);
    confere($st === 403, "POST vazio = $st (esperado 403)");
    if (!empty($m[1])) {
        [$st] = $req('POST', "$base/login", 'email=&senha=&csrf_token=' . $m[1], $cookie);
        confere($st !== 403, "POST /login com token válido passa do filtro CSRF ($st)");
    }
}

echo $falhas ? "\n$falhas falha(s)\n" : "\nTudo certo.\n";
exit($falhas ? 1 : 0);
