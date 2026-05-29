<?php
/**
 * login.php — Portão do Reino (VERSÃO SEGURA)
 * 
 * MUDANÇAS em relação ao original:
 *  1. Prepared statement no lugar de variável direto no SQL
 *  2. password_verify() para checar senhas com hash
 *  3. Fallback temporário para senhas antigas em texto puro
 *     (remover o fallback depois de migrar todos os usuários)
 * 
 * COLOQUE NA RAIZ do projeto (mesma pasta que index.php)
 */

session_start();
require_once("conexao.php");

// Se já está logado, vai direto pro painel
if (isset($_SESSION['id'])) {
    header("Location: painel.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['usuario'])) {
    header("Location: index.php");
    exit();
}

$login_digitado = trim($_POST['usuario']);
$senha_digitada = trim($_POST['senha']);

// ✅ SEGURANÇA: prepared statement — o login nunca vai direto no SQL
$stmt = $pdo->prepare("
    SELECT u.*, p.nome AS nome_classe, c.nome_cla AS nome_do_cla_oficial 
    FROM usuarios u
    LEFT JOIN personagens p ON u.personagem_id = p.id
    LEFT JOIN clas c ON u.cla_id = c.id
    WHERE u.login = ?
");
$stmt->execute([$login_digitado]);
$usuario = $stmt->fetch();

// ✅ SEGURANÇA: verifica a senha corretamente
$senha_ok = false;

if ($usuario) {
    // Tenta verificar como hash moderno (novos cadastros)
    if (password_verify($senha_digitada, $usuario['senha'])) {
        $senha_ok = true;
    }
    // ─── FALLBACK TEMPORÁRIO ────────────────────────────────────────────
    // Para usuários cadastrados antes da atualização (senha em texto puro).
    // Quando a senha bate no modo antigo, ela é MIGRADA automaticamente
    // para hash. Quando todos migrarem, remova este bloco inteiro.
    elseif ($senha_digitada === $usuario['senha']) {
        $senha_ok = true;
        // Migra a senha para hash agora mesmo, sem o usuário perceber
        $novo_hash = password_hash($senha_digitada, PASSWORD_DEFAULT);
        $upd = $pdo->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
        $upd->execute([$novo_hash, $usuario['id']]);
    }
    // ────────────────────────────────────────────────────────────────────
}

if ($usuario && $senha_ok) {
    // Salva os dados na sessão
    $_SESSION['id']     = $usuario['id'];
    $_SESSION['nome']   = $usuario['nome_completo'];
    $_SESSION['nivel']  = $usuario['nivel_acesso'];  // padronizado como 'nivel'
    $_SESSION['cla_id'] = $usuario['cla_id'];
    $_SESSION['classe'] = $usuario['nome_classe']          ?? 'Aprendiz';
    $_SESSION['cla']    = $usuario['nome_do_cla_oficial']  ?? 'Sem Clã';

    header("Location: painel.php");
    exit();

} else {
    // Mensagem genérica — não revela se o login existe ou não
    echo "<script>alert('Usuário ou senha incorretos!'); window.location.href='index.php';</script>";
    exit();
}
?>