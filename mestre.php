<?php
require_once("auth.php");
require_once("conexao.php");
exigir_mestre();

// ─── QUERIES mysqli ────────────────────────────────────────────────────
$sql_clas   = "SELECT * FROM clas ORDER BY nome_cla ASC";
$query_clas = mysqli_query($conn, $sql_clas);

$sql_alunos   = "SELECT u.*, c.nome_cla FROM usuarios u 
                 JOIN clas c ON u.cla_id = c.id 
                 WHERE u.nivel_acesso = 'aluno' 
                 ORDER BY u.nome_completo ASC";
$query_alunos = mysqli_query($conn, $sql_alunos);

$query_logs = mysqli_query($conn, "SELECT * FROM logs ORDER BY data_registro DESC LIMIT 10");

$query_grimorio = mysqli_query($conn,
    "SELECT g.*, u.nome_completo as mestre_nome 
     FROM grimorio g 
     LEFT JOIN usuarios u ON g.mestre_id = u.id 
     ORDER BY g.data_aula DESC");

     // Busca TODOS os decretos (para listar com botão delete)
$query_decretos = mysqli_query($conn,
    "SELECT * FROM avisos ORDER BY data_postagem DESC");

// ─── QUERIES DE BATALHA (estavam só nos comentários — corrigido!) ──────
$batalha_ativa_agora = $pdo->query(
    "SELECT * FROM batalhas WHERE status = 'ativa' LIMIT 1"
)->fetch();

$lista_aguardando = $pdo->query(
    "SELECT * FROM batalhas WHERE status = 'aguardando' ORDER BY criado_em DESC"
)->fetchAll();

$lista_hist = $pdo->query(
    "SELECT b.*, COUNT(r.id) as total_respostas, SUM(r.correta) as total_certas
     FROM batalhas b
     LEFT JOIN respostas_batalha r ON b.id = r.batalha_id
     WHERE b.status = 'encerrada'
     GROUP BY b.id
     ORDER BY b.encerrado_em DESC LIMIT 10"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Santuário do Mestre - Reino da Matemática</title>
    <link rel="stylesheet" href="css/estilo.css">
    <style>
        .container-mestre  { padding: 40px; max-width: 1200px; margin: 0 auto; }
        .grid-mestre       { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        .secao-mestre      { background: rgba(1,10,19,0.9); border: 2px solid #C89B3C; padding: 20px; border-radius: 8px; }
        .tabela-mestre     { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .tabela-mestre th  { color: #C89B3C; text-align: left; border-bottom: 1px solid #C89B3C; padding: 10px; }
        .tabela-mestre td  { padding: 10px; border-bottom: 1px solid rgba(200,155,60,0.2); color: #ddd; }
        .input-ouro        { width: 60px; background: #010A13; border: 1px solid #C89B3C; color: #fff; padding: 5px; border-radius: 3px; }
        .btn-mestre        { background: #C89B3C; color: #010A13; border: none; padding: 5px 10px; cursor: pointer; font-weight: bold; border-radius: 3px; transition: 0.2s; }
        .btn-mestre:hover  { background: #F0E6D2; }

        /* Atualização automática da tabela de respostas */
        #tabela-respostas-wrap { transition: opacity 0.3s; }
        .atualizando { opacity: 0.5; }

        /* Badge de status da batalha */
        .badge-batalha-ativa {
            display: inline-flex; align-items: center; gap: 6px;
            background: rgba(255,68,68,0.15); border: 1px solid #ff4444;
            color: #ff4444; padding: 4px 12px; border-radius: 20px;
            font-size: 12px; font-weight: bold; animation: piscar 1.5s infinite;
        }
        @keyframes piscar {
            0%,100% { opacity: 1; } 50% { opacity: 0.5; }
        }

        /* Linha da tabela de respostas acende ao acertar */
        .linha-certa  { background: rgba(0,255,136,0.06) !important; }
        .linha-errada { background: rgba(255,68,68,0.04) !important; }

        /* Contador ao vivo */
        #contador-respostas { font-size: 28px; font-weight: bold; color: #ff4444; }
        #contador-certas    { font-size: 28px; font-weight: bold; color: #00ff88; }
    </style>
</head>
<body>
<div class="container-mestre">

    <!-- ─── MENSAGEM DE SUCESSO/ERRO ──────────────────────────────── -->
    <?php if (isset($_GET['sucesso'])): ?>
    <div style="background:rgba(0,200,0,0.15); border:1px solid #00cc00;
                color:#00ff88; padding:12px; border-radius:6px;
                text-align:center; margin-bottom:20px;">
        <?php
        $msgs = [
            'ouro'              => '💰 Tesouro do clã atualizado com sucesso!',
            'xp'                => '✨ XP concedido ao herói com sucesso!',
            'decreto'           => '📜 Decreto lançado no Reino!',
            'decreto_deletado'  => '🗑️ Decreto removido com sucesso!',
            'grimorio'          => '📖 Ensinamento registrado no Grimório!',
            'grimorio_deletado' => '🗑️ Ensinamento removido do Grimório!',
            'batalha'           => '⚔️ Batalha atualizada com sucesso!',
            'batalha_deletada'  => '🗑️ Batalha removida com sucesso!',
        ];
        echo $msgs[$_GET['sucesso']] ?? '✅ Ação realizada com sucesso!';
        ?>
    </div>
    <?php endif; ?>

    <?php if (isset($_GET['erro']) && $_GET['erro'] === 'ja_tem_batalha_ativa'): ?>
    <div style="background:rgba(255,68,68,0.15); border:1px solid #ff4444;
                color:#ff6666; padding:12px; border-radius:6px;
                text-align:center; margin-bottom:20px;">
        ⚠️ Já existe uma batalha ativa! Encerre-a antes de ativar outra.
    </div>
    <?php endif; ?>

    <h1 class="titulo-hextech" style="text-align:center;">🏛️ SANTUÁRIO DO MESTRE</h1>

    <!-- ════════════════════════════════════════════════════════════
         GRID PRINCIPAL (2 colunas)
    ════════════════════════════════════════════════════════════ -->
    <div class="grid-mestre">

        <!-- ─── LOG DE ACONTECIMENTOS (largura total) ──────────── -->
        <div class="secao-mestre" style="grid-column:span 2; border-color:#00d1ff;">
            <h2 style="color:#00d1ff;">🔔 ÚLTIMOS ACONTECIMENTOS NO REINO</h2>
            <div style="max-height:150px; overflow-y:auto; font-family:monospace; font-size:0.9em;">
                <?php while ($log = mysqli_fetch_assoc($query_logs)): ?>
                    <p style="border-bottom:1px solid #222; padding:5px; margin:0;">
                        <span style="color:#888;">
                            [<?php echo date('H:i', strtotime($log['data_registro'])); ?>]
                        </span>
                        <?php echo htmlspecialchars($log['mensagem']); ?>
                    </p>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- ─── DECRETOS / MISSÕES (largura total) ─────────────── -->
        <div class="secao-mestre" style="grid-column:span 2;">
            <h2 style="color:#ffaa00;">📜 LANÇAR NOVO DECRETO (MISSÃO)</h2>
            <form action="processa_mestre.php" method="POST">
                <input type="text" name="titulo_missao"
                       placeholder="Título da Missão (ex: O Enigma de Pitágoras)"
                       class="input-ouro" style="width:100%; margin-bottom:10px;" required>
                <textarea name="conteudo_missao"
                          placeholder="Descreva o desafio para os heróis..."
                          style="width:100%; background:#010A13; border:1px solid #C89B3C;
                                 color:#fff; padding:10px; height:80px; border-radius:4px;
                                 box-sizing:border-box;"></textarea>
                <div style="margin-top:10px; display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                    <select name="tipo_missao" class="input-ouro" style="width:auto;">
                        <option value="aviso">📢 Aviso Geral</option>
                        <option value="missao">⚔️ Missão Comum</option>
                        <option value="boss_fight">🔥 BOSS FIGHT (Difícil)</option>
                    </select>
                    <button type="submit" name="acao" value="postar_missao"
                            class="btn-mestre" style="padding:10px 20px;">
                        LANÇAR NO REINO
                    </button>
                </div>
            </form>
        </div>

        <!-- ─── TESOURARIA DE CLÃS ──────────────────────────────── -->
        <div class="secao-mestre">
            <h2 style="color:#C89B3C;">💰 TESOURARIA DE CLÃS</h2>
            <table class="tabela-mestre">
                <thead>
                    <tr>
                        <th>Clã</th>
                        <th>Ouro Atual</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($cla = mysqli_fetch_assoc($query_clas)): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($cla['nome_cla']); ?></strong></td>
                        <td style="color:gold;">💰 <?php echo $cla['ouro_total']; ?></td>
                        <td>
                            <form action="processa_mestre.php" method="POST"
                                  style="display:flex; gap:5px;">
                                <input type="hidden" name="id_cla" value="<?php echo $cla['id']; ?>">
                                <input type="number" name="qtd_ouro" placeholder="Ex: 50"
                                       class="input-ouro" required>
                                <button type="submit" name="acao" value="add_ouro"
                                        class="btn-mestre">+</button>
                                <button type="submit" name="acao" value="sub_ouro"
                                        class="btn-mestre" style="background:#ff4444; color:#fff;">-</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- ─── STATUS DOS HERÓIS ───────────────────────────────── -->
        <div class="secao-mestre">
            <h2 style="color:#55aaff;">🛡️ STATUS DOS HERÓIS</h2>
            <table class="tabela-mestre">
                <thead>
                    <tr>
                        <th>Aluno</th>
                        <th>XP Atual</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($aluno = mysqli_fetch_assoc($query_alunos)): ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($aluno['nome_completo']); ?><br>
                            <small style="color:#888;"><?php echo htmlspecialchars($aluno['nome_cla']); ?></small>
                        </td>
                        <td>✨ <?php echo $aluno['xp']; ?></td>
                        <td>
                            <form action="processa_mestre.php" method="POST"
                                  style="display:flex; gap:5px;">
                                <input type="hidden" name="id_usuario" value="<?php echo $aluno['id']; ?>">
                                <input type="number" name="qtd_xp" placeholder="XP"
                                       class="input-ouro" required>
                                <button type="submit" name="acao" value="add_xp"
                                        class="btn-mestre" style="background:#55aaff; color:#010a13;">
                                    ✨ Dar XP
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div><!-- /grid-mestre -->

    <!-- ════════════════════════════════════════════════════════════
         SEÇÃO DO GRIMÓRIO (fora do grid, largura total)
    ════════════════════════════════════════════════════════════ -->
    <div class="secao-mestre" style="margin-top:30px; border-color:#9b59b6;">
        <h2 style="color:#9b59b6;">📖 REGISTRAR NO GRIMÓRIO</h2>
        <form action="processa_mestre.php" method="POST">
            <input type="text" name="titulo_grimorio"
                   placeholder="Ex: Feitiços de Regra de Três"
                   class="input-ouro" style="width:100%; margin-bottom:10px;" required>
            <textarea name="conteudo_grimorio"
                      placeholder="Descreva o conteúdo ensinado hoje..."
                      style="width:100%; background:#010A13; border:1px solid #9b59b6;
                             color:#fff; padding:10px; height:100px; border-radius:4px;
                             box-sizing:border-box;"></textarea>
            <div style="display:flex; gap:10px; align-items:center; margin-top:10px; flex-wrap:wrap;">
                <label style="color:#9b59b6;">📅 Data da Aula:</label>
                <input type="date" name="data_grimorio"
                       value="<?php echo date('Y-m-d'); ?>"
                       style="background:#010A13; border:1px solid #9b59b6; color:#fff; padding:5px; border-radius:3px;">
                <button type="submit" name="acao" value="postar_grimorio"
                        class="btn-mestre" style="background:#9b59b6; color:#fff; padding:8px 20px;">
                    📖 REGISTRAR ENSINAMENTO
                </button>
            </div>
        </form>

        <?php if ($query_grimorio && mysqli_num_rows($query_grimorio) > 0): ?>
            <hr style="border:0; border-top:1px solid #9b59b6; margin:20px 0;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:10px;">
                <h3 style="color:#9b59b6; margin:0;">📚 Todos os Registros</h3>
                <button type="button" id="btn-del-grim" onclick="deletarSelecionadosGrimorio()"
                        style="display:none; background:rgba(255,68,68,0.15); color:#ff4444;
                               border:1px solid #ff4444; padding:6px 14px; border-radius:4px;
                               cursor:pointer; font-weight:bold; font-size:13px;">
                    🗑️ Deletar Selecionados
                </button>
            </div>
            <div style="max-height:380px; overflow-y:auto;">
            <?php while ($g = mysqli_fetch_assoc($query_grimorio)): ?>
            <div style="background:rgba(155,89,182,0.08); border:1px solid rgba(155,89,182,0.3);
                        border-left:3px solid #9b59b6;
                        padding:10px 14px; margin-bottom:8px; border-radius:4px;
                        display:flex; align-items:flex-start; gap:10px;">
                <input type="checkbox" class="chk-grim" value="<?php echo $g['id']; ?>"
                       onchange="atualizarBtnGrim()"
                       style="margin-top:4px; width:16px; height:16px; accent-color:#9b59b6; cursor:pointer; flex-shrink:0;">
                <div style="flex:1;">
                    <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:5px;">
                        <strong style="color:#ddd;"><?php echo htmlspecialchars($g['titulo']); ?></strong>
                        <small style="color:#888;">📅 <?php echo date('d/m/Y', strtotime($g['data_aula'])); ?></small>
                    </div>
                    <p style="color:#aaa; font-size:0.85em; margin:5px 0 3px 0; line-height:1.5;">
                        <?php echo htmlspecialchars(substr($g['conteudo'], 0, 130)); ?>...
                    </p>
                    <small style="color:#555;">✍️ <?php echo htmlspecialchars($g['mestre_nome'] ?? 'Mestre'); ?></small>
                </div>
                <form action="processa_mestre.php" method="POST" style="flex-shrink:0;">
                    <input type="hidden" name="grimorio_id" value="<?php echo $g['id']; ?>">
                    <button type="submit" name="acao" value="deletar_grimorio"
                            style="background:rgba(255,68,68,0.12); color:#ff4444; border:1px solid rgba(255,68,68,0.4);
                                   padding:5px 10px; border-radius:4px; cursor:pointer; font-size:13px; font-weight:bold; transition:0.2s;"
                            onmouseover="this.style.background='#ff4444';this.style.color='#fff'"
                            onmouseout="this.style.background='rgba(255,68,68,0.12)';this.style.color='#ff4444'"
                            onclick="return confirm('Deletar \'<?php echo htmlspecialchars($g['titulo'], ENT_QUOTES); ?>\'?')">
                        🗑️
                    </button>
                </form>
            </div>
            <?php endwhile; ?>
            </div>
        <?php elseif ($query_grimorio): ?>
            <p style="color:#666; margin-top:15px; font-style:italic;">Nenhum ensinamento registrado ainda.</p>
        <?php else: ?>
            <p style="color:#ff4444; margin-top:15px;">⚠️ Tabela do Grimório não encontrada.</p>
        <?php endif; ?>
    </div>

    <!-- DECRETOS EXISTENTES -->
    <div class="secao-mestre" style="margin-top:20px; border-color:#ffaa00;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; flex-wrap:wrap; gap:10px;">
            <h2 style="color:#ffaa00; margin:0;">📋 DECRETOS EXISTENTES</h2>
            <button type="button" id="btn-del-dec" onclick="deletarSelecionadosDecretos()"
                    style="display:none; background:rgba(255,68,68,0.15); color:#ff4444;
                           border:1px solid #ff4444; padding:6px 14px; border-radius:4px;
                           cursor:pointer; font-weight:bold; font-size:13px;">
                🗑️ Deletar Selecionados
            </button>
        </div>
        <?php
        $q_dec2 = mysqli_query($conn, "SELECT * FROM avisos ORDER BY data_postagem DESC");
        if (mysqli_num_rows($q_dec2) > 0):
        ?>
        <div style="max-height:320px; overflow-y:auto;">
        <?php while ($dec = mysqli_fetch_assoc($q_dec2)):
            $cor_dec   = match($dec['tipo']) { 'boss_fight'=>'#ff4444','missao'=>'#55aaff',default=>'#C89B3C' };
            $icone_dec = match($dec['tipo']) { 'boss_fight'=>'🔥','missao'=>'⚔️',default=>'📢' };
        ?>
        <div style="background:rgba(255,255,255,0.02); border:1px solid #222;
                    border-left:3px solid <?php echo $cor_dec; ?>;
                    padding:10px 14px; border-radius:4px; margin-bottom:8px;
                    display:flex; align-items:flex-start; gap:10px;">
            <input type="checkbox" class="chk-dec" value="<?php echo $dec['id']; ?>"
                   onchange="atualizarBtnDec()"
                   style="margin-top:4px; width:16px; height:16px; accent-color:#ffaa00; cursor:pointer; flex-shrink:0;">
            <div style="flex:1;">
                <strong style="color:<?php echo $cor_dec; ?>;"><?php echo $icone_dec; ?> <?php echo htmlspecialchars($dec['titulo']); ?></strong>
                <p style="color:#aaa; font-size:13px; margin:3px 0; line-height:1.5;">
                    <?php echo htmlspecialchars(substr($dec['conteudo'],0,100)); ?><?php echo strlen($dec['conteudo'])>100?'...':''; ?>
                </p>
                <small style="color:#555;">🕐 <?php echo date('d/m/Y H:i', strtotime($dec['data_postagem'])); ?> | <?php echo strtoupper($dec['tipo']); ?></small>
            </div>
            <form action="processa_mestre.php" method="POST" style="flex-shrink:0;">
                <input type="hidden" name="aviso_id" value="<?php echo $dec['id']; ?>">
                <button type="submit" name="acao" value="deletar_decreto"
                        style="background:rgba(255,68,68,0.12); color:#ff4444; border:1px solid rgba(255,68,68,0.4);
                               padding:5px 10px; border-radius:4px; cursor:pointer; font-size:13px; font-weight:bold; transition:0.2s;"
                        onmouseover="this.style.background='#ff4444';this.style.color='#fff'"
                        onmouseout="this.style.background='rgba(255,68,68,0.12)';this.style.color='#ff4444'"
                        onclick="return confirm('Deletar este decreto?')">🗑️</button>
            </form>
        </div>
        <?php endwhile; ?>
        </div>
        <?php else: ?>
        <p style="color:#555; font-style:italic;">Nenhum decreto lançado ainda.</p>
        <?php endif; ?>
    </div>

    <!-- ════════════════════════════════════════════════════════════
         SEÇÃO DE BATALHAS (fora do grid, largura total)
    ════════════════════════════════════════════════════════════ -->
    <div class="secao-mestre" style="margin-top:30px; border-color:#ff4444;">
        <h2 style="color:#ff4444;">⚔️ GERENCIAR BATALHAS</h2>

        <?php if ($batalha_ativa_agora): ?>
        <!-- ══ BATALHA EM ANDAMENTO ══ -->
        <div style="background:rgba(255,68,68,0.08); border:1px solid #ff4444;
                    padding:20px; border-radius:8px; margin-bottom:20px;">

            <!-- Cabeçalho com título e botão encerrar -->
            <div style="display:flex; justify-content:space-between; align-items:flex-start;
                        flex-wrap:wrap; gap:15px; margin-bottom:20px;">
                <div>
                    <span class="badge-batalha-ativa">🔴 AO VIVO</span>
                    <h3 style="color:#ff4444; margin:8px 0 4px 0; font-size:20px;">
                        <?php echo htmlspecialchars($batalha_ativa_agora['titulo']); ?>
                    </h3>
                    <p style="color:#888; margin:0; font-size:13px;">
                        Tipo: <strong style="color:#ddd;">
                            <?php echo strtoupper(str_replace('_',' ', $batalha_ativa_agora['tipo'])); ?>
                        </strong>
                        &nbsp;|&nbsp; Recompensa:
                        <strong style="color:gold;">💰 <?php echo $batalha_ativa_agora['recompensa_ouro']; ?></strong>
                        <strong style="color:#55aaff;"> ✨ <?php echo $batalha_ativa_agora['recompensa_xp']; ?> XP</strong>
                    </p>
                    <p style="color:#666; margin:6px 0 0 0; font-size:12px; font-style:italic;">
                        Resposta correta (só você vê): 
                        <span style="color:#00ff88; font-family:monospace; font-size:14px;">
                            <?php echo htmlspecialchars($batalha_ativa_agora['resposta_correta']); ?>
                        </span>
                    </p>
                </div>
                <form action="processa_mestre.php" method="POST">
                    <input type="hidden" name="batalha_id"
                           value="<?php echo $batalha_ativa_agora['id']; ?>">
                    <button type="submit" name="acao" value="encerrar_batalha"
                            class="btn-mestre"
                            style="background:#ff4444; color:#fff; padding:12px 24px; font-size:15px;"
                            onclick="return confirm('Encerrar esta batalha agora? Os alunos não poderão mais responder.')">
                        🏁 ENCERRAR BATALHA
                    </button>
                </form>
            </div>

            <!-- Contadores ao vivo -->
            <?php
            $cont = $pdo->prepare("SELECT COUNT(*) as t, SUM(correta) as c FROM respostas_batalha WHERE batalha_id = ?");
            $cont->execute([$batalha_ativa_agora['id']]);
            $contagem = $cont->fetch();
            $total_r  = $contagem['t'] ?? 0;
            $total_c  = $contagem['c'] ?? 0;
            $total_e  = $total_r - $total_c;
            ?>
            <div style="display:flex; gap:20px; flex-wrap:wrap; margin-bottom:20px;">
                <div style="background:rgba(255,255,255,0.04); border:1px solid #333;
                            padding:15px 25px; border-radius:8px; text-align:center;">
                    <div id="contador-respostas"><?php echo $total_r; ?></div>
                    <small style="color:#888;">responderam</small>
                </div>
                <div style="background:rgba(0,255,136,0.06); border:1px solid #00ff88;
                            padding:15px 25px; border-radius:8px; text-align:center;">
                    <div id="contador-certas" style="font-size:28px; font-weight:bold; color:#00ff88;">
                        <?php echo $total_c; ?>
                    </div>
                    <small style="color:#888;">acertaram ✅</small>
                </div>
                <div style="background:rgba(255,68,68,0.06); border:1px solid #ff4444;
                            padding:15px 25px; border-radius:8px; text-align:center;">
                    <div style="font-size:28px; font-weight:bold; color:#ff4444;" id="contador-erradas">
                        <?php echo $total_e; ?>
                    </div>
                    <small style="color:#888;">erraram ❌</small>
                </div>
                <div style="display:flex; align-items:center; margin-left:auto;">
                    <small id="ultima-atualizacao" style="color:#444; font-size:11px;">
                        Atualizando a cada 5s...
                    </small>
                </div>
            </div>

            <!-- Tabela de respostas ao vivo -->
            <div id="tabela-respostas-wrap">
            <?php
            $respostas = $pdo->prepare(
                "SELECT r.*, u.nome_completo, c.nome_cla
                 FROM respostas_batalha r
                 JOIN usuarios u ON r.usuario_id = u.id
                 JOIN clas c ON r.cla_id = c.id
                 WHERE r.batalha_id = ?
                 ORDER BY r.enviado_em ASC"
            );
            $respostas->execute([$batalha_ativa_agora['id']]);
            $lista_respostas = $respostas->fetchAll();
            ?>
            <?php if ($lista_respostas): ?>
                <table class="tabela-mestre">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Herói</th>
                            <th>Clã</th>
                            <th>Resposta enviada</th>
                            <th>Resultado</th>
                            <th>Horário</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($lista_respostas as $i => $r): ?>
                        <tr class="<?php echo $r['correta'] ? 'linha-certa' : 'linha-errada'; ?>">
                            <td style="color:#555;"><?php echo $i + 1; ?>º</td>
                            <td><?php echo htmlspecialchars($r['nome_completo']); ?></td>
                            <td style="color:#C89B3C;"><?php echo htmlspecialchars($r['nome_cla']); ?></td>
                            <td style="font-family:monospace; font-size:15px; color:#fff;">
                                <?php echo htmlspecialchars($r['resposta']); ?>
                            </td>
                            <td>
                                <?php if ($r['correta']): ?>
                                    <span style="color:#00ff88; font-weight:bold;">✅ CERTO</span>
                                <?php else: ?>
                                    <span style="color:#ff4444;">❌ Errado</span>
                                <?php endif; ?>
                            </td>
                            <td style="color:#555; font-size:12px;">
                                <?php echo date('H:i:s', strtotime($r['enviado_em'])); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="text-align:center; padding:30px; color:#444;">
                    <p style="font-size:30px;">⏳</p>
                    <p>Nenhum aluno respondeu ainda...<br>
                    <small>A tabela atualiza automaticamente.</small></p>
                </div>
            <?php endif; ?>
            </div><!-- /tabela-respostas-wrap -->
        </div>

        <?php else: ?>
        <!-- ══ SEM BATALHA ATIVA: formulário para criar ══ -->
        <form action="processa_mestre.php" method="POST">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom:15px;">
                <div>
                    <label style="color:#ff4444; font-size:13px; display:block; margin-bottom:5px;">
                        📜 Título da Batalha
                    </label>
                    <input type="text" name="titulo_batalha"
                           placeholder="Ex: O Duelo de Frações"
                           class="input-ouro" style="width:100%;" required>
                </div>
                <div>
                    <label style="color:#ff4444; font-size:13px; display:block; margin-bottom:5px;">
                        🏷️ Tipo
                    </label>
                    <select name="tipo_batalha" class="input-ouro" style="width:100%;">
                        <option value="normal">⚔️ Normal</option>
                        <option value="boss_fight">🔥 Boss Fight</option>
                        <option value="torneio">🏆 Torneio</option>
                    </select>
                </div>
            </div>

            <label style="color:#ff4444; font-size:13px; display:block; margin-bottom:5px;">
                ❓ Questão / Desafio
            </label>
            <textarea name="questao_batalha"
                      placeholder="Descreva o desafio matemático completo aqui..."
                      style="width:100%; background:#010A13; border:1px solid #ff4444;
                             color:#fff; padding:12px; height:100px; border-radius:4px;
                             box-sizing:border-box; margin-bottom:15px;"
                      required></textarea>

            <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:10px; margin-bottom:15px;">
                <div>
                    <label style="color:#00ff88; font-size:13px; display:block; margin-bottom:5px;">
                        ✅ Resposta Correta
                    </label>
                    <input type="text" name="resposta_correta"
                           placeholder="Ex: 42"
                           class="input-ouro" style="width:100%;" required>
                </div>
                <div>
                    <label style="color:#888; font-size:13px; display:block; margin-bottom:5px;">
                        💡 Dica (opcional)
                    </label>
                    <input type="text" name="dica_batalha"
                           placeholder="Ex: Pense em MMC"
                           class="input-ouro" style="width:100%;">
                </div>
                <div>
                    <label style="color:#C89B3C; font-size:13px; display:block; margin-bottom:5px;">
                        💰 Ouro da Vitória
                    </label>
                    <input type="number" name="recompensa_ouro"
                           value="100" min="0"
                           class="input-ouro" style="width:100%;" required>
                </div>
                <div>
                    <label style="color:#55aaff; font-size:13px; display:block; margin-bottom:5px;">
                        ✨ XP da Vitória
                    </label>
                    <input type="number" name="recompensa_xp"
                           value="50" min="0"
                           class="input-ouro" style="width:100%;" required>
                </div>
            </div>

            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <button type="submit" name="acao" value="criar_batalha"
                        class="btn-mestre" style="background:#555; color:#fff; padding:10px 20px;">
                    💾 SALVAR (Ativar depois)
                </button>
                <button type="submit" name="acao" value="criar_e_ativar_batalha"
                        class="btn-mestre" style="background:#ff4444; color:#fff; padding:10px 20px;">
                    ⚔️ CRIAR E ATIVAR AGORA
                </button>
            </div>
        </form>
        <?php endif; ?>

        <!-- ══ BATALHAS SALVAS AGUARDANDO ATIVAÇÃO ══ -->
        <?php if ($lista_aguardando): ?>
        <hr style="border:0; border-top:1px solid #333; margin:25px 0;">
        <h3 style="color:#888;">⏳ Batalhas Salvas (aguardando ativação)</h3>
        <?php foreach ($lista_aguardando as $b): ?>
            <div style="background:rgba(255,255,255,0.03); border:1px solid #333;
                        padding:12px; border-radius:6px; margin-bottom:10px;
                        display:flex; justify-content:space-between; align-items:center;
                        flex-wrap:wrap; gap:10px;">
                <div>
                    <strong style="color:#ddd;"><?php echo htmlspecialchars($b['titulo']); ?></strong>
                    <small style="color:#555; display:block; margin-top:3px;">
                        💰 <?php echo $b['recompensa_ouro']; ?> ouro &nbsp;|&nbsp;
                        ✨ <?php echo $b['recompensa_xp']; ?> XP &nbsp;|&nbsp;
                        <?php echo strtoupper(str_replace('_',' ', $b['tipo'])); ?> &nbsp;|&nbsp;
                        Resposta: <span style="color:#00ff88; font-family:monospace;">
                            <?php echo htmlspecialchars($b['resposta_correta']); ?>
                        </span>
                    </small>
                </div>
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                    <?php if (!$batalha_ativa_agora): ?>
                    <form action="processa_mestre.php" method="POST" style="display:inline;">
                        <input type="hidden" name="batalha_id" value="<?php echo $b['id']; ?>">
                        <button type="submit" name="acao" value="ativar_batalha"
                                class="btn-mestre" style="background:#ff4444; color:#fff; padding:7px 14px;">
                            ▶️ ATIVAR
                        </button>
                    </form>
                    <?php endif; ?>
                    <form action="processa_mestre.php" method="POST" style="display:inline;">
                        <input type="hidden" name="batalha_id" value="<?php echo $b['id']; ?>">
                        <button type="submit" name="acao" value="deletar_batalha"
                                class="btn-mestre" style="background:#333; color:#ff4444; padding:7px 14px;"
                                onclick="return confirm('Deletar a batalha &quot;<?php echo htmlspecialchars($b['titulo'], ENT_QUOTES); ?>&quot;? Esta ação não pode ser desfeita.')">
                            🗑️ DELETAR
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <!-- ══ HISTÓRICO DE BATALHAS ENCERRADAS ══ -->
        <hr style="border:0; border-top:1px solid #333; margin:25px 0;">
        <h3 style="color:#888;">📜 Histórico de Batalhas Encerradas</h3>
        <?php if ($lista_hist): ?>
            <?php foreach ($lista_hist as $h): ?>
            <div style="background:rgba(255,255,255,0.02); border:1px solid #222;
                        padding:12px; border-radius:6px; margin-bottom:8px;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:5px; margin-bottom:5px;">
                    <strong style="color:#888;"><?php echo htmlspecialchars($h['titulo']); ?></strong>
                    <small style="color:#444;">
                        Encerrada: <?php echo $h['encerrado_em'] ? date('d/m/Y H:i', strtotime($h['encerrado_em'])) : '—'; ?>
                    </small>
                </div>
                <div style="display:flex; gap:15px; flex-wrap:wrap; align-items:center;">
                    <small style="color:#555;">
                        ⚔️ <?php echo $h['total_respostas']; ?> responderam
                    </small>
                    <small style="color:#00ff88;">
                        ✅ <?php echo $h['total_certas'] ?? 0; ?> acertaram
                    </small>
                    <small style="color:#ff4444;">
                        ❌ <?php echo ($h['total_respostas'] - ($h['total_certas'] ?? 0)); ?> erraram
                    </small>
                    <small style="color:#888;">
                        Resposta correta:
                        <span style="color:#C89B3C; font-family:monospace;">
                            <?php echo htmlspecialchars($h['resposta_correta']); ?>
                        </span>
                    </small>
                    <small style="color:#666;">
                        Tipo: <?php echo strtoupper(str_replace('_',' ', $h['tipo'])); ?>
                    </small>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:#444; font-style:italic;">Nenhuma batalha encerrada ainda.</p>
        <?php endif; ?>

    </div><!-- /secao batalhas -->

    <!-- ─── BOTÃO VOLTAR ──────────────────────────────────────── -->
    <div style="text-align:center; margin-top:40px; padding-bottom:40px;">
        <a href="painel.php"
           style="display:inline-block; background:#C89B3C; color:#010a13;
                  padding:14px 40px; border-radius:6px; font-weight:bold;
                  font-size:16px; text-decoration:none; letter-spacing:2px;
                  box-shadow:0 0 15px rgba(200,155,60,0.4);">
            ⬅ VOLTAR AO REINO
        </a>
    </div>

</div><!-- /container-mestre -->

<!-- ════════════════════════════════════════════════════════════
     ATUALIZAÇÃO AUTOMÁTICA DA TABELA DE RESPOSTAS (a cada 5s)
════════════════════════════════════════════════════════════ -->
<?php if ($batalha_ativa_agora): ?>
<script>
const BATALHA_ID = <?php echo $batalha_ativa_agora['id']; ?>;

async function atualizarRespostas() {
    try {
        const res  = await fetch('check_respostas.php?batalha_id=' + BATALHA_ID);
        const data = await res.json();

        // Atualiza contadores
        document.getElementById('contador-respostas').textContent = data.total;
        document.getElementById('contador-certas').textContent    = data.certas;
        document.getElementById('contador-erradas').textContent   = data.erradas;

        // Reconstrói a tabela
        const wrap = document.getElementById('tabela-respostas-wrap');
        if (data.respostas.length === 0) {
            wrap.innerHTML = `
                <div style="text-align:center; padding:30px; color:#444;">
                    <p style="font-size:30px;">⏳</p>
                    <p>Nenhum aluno respondeu ainda...<br>
                    <small>A tabela atualiza automaticamente.</small></p>
                </div>`;
        } else {
            let linhas = data.respostas.map((r, i) => `
                <tr class="${r.correta ? 'linha-certa' : 'linha-errada'}">
                    <td style="color:#555;">${i + 1}º</td>
                    <td><strong>${r.nome_completo}</strong><br><small style="color:#888;">${r.classe || 'Herói'} — ${r.nome_cla}</small></td>
                    <td style="color:#C89B3C;">${r.nome_cla}</td>
                    <td style="font-family:monospace; font-size:15px; color:#fff;">${r.resposta}</td>
                    <td>${r.correta
                        ? '<span style="color:#00ff88; font-weight:bold;">✅ CERTO</span>'
                        : '<span style="color:#ff4444;">❌ Errado</span>'}</td>
                    <td style="color:#555; font-size:12px;">${r.enviado_em}</td>
                </tr>`).join('');
            wrap.innerHTML = `
                <table class="tabela-mestre">
                    <thead>
                        <tr>
                            <th>#</th><th>Herói</th><th>Clã</th>
                            <th>Resposta enviada</th><th>Resultado</th><th>Horário</th>
                        </tr>
                    </thead>
                    <tbody>${linhas}</tbody>
                </table>`;
        }

        // Atualiza horário
        const agora = new Date();
        document.getElementById('ultima-atualizacao').textContent =
            'Última atualização: ' + agora.toLocaleTimeString('pt-BR');

    } catch(e) {
        console.log('Erro ao atualizar respostas:', e);
    }
}

// Atualiza a cada 5 segundos
setInterval(atualizarRespostas, 5000);
</script>
<?php endif; ?>


<script>
function atualizarBtnGrim() {
    const sel = document.querySelectorAll('.chk-grim:checked');
    const btn = document.getElementById('btn-del-grim');
    if (!btn) return;
    btn.style.display = sel.length > 0 ? 'inline-block' : 'none';
    btn.textContent = '🗑️ Deletar ' + sel.length + ' selecionado(s)';
}
function deletarSelecionadosGrimorio() {
    const ids = [...document.querySelectorAll('.chk-grim:checked')].map(c=>c.value);
    if (!ids.length || !confirm('Deletar ' + ids.length + ' ensinamento(s)?')) return;
    Promise.all(ids.map(id => {
        const fd = new FormData(); fd.append('acao','deletar_grimorio'); fd.append('grimorio_id',id);
        return fetch('processa_mestre.php',{method:'POST',body:fd});
    })).then(() => location.href='mestre.php?sucesso=grimorio_deletado');
}
function atualizarBtnDec() {
    const sel = document.querySelectorAll('.chk-dec:checked');
    const btn = document.getElementById('btn-del-dec');
    if (!btn) return;
    btn.style.display = sel.length > 0 ? 'inline-block' : 'none';
    btn.textContent = '🗑️ Deletar ' + sel.length + ' selecionado(s)';
}
function deletarSelecionadosDecretos() {
    const ids = [...document.querySelectorAll('.chk-dec:checked')].map(c=>c.value);
    if (!ids.length || !confirm('Deletar ' + ids.length + ' decreto(s)?')) return;
    Promise.all(ids.map(id => {
        const fd = new FormData(); fd.append('acao','deletar_decreto'); fd.append('aviso_id',id);
        return fetch('processa_mestre.php',{method:'POST',body:fd});
    })).then(() => location.href='mestre.php?sucesso=decreto_deletado');
}
</script>
</body>
</html>