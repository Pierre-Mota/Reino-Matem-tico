<?php
/**
 * processa_cadastro.php — Forja do Novo Herói (VERSÃO SEGURA)
 * 
 * MUDANÇAS em relação ao original:
 *  1. Usa PDO com prepared statements (sem SQL Injection)
 *  2. Senha salva com password_hash() (nunca mais em texto puro)
 *  3. Validações mais robustas
 * 
 * COLOQUE NA RAIZ do projeto (mesma pasta que index.php)
 */

session_start();
require_once("conexao.php");

// Se já está logado, não faz sentido cadastrar
if (isset($_SESSION['id'])) {
    header("Location: painel.php");
    exit();
}

// Garante que todos os campos vieram do formulário
$campos = ['nome', 'login', 'senha', 'cla_id', 'personagem_id'];
foreach ($campos as $campo) {
    if (empty($_POST[$campo])) {
        echo "<script>alert('Preencha todos os campos!'); window.history.back();</script>";
        exit();
    }
}

// Limpa e prepara os dados
$nome          = trim($_POST['nome']);
$login         = trim($_POST['login']);
$senha_texto   = trim($_POST['senha']);
$cla_id        = (int) $_POST['cla_id'];
$personagem_id = (int) $_POST['personagem_id'];

// ✅ SEGURANÇA: senha vira um hash seguro — nunca é salva em texto puro
$senha_hash = password_hash($senha_texto, PASSWORD_DEFAULT);

// ✅ SEGURANÇA: verifica login existente com prepared statement
$stmt = $pdo->prepare("SELECT id FROM usuarios WHERE login = ?");
$stmt->execute([$login]);

if ($stmt->fetch()) {
    echo "<script>alert('Este login já está em uso! Escolha outro.'); window.history.back();</script>";
    exit();
}

// Busca o nome da classe escolhida (com prepared statement)
$stmt_classe = $pdo->prepare("SELECT nome FROM personagens WHERE id = ?");
$stmt_classe->execute([$personagem_id]);
$dados_classe = $stmt_classe->fetch();

if (!$dados_classe) {
    echo "<script>alert('Classe inválida!'); window.history.back();</script>";
    exit();
}
$nome_classe = $dados_classe['nome'];

// ✅ SEGURANÇA: INSERT com prepared statement — nenhuma variável vai direto no SQL
$stmt_insert = $pdo->prepare("
    INSERT INTO usuarios 
        (nome_completo, login, senha, cla_id, personagem_id, classe, xp, nivel, nivel_acesso, ouro) 
    VALUES 
        (?, ?, ?, ?, ?, ?, 0, 1, 'aluno', 0)
");

$ok = $stmt_insert->execute([
    $nome,
    $login,
    $senha_hash,   // ← hash seguro, nunca o texto puro
    $cla_id,
    $personagem_id,
    $nome_classe
]);

if ($ok) {
    echo "<script>alert('Herói registrado! Bem-vindo ao Reino.'); window.location.href='index.php';</script>";
} else {
    echo "<script>alert('Erro ao registrar. Tente novamente.'); window.history.back();</script>";
}
?>