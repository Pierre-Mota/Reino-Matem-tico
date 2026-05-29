<?php
/**
 * batalha.php — Arena de Batalha
 * Página do ALUNO — ver e responder a batalha ativa
 * Coloque na RAIZ do projeto
 */
require_once("auth.php");
require_once("conexao.php");
exigir_login();
 
$usuario_id = $_SESSION['id'];
$cla_id     = $_SESSION['cla_id'];
 
// Busca a batalha ativa no momento
$stmt = $pdo->prepare("SELECT * FROM batalhas WHERE status = 'ativa' ORDER BY criado_em DESC LIMIT 1");
$stmt->execute();
$batalha = $stmt->fetch();
 
// Verifica se este aluno já respondeu esta batalha
$ja_respondeu = false;
$minha_resposta = null;
if ($batalha) {
    $stmt2 = $pdo->prepare("SELECT * FROM respostas_batalha WHERE batalha_id = ? AND usuario_id = ?");
    $stmt2->execute([$batalha['id'], $usuario_id]);
    $minha_resposta = $stmt2->fetch();
    $ja_respondeu   = (bool) $minha_resposta;
}
 
// Conta quantos já responderam (para suspense)
$total_respostas = 0;
if ($batalha) {
    $stmt3 = $pdo->prepare("SELECT COUNT(*) FROM respostas_batalha WHERE batalha_id = ?");
    $stmt3->execute([$batalha['id']]);
    $total_respostas = $stmt3->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arena de Batalha — Reino da Matemática</title>
    <link rel="stylesheet" href="css/estilo.css">
    <style>
        body {
            background: linear-gradient(rgba(0,0,0,0.75), rgba(0,0,0,0.75)),
                        url('tela_batalha.jpg') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
        }
 
        .arena-container {
            max-width: 750px;
            margin: 0 auto;
            padding: 30px 20px;
        }
 
        /* Card da questão */
        .card-batalha {
            background: rgba(1, 10, 19, 0.95);
            border: 2px solid #ff4444;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 0 40px rgba(255, 68, 68, 0.3);
            animation: aparecer 0.5s ease;
        }
 
        @keyframes aparecer {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }
 
        /* Tipo da batalha */
        .badge-tipo {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 15px;
        }
        .badge-normal     { background: rgba(85,170,255,0.2); color: #55aaff; border: 1px solid #55aaff; }
        .badge-boss_fight { background: rgba(255,68,68,0.2);  color: #ff4444; border: 1px solid #ff4444; }
        .badge-torneio    { background: rgba(200,155,60,0.2); color: #C89B3C; border: 1px solid #C89B3C; }
 
        /* Questão em destaque */
        .texto-questao {
            font-size: 20px;
            color: #F0E6D2;
            line-height: 1.8;
            background: rgba(255,255,255,0.04);
            border-left: 4px solid #ff4444;
            padding: 20px;
            border-radius: 0 8px 8px 0;
            margin: 20px 0;
        }
 
        /* Input de resposta */
        .input-resposta {
            width: 100%;
            padding: 16px;
            font-size: 18px;
            background: #010A13;
            border: 2px solid #C89B3C;
            border-radius: 6px;
            color: #fff;
            text-align: center;
            box-sizing: border-box;
            transition: 0.3s;
        }
        .input-resposta:focus {
            border-color: #ff4444;
            box-shadow: 0 0 15px rgba(255,68,68,0.4);
            outline: none;
        }
 
        /* Botão enviar */
        .btn-atacar {
            width: 100%;
            padding: 16px;
            margin-top: 15px;
            background: linear-gradient(135deg, #8b0000, #ff4444);
            border: none;
            border-radius: 6px;
            color: #fff;
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 2px;
            cursor: pointer;
            text-transform: uppercase;
            transition: 0.3s;
        }
        .btn-atacar:hover {
            box-shadow: 0 0 25px rgba(255,68,68,0.7);
            transform: scale(1.02);
        }
        .btn-atacar:disabled {
            background: #333;
            color: #666;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
 
        /* Temporizador */
        .timer-box {
            text-align: center;
            font-size: 14px;
            color: #888;
            margin-top: 20px;
            padding: 10px;
            border-top: 1px solid #222;
        }
        #timer-contador { color: #C89B3C; font-weight: bold; }
 
        /* Resultado após responder */
        .resultado-certo  { background: rgba(0,200,0,0.1);  border: 1px solid #00cc00; color: #00ff88; padding: 20px; border-radius: 8px; text-align: center; }
        .resultado-errado { background: rgba(255,68,68,0.1); border: 1px solid #ff4444; color: #ff6666; padding: 20px; border-radius: 8px; text-align: center; }
        .resultado-aguarda { background: rgba(200,155,60,0.1); border: 1px solid #C89B3C; color: #C89B3C; padding: 20px; border-radius: 8px; text-align: center; }
 
        /* Tela de espera (sem batalha ativa) */
        .card-espera {
            background: rgba(1,10,19,0.9);
            border: 2px solid #333;
            border-radius: 10px;
            padding: 60px 30px;
            text-align: center;
        }
        .pulsar { animation: pulsar 2s infinite; }
        @keyframes pulsar {
            0%,100% { opacity: 1; }
            50%      { opacity: 0.4; }
        }
 
        /* Recompensas em destaque */
        .recompensas {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin: 15px 0;
            flex-wrap: wrap;
        }
        .recompensa-item {
            background: rgba(255,255,255,0.05);
            border: 1px solid #444;
            padding: 10px 20px;
            border-radius: 20px;
            font-size: 14px;
        }
    </style>
</head>
<body>
 
<a href="painel.php" class="btn-voltar">⬅ VOLTAR AO PAINEL</a>
 
<div class="arena-container">
    <h1 class="titulo-hextech" style="text-align:center; color:#ff4444; text-shadow: 0 0 20px rgba(255,68,68,0.5);">
        ⚔️ ARENA DE BATALHA
    </h1>
 
    <?php if (!$batalha): ?>
    <!-- ═══ SEM BATALHA ATIVA ═══ -->
    <div class="card-espera">
        <p style="font-size: 60px;" class="pulsar">🛡️</p>
        <h2 style="color: #555;">O Reino está em paz...</h2>
        <p style="color: #444; font-size: 14px;">Aguarde o Mestre lançar um desafio.</p>
        <p style="color: #333; font-size: 12px; margin-top: 30px;">
            Esta página se atualiza automaticamente.<br>
            Próxima verificação em <span id="contagem-espera">10</span>s
        </p>
    </div>
 
    <?php elseif ($ja_respondeu): ?>
    <!-- ═══ JÁ RESPONDEU — MOSTRA RESULTADO ═══ -->
    <div class="card-batalha">
        <span class="badge-tipo badge-<?php echo $batalha['tipo']; ?>">
            <?php echo strtoupper(str_replace('_',' ', $batalha['tipo'])); ?>
        </span>
        <h2 style="color:#C89B3C;"><?php echo htmlspecialchars($batalha['titulo']); ?></h2>
        <div class="texto-questao">
            <?php echo nl2br(htmlspecialchars($batalha['questao'])); ?>
        </div>
 
        <?php if ($minha_resposta['correta']): ?>
        <div class="resultado-certo">
            <p style="font-size:40px;">✅</p>
            <h3>RESPOSTA CORRETA!</h3>
            <p>Seu clã recebeu as recompensas desta batalha.</p>
            <div class="recompensas">
                <span class="recompensa-item">💰 +<?php echo $batalha['recompensa_ouro']; ?> Ouro</span>
                <span class="recompensa-item">✨ +<?php echo $batalha['recompensa_xp']; ?> XP</span>
            </div>
        </div>
        <?php else: ?>
        <div class="resultado-errado">
            <p style="font-size:40px;">❌</p>
            <h3>Resposta incorreta</h3>
            <p>Você respondeu: <strong><?php echo htmlspecialchars($minha_resposta['resposta']); ?></strong></p>
            <p style="font-size:13px; color:#888;">Aguarde o encerramento para ver a resposta certa.</p>
        </div>
        <?php endif; ?>
 
        <div class="timer-box">
            ⚔️ <?php echo $total_respostas; ?> herói(s) já responderam nesta batalha
        </div>
    </div>
 
    <?php else: ?>
    <!-- ═══ BATALHA ATIVA — FORMULÁRIO ═══ -->
    <div class="card-batalha">
        <span class="badge-tipo badge-<?php echo $batalha['tipo']; ?>">
            <?php echo strtoupper(str_replace('_',' ', $batalha['tipo'])); ?>
        </span>
        <h2 style="color: #ff4444; margin: 5px 0;">
            <?php echo htmlspecialchars($batalha['titulo']); ?>
        </h2>
 
        <div class="recompensas">
            <span class="recompensa-item">💰 <?php echo $batalha['recompensa_ouro']; ?> Ouro em jogo</span>
            <span class="recompensa-item">✨ <?php echo $batalha['recompensa_xp']; ?> XP em jogo</span>
            <span class="recompensa-item">⚔️ <?php echo $total_respostas; ?> já responderam</span>
        </div>
 
        <div class="texto-questao">
            <?php echo nl2br(htmlspecialchars($batalha['questao'])); ?>
        </div>
 
        <form action="processa_batalha.php" method="POST">
            <input type="hidden" name="batalha_id" value="<?php echo $batalha['id']; ?>">
            <input type="text"
                   name="resposta"
                   class="input-resposta"
                   placeholder="⚔️ Digite sua resposta aqui..."
                   autocomplete="off"
                   required>
            <button type="submit" class="btn-atacar">
                ⚔️ LANÇAR ATAQUE
            </button>
        </form>
 
        <div class="timer-box">
            🔄 Página se atualiza em <span id="timer-contador">10</span>s para verificar novas batalhas
        </div>
    </div>
    <?php endif; ?>
 
</div><!-- /arena-container -->
 
<script>
// Contador regressivo — atualiza a página automaticamente
let segundos = 10;
const el = document.getElementById('timer-contador') || document.getElementById('contagem-espera');
 
if (el) {
    const intervalo = setInterval(() => {
        segundos--;
        el.textContent = segundos;
        if (segundos <= 0) {
            clearInterval(intervalo);
            location.reload();
        }
    }, 1000);
}
</script>
 
</body>
</html>