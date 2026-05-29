<?php
/**
 * auth.php — Guardião do Reino
 * 
 * COMO USAR:
 *   require_once("auth.php");              → qualquer logado
 *   require_once("auth.php"); exigir_mestre(); → só mestres
 * 
 * Coloque na RAIZ do projeto (mesma pasta que index.php)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Garante que o visitante está logado.
 * Se não estiver, manda para o login.
 */
function exigir_login() {
    if (!isset($_SESSION['id'])) {
        header("Location: index.php");
        exit();
    }
}

/**
 * Garante que o usuário logado é um Mestre.
 * Se for aluno tentando entrar, vai para o painel.
 */
function exigir_mestre() {
    exigir_login(); // Primeiro garante que está logado
    if ($_SESSION['nivel'] !== 'mestre') {
        header("Location: painel.php");
        exit();
    }
}

/**
 * Retorna true se o usuário logado é mestre.
 * Útil para mostrar/esconder botões no HTML.
 */
function eh_mestre() {
    return isset($_SESSION['nivel']) && $_SESSION['nivel'] === 'mestre';
}
?>
