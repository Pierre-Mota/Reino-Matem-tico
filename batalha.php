<?php
require_once("auth.php");
    require_once("conexao.php");
    exigir_mestre();
    <?php
// ═══════════════════════════════════════════════════════════════════════
// INSTRUÇÃO: Adicione a função abaixo NO TOPO do processa_mestre.php
// (logo após o exigir_mestre(); )
// ═══════════════════════════════════════════════════════════════════════

/**
 * Cria uma notificação no banco.
 * $usuario_id = null → notificação global (todos os alunos verão)
 */
function criar_notificacao($pdo, $tipo, $titulo, $mensagem, $icone, $cor, $usuario_id = null) {
    $stmt = $pdo->prepare("
        INSERT INTO notificacoes (tipo, titulo, mensagem, icone, cor, usuario_id)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$tipo, $titulo, $mensagem, $icone, $cor, $usuario_id]);
}

// ═══════════════════════════════════════════════════════════════════════
// INSTRUÇÃO: Dentro de cada CASO do processa_mestre.php, adicione a 
// chamada criar_notificacao() ANTES do header() de redirecionamento.
// Veja os exemplos abaixo — substitua os comentários nos seus casos:
// ═══════════════════════════════════════════════════════════════════════

// ── No CASO add_ouro, antes do header(), adicione: ─────────────────────
/*
    criar_notificacao($pdo,
        'ouro',
        '💰 Tesouro recebido!',
        "O clã $nome_cla recebeu $qtd moedas de ouro do Mestre!",
        '💰', '#C89B3C'   // null = todos veem
    );
*/

// ── No CASO sub_ouro, antes do header(), adicione: ─────────────────────
/*
    criar_notificacao($pdo,
        'ouro',
        '💸 Tesouro removido',
        "O Mestre removeu $qtd moedas de ouro do clã $nome_cla.",
        '💸', '#ff4444'
    );
*/

// ── No CASO add_xp, antes do header(), adicione: ───────────────────────
/*
    criar_notificacao($pdo,
        'xp',
        '✨ XP Concedido!',
        "$nome_user recebeu +$qtd_xp XP do Mestre! Continue avançando!",
        '✨', '#55aaff',
        $id_usuario   // ← notificação SÓ para este aluno
    );
*/

// ── No CASO postar_missao, antes do header(), adicione: ────────────────
/*
    criar_notificacao($pdo,
        'sistema',
        '📜 Novo Decreto Real!',
        "O Mestre lançou: $titulo",
        '📜', '#ffaa00'   // null = todos veem
    );
*/

// ── No CASO criar_e_ativar_batalha, antes do header(), adicione: ───────
/*
    criar_notificacao($pdo,
        'batalha',
        '⚔️ BATALHA INICIADA!',
        "$titulo está ativa! Vá para a Arena e responda!",
        '⚔️', '#ff4444'   // null = todos veem
    );
*/

// ── No CASO encerrar_batalha, antes do header(), adicione: ─────────────
/*
    criar_notificacao($pdo,
        'batalha',
        '🏁 Batalha Encerrada',
        "A batalha \"$titulo_log\" foi encerrada pelo Mestre.",
        '🏁', '#888'      // null = todos veem
    );
*/
?>

if (isset($_POST['cla_id'], $_POST['quantidade'], $_POST['acao'])) {

    $cla_id    = intval($_POST['cla_id']);
    $quantidade = intval($_POST['quantidade']);
    $acao      = $_POST['acao'];

    if ($acao == 'add') {
        $sql = "UPDATE clas SET ouro_total = ouro_total + $quantidade WHERE id = $cla_id";
    } else {
        $sql = "UPDATE clas SET ouro_total = GREATEST(0, ouro_total - $quantidade) WHERE id = $cla_id";
    }

    if (mysqli_query($conn, $sql)) {
        header("Location: mestre.php?sucesso=ouro");
    } else {
        header("Location: mestre.php?erro=1");
    }
} else {
    header("Location: mestre.php");
}
exit();
?>