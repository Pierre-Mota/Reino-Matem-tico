<?php
require_once("auth.php");
require_once("conexao.php");
exigir_mestre();

$acao      = $_POST['acao'] ?? '';
$mestre_id = $_SESSION['id'];

// ─── FUNÇÃO: Criar notificação no banco ────────────────────────────────
// null em $usuario_id = notificação global (todos veem)
function criar_notificacao($pdo, $tipo, $titulo, $mensagem, $icone, $cor, $usuario_id = null) {
    $stmt = $pdo->prepare("
        INSERT INTO notificacoes (tipo, titulo, mensagem, icone, cor, usuario_id)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$tipo, $titulo, $mensagem, $icone, $cor, $usuario_id]);
}

// ─── CASO 1: DAR OURO AO CLÃ ───────────────────────────────────────────
if ($acao == "add_ouro") {
    $id_cla = intval($_POST['id_cla']);
    $qtd    = intval($_POST['qtd_ouro']);

    mysqli_query($conn, "UPDATE clas SET ouro_total = ouro_total + $qtd WHERE id = $id_cla");

    $res_cla   = mysqli_query($conn, "SELECT nome_cla FROM clas WHERE id = $id_cla");
    $dados_cla = mysqli_fetch_assoc($res_cla);
    $nome_cla  = mysqli_real_escape_string($conn, $dados_cla['nome_cla']);

    mysqli_query($conn, "INSERT INTO logs (mensagem) 
                         VALUES ('Mestre concedeu $qtd de ouro ao $nome_cla.')");

    criar_notificacao($pdo,
        'ouro',
        '💰 Tesouro recebido!',
        "O clã $nome_cla recebeu $qtd moedas de ouro do Mestre!",
        '💰', '#C89B3C'
    );

    header("Location: mestre.php?sucesso=ouro");
    exit();
}

// ─── CASO 2: TIRAR OURO DO CLÃ ─────────────────────────────────────────
if ($acao == "sub_ouro") {
    $id_cla = intval($_POST['id_cla']);
    $qtd    = intval($_POST['qtd_ouro']);

    mysqli_query($conn, "UPDATE clas SET ouro_total = GREATEST(0, ouro_total - $qtd) WHERE id = $id_cla");

    $res_cla   = mysqli_query($conn, "SELECT nome_cla FROM clas WHERE id = $id_cla");
    $dados_cla = mysqli_fetch_assoc($res_cla);
    $nome_cla  = mysqli_real_escape_string($conn, $dados_cla['nome_cla']);

    mysqli_query($conn, "INSERT INTO logs (mensagem) 
                         VALUES ('Mestre removeu $qtd de ouro do $nome_cla.')");

    criar_notificacao($pdo,
        'ouro',
        '💸 Tesouro removido',
        "O Mestre removeu $qtd moedas de ouro do clã $nome_cla.",
        '💸', '#ff4444'
    );

    header("Location: mestre.php?sucesso=ouro");
    exit();
}

// ─── CASO 3: DAR XP AO ALUNO ───────────────────────────────────────────
if ($acao == "add_xp") {
    $id_usuario = intval($_POST['id_usuario']);
    $qtd_xp     = intval($_POST['qtd_xp']);

    mysqli_query($conn, "UPDATE usuarios SET xp = xp + $qtd_xp WHERE id = $id_usuario");

    $res_user   = mysqli_query($conn, "SELECT nome_completo FROM usuarios WHERE id = $id_usuario");
    $dados_user = mysqli_fetch_assoc($res_user);
    $nome_user  = mysqli_real_escape_string($conn, $dados_user['nome_completo']);

    mysqli_query($conn, "INSERT INTO logs (mensagem) 
                         VALUES ('Mestre concedeu $qtd_xp XP a $nome_user.')");

    criar_notificacao($pdo,
        'xp',
        '✨ XP Concedido!',
        "$nome_user recebeu +$qtd_xp XP do Mestre! Continue avançando!",
        '✨', '#55aaff',
        $id_usuario
    );

    header("Location: mestre.php?sucesso=xp");
    exit();
}

// ─── CASO 4: LANÇAR DECRETO/MISSÃO ─────────────────────────────────────
if ($acao == "postar_missao") {
    $titulo = mysqli_real_escape_string($conn, $_POST['titulo_missao']);
    $texto  = mysqli_real_escape_string($conn, $_POST['conteudo_missao']);
    $tipo   = mysqli_real_escape_string($conn, $_POST['tipo_missao'] ?? 'aviso');

    mysqli_query($conn, "INSERT INTO avisos (titulo, conteudo, tipo) 
                         VALUES ('$titulo', '$texto', '$tipo')");

    mysqli_query($conn, "INSERT INTO logs (mensagem) 
                         VALUES ('Mestre lançou o decreto: $titulo')");

    criar_notificacao($pdo,
        'sistema',
        '📜 Novo Decreto Real!',
        "O Mestre lançou: $titulo",
        '📜', '#ffaa00'
    );

    header("Location: mestre.php?sucesso=decreto");
    exit();
}

// ─── CASO 5: ADICIONAR ITEM AO GRIMÓRIO ────────────────────────────────
if ($acao == "postar_grimorio") {
    $titulo_g   = mysqli_real_escape_string($conn, $_POST['titulo_grimorio']);
    $conteudo_g = mysqli_real_escape_string($conn, $_POST['conteudo_grimorio']);
    $data_g     = mysqli_real_escape_string($conn, $_POST['data_grimorio']);

    mysqli_query($conn, "INSERT INTO grimorio (titulo, conteudo, data_aula, mestre_id) 
                         VALUES ('$titulo_g', '$conteudo_g', '$data_g', $mestre_id)");

    mysqli_query($conn, "INSERT INTO logs (mensagem) 
                         VALUES ('Mestre registrou no Grimório: $titulo_g')");

    header("Location: mestre.php?sucesso=grimorio");
    exit();
}

// ─── CASO 6: CRIAR BATALHA (salva ou já ativa) ─────────────────────────
if ($acao == "criar_batalha" || $acao == "criar_e_ativar_batalha") {

    $titulo   = trim($_POST['titulo_batalha']);
    $questao  = trim($_POST['questao_batalha']);
    $resposta = trim($_POST['resposta_correta']);
    $dica     = trim($_POST['dica_batalha'] ?? '');
    $ouro     = (int) $_POST['recompensa_ouro'];
    $xp       = (int) $_POST['recompensa_xp'];
    $tipo     = $_POST['tipo_batalha'] ?? 'normal';

    $status_inicial = ($acao == "criar_e_ativar_batalha") ? 'ativa' : 'aguardando';

    $stmt = $pdo->prepare("
        INSERT INTO batalhas (titulo, questao, resposta_correta, dica, recompensa_ouro, recompensa_xp, tipo, status, mestre_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$titulo, $questao, $resposta, $dica ?: null, $ouro, $xp, $tipo, $status_inicial, $mestre_id]);

    $msg_log = ($status_inicial == 'ativa')
        ? "Mestre ativou a batalha: $titulo"
        : "Mestre criou e salvou a batalha: $titulo";

    mysqli_query($conn, "INSERT INTO logs (mensagem) VALUES ('" . mysqli_real_escape_string($conn, $msg_log) . "')");

    if ($status_inicial == 'ativa') {
        criar_notificacao($pdo,
            'batalha',
            '⚔️ BATALHA INICIADA!',
            "$titulo está ativa! Vá para a Arena e responda!",
            '⚔️', '#ff4444'
        );
    }

    header("Location: mestre.php?sucesso=batalha");
    exit();
}

// ─── CASO 7: ATIVAR BATALHA SALVA ──────────────────────────────────────
if ($acao == "ativar_batalha") {
    $batalha_id = (int) $_POST['batalha_id'];

    $ativa = $pdo->query("SELECT id FROM batalhas WHERE status = 'ativa' LIMIT 1")->fetch();
    if ($ativa) {
        header("Location: mestre.php?erro=ja_tem_batalha_ativa");
        exit();
    }

    $pdo->prepare("UPDATE batalhas SET status = 'ativa' WHERE id = ? AND status = 'aguardando'")
        ->execute([$batalha_id]);

    $batalha_info = $pdo->prepare("SELECT titulo FROM batalhas WHERE id = ?");
    $batalha_info->execute([$batalha_id]);
    $info = $batalha_info->fetch();

    $titulo_log = mysqli_real_escape_string($conn, $info['titulo']);
    mysqli_query($conn, "INSERT INTO logs (mensagem) VALUES ('⚔️ Mestre ativou a batalha: $titulo_log')");

    criar_notificacao($pdo,
        'batalha',
        '⚔️ BATALHA INICIADA!',
        "{$info['titulo']} está ativa! Vá para a Arena e responda!",
        '⚔️', '#ff4444'
    );

    header("Location: mestre.php?sucesso=batalha");
    exit();
}

// ─── CASO 8: ENCERRAR BATALHA ATIVA ────────────────────────────────────
if ($acao == "encerrar_batalha") {
    $batalha_id = (int) $_POST['batalha_id'];

    $pdo->prepare("UPDATE batalhas SET status = 'encerrada', encerrado_em = NOW() WHERE id = ?")
        ->execute([$batalha_id]);

    $batalha_info = $pdo->prepare("SELECT titulo FROM batalhas WHERE id = ?");
    $batalha_info->execute([$batalha_id]);
    $info = $batalha_info->fetch();

    $titulo_log = mysqli_real_escape_string($conn, $info['titulo']);
    mysqli_query($conn, "INSERT INTO logs (mensagem) VALUES ('🏁 Mestre encerrou a batalha: $titulo_log')");

    criar_notificacao($pdo,
        'batalha',
        '🏁 Batalha Encerrada',
        "A batalha \"{$info['titulo']}\" foi encerrada pelo Mestre.",
        '🏁', '#888'
    );

    header("Location: mestre.php?sucesso=batalha");
    exit();
}

// ─── CASO 9: DELETAR BATALHA SALVA ─────────────────────────────────────
if ($acao == "deletar_batalha") {
    $batalha_id = (int) $_POST['batalha_id'];

    $pdo->prepare("DELETE FROM batalhas WHERE id = ? AND status = 'aguardando'")
        ->execute([$batalha_id]);

    header("Location: mestre.php");
    exit();
}



// ─── DELETAR DECRETO/MISSÃO ─────────────────────────────────────────────
if ($acao == "deletar_decreto") {
    $aviso_id = (int) $_POST['aviso_id'];

    // Busca o título antes de deletar (para o log)
    $info = $pdo->prepare("SELECT titulo FROM avisos WHERE id = ?");
    $info->execute([$aviso_id]);
    $dados = $info->fetch();
    $titulo_log = $dados ? $dados['titulo'] : 'desconhecido';

    $pdo->prepare("DELETE FROM avisos WHERE id = ?")->execute([$aviso_id]);

    $pdo->prepare("INSERT INTO logs (mensagem) VALUES (?)")
        ->execute(["Mestre deletou o decreto: $titulo_log"]);

    header("Location: mestre.php?sucesso=decreto_deletado");
    exit();
}
// ─── DELETAR ENTRADA DO GRIMÓRIO ────────────────────────────────────────
if ($acao == "deletar_grimorio") {
    $grimorio_id = (int) $_POST['grimorio_id'];

    $info = $pdo->prepare("SELECT titulo FROM grimorio WHERE id = ?");
    $info->execute([$grimorio_id]);
    $dados = $info->fetch();
    $titulo_log = $dados ? $dados['titulo'] : 'desconhecido';

    $pdo->prepare("DELETE FROM grimorio WHERE id = ?")->execute([$grimorio_id]);

    $pdo->prepare("INSERT INTO logs (mensagem) VALUES (?)")
        ->execute(["Mestre removeu do Grimório: $titulo_log"]);

    header("Location: mestre.php?sucesso=grimorio_deletado");
    exit();
}
// Se nenhuma ação reconhecida, volta para o mestre
header("Location: mestre.php");
exit();
?>