<?php
/**
 * Funções globais usadas pelas views e pelo front controller.
 */

/**
 * Escapa um valor para saída em HTML (texto ou atributo).
 * Não recodifica entidades já existentes, pois parte dos dados é gravada
 * já sanitizada por Validator::sanitize.
 */
function e($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8', false);
}

/**
 * Token CSRF da sessão (gerado na primeira chamada).
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Campo oculto com o token CSRF para formulários POST.
 */
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

/**
 * Confere o token enviado no corpo (csrf_token) ou no cabeçalho X-CSRF-Token.
 */
function csrf_valido() {
    $enviado = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($enviado) && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $enviado);
}
