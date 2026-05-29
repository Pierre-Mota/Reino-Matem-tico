<?php
/**
 * processa_batalha.php — Árbitro da Arena
 * Recebe e corrige a resposta do aluno
 * Coloque na RAIZ do projeto
 */
require_once("auth.php");
require_once("conexao.php");
exigir_login();
 
// Valida os dados recebidos
if (empty($_POST['batalha_id']) || empty($_POST['resposta'])) {
    header("Location: batalha.php");
    exit();
}
 
$usuario_id = $_SESSION['id'];
$cla_id     = $_SESSION['cla_id'];
$batalha_id = (int) $_POST['batalha_id'];
$resposta   = trim($_POST['resposta']);
 
// Busca a batalha — garante que ainda está ativa
$stmt = $pdo->prepare("SELECT * FROM batalhas WHERE id = ? AND status = 'ativa'");
$stmt->execute([$batalha_id]);
$batalha = $stmt->fetch();
 
if (!$batalha) {
    // Batalha não existe ou já foi encerrada
    header("Location: batalha.php?erro=encerrada");
    exit();
}
 
// Verifica se o aluno já respondeu (proteção duplicada)
$stmt2 = $pdo->prepare("SELECT id FROM respostas_batalha WHERE batalha_id = ? AND usuario_id = ?");
$stmt2->execute([$batalha_id, $usuario_id]);
if ($stmt2->fetch()) {
    header("Location: batalha.php?erro=ja_respondeu");
    exit();
}
 
// ─── CORREÇÃO DA RESPOSTA ──────────────────────────────────────────────────
// Normaliza os dois lados: tira espaços, converte para minúsculas
// Assim "  42 " == "42" == "42" == "42,0" não — mas "42" == "42" sim
$resposta_aluno  = strtolower(trim($resposta));
$resposta_certa  = strtolower(trim($batalha['resposta_correta']));
$correta         = ($resposta_aluno === $resposta_certa) ? 1 : 0;
 
// Registra a resposta no banco
$stmt3 = $pdo->prepare("
    INSERT INTO respostas_batalha (batalha_id, usuario_id, cla_id, resposta, correta)
    VALUES (?, ?, ?, ?, ?)
");
$stmt3->execute([$batalha_id, $usuario_id, $cla_id, $resposta, $correta]);
 
// ─── SE ACERTOU: dá as recompensas ────────────────────────────────────────
if ($correta) {
    $ouro = $batalha['recompensa_ouro'];
    $xp   = $batalha['recompensa_xp'];
 
    // Ouro vai para o CLÃ inteiro
    $pdo->prepare("UPDATE clas SET ouro_total = ouro_total + ? WHERE id = ?")
        ->execute([$ouro, $cla_id]);
 
    // XP vai só para o ALUNO que respondeu certo
    $pdo->prepare("UPDATE usuarios SET xp = xp + ? WHERE id = ?")
        ->execute([$xp, $usuario_id]);
 
    // Registra no histórico de vitórias
    $pdo->prepare("
        INSERT INTO batalhas_vencidas (batalha_id, cla_id, usuario_id, ouro_ganho, xp_ganho)
        VALUES (?, ?, ?, ?, ?)
    ")->execute([$batalha_id, $cla_id, $usuario_id, $ouro, $xp]);
 
    // Log visível no painel do mestre
    $nome = mysqli_real_escape_string($conn, $_SESSION['nome']);
    $titulo_batalha = mysqli_real_escape_string($conn, $batalha['titulo']);
    mysqli_query($conn, "INSERT INTO logs (mensagem) VALUES 
        ('⚔️ $nome acertou a batalha \"$titulo_batalha\" e ganhou $ouro ouro e $xp XP!')");
}
 
header("Location: batalha.php");
exit();
?>