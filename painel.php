<?php
require_once("auth.php");
require_once("conexao.php");
exigir_login();

$id_logado = $_SESSION['id'];

$sql = "SELECT u.*, c.nome_cla, c.ouro_total as ouro_do_cla 
        FROM usuarios u 
        INNER JOIN clas c ON u.cla_id = c.id 
        WHERE u.id = '$id_logado'";

$query = mysqli_query($conn, $sql);

if (!$query) {
    die("Erro na Jornada: " . mysqli_error($conn));
}

$usuario = mysqli_fetch_assoc($query);

if (!$usuario) {
    die("Erro: Usuário não vinculado a um clã no Banco de Dados.");
}

$ouro_exibicao = $usuario['ouro_do_cla'] ?? 0;
$minha_classe  = trim($usuario['classe'] ?? 'Aventureiro');
$xp_atual      = $usuario['xp'] ?? 0;
$nivel_atual   = floor($xp_atual / 100) + 1;
$progresso     = $xp_atual % 100;

$funcoes = [
    'Guerreiro' => ['desc' => 'Domina cálculo mental e operações rápidas.'],
    'Mago'      => ['desc' => 'A mente brilhante para situações-problema.'],
    'Arqueiro'  => ['desc' => 'O revisor implacável. Foco total no alvo.'],
    'Clérigo'   => ['desc' => 'O pilar da disciplina. Mantém o grupo vivo.'],
    'Escriba'   => ['desc' => 'Copia toda a teoria e fórmulas no Grimório.'],
];

$info_exibicao = $funcoes[$minha_classe] ?? ['desc' => 'Aventureiro em jornada.'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Painel Hextech - Reino da Matemática</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

<!-- ─── BADGE DO CLÃ (fixo no topo esquerdo) ─── -->
<div class="badge-renegado">
    <div class="escudo-container">
        <img src="image_c30abb.jpg" alt="Escudo" id="escudo-rpg">
    </div>
    <div class="texto-clã">
        <small>MEMBRO DO</small>
        <strong><?php echo $usuario['nome_cla']; ?></strong>
    </div>
</div>

<!-- ─── LAYOUT PRINCIPAL ─── -->
<div class="layout-rpg">

    <!-- COLUNA ESQUERDA: Perfil -->
    <aside class="coluna-perfil">
        <h2 style="color: #C89B3C; margin-top:0;">👤 PERFIL</h2>
        <p><strong><?php echo $usuario['nome_completo']; ?></strong></p>
        <p style="color: #55aaff; font-size: 14px;"><?php echo $minha_classe; ?></p>

        <div class="status-group">
            <div class="stat-row">
                <span>HP</span>
                <div class="bar-bg"><div class="bar-fill hp" style="width:100%"></div></div>
            </div>
            <div class="stat-row">
                <span>XP (Nível <?php echo $nivel_atual; ?>)</span>
                <div class="bar-bg"><div class="bar-fill xp" style="width:<?php echo $progresso; ?>%"></div></div>
            </div>
        </div>

        <p style="font-size: 20px; color: gold;">
            💰 <?php echo $ouro_exibicao; ?>
            <small style="font-size: 10px; color: #eee;">OURO DO CLÃ</small>
        </p>

        <hr style="border: 0; border-top: 1px solid #333; margin: 20px 0;">
        <p><small>Sessão: <?php echo $usuario['login']; ?></small></p>
    </aside>

    <!-- COLUNA CENTRAL: Missões e decretos -->
    <main class="coluna-missoes">
        <div class="card-classe-lol">
            <h3>MANANCIAL DE CLASSE: <?php echo $minha_classe; ?></h3>
            <p><?php echo $info_exibicao['desc']; ?></p>
        </div>

        <div class="missao-placeholder">
            <h2 style="color: #C89B3C;">📜 MISSÕES ATIVAS</h2>

            <?php
            $sql_avisos   = "SELECT * FROM avisos ORDER BY data_postagem DESC LIMIT 1";
            $query_avisos = mysqli_query($conn, $sql_avisos);
            $missao       = mysqli_fetch_assoc($query_avisos);

            if ($missao): ?>
                <div class="missao-item">
                    <h4 style="color: <?php echo ($missao['tipo'] == 'boss_fight') ? '#ff4444' : '#ffaa00'; ?>;">
                        <?php echo $missao['titulo']; ?>
                        <small>(<?php echo strtoupper($missao['tipo']); ?>)</small>
                    </h4>
                    <p><?php echo nl2br($missao['conteudo']); ?></p>
                </div>
            <?php else: ?>
                <p>O Mestre está preparando os pergaminhos de desafio...</p>
            <?php endif; ?>

            <div class="divider-lol" style="height:2px; background:#333; margin:15px 0;"></div>
            <p style="font-style: italic; color: #888;">"A matemática é a magia mais pura de Runeterra."</p>
        </div>

        <?php if (eh_mestre()): ?>
            <a href="mestre.php" class="btn-mestre"
               style="background:#ffaa00; color:#000; padding:15px; display:block;
                      text-align:center; margin-top:20px; text-decoration:none;
                      font-weight:bold; border-radius:5px; box-shadow:0 0 15px #ffaa00;">
                🏰 ENTRAR NO SANTUÁRIO DO MESTRE
            </a>
        <?php endif; ?>

        <!-- Decretos -->
        <div style="margin:20px 0; padding:0; border-radius:12px; overflow:hidden;
                    box-shadow:0 0 25px rgba(200,155,60,0.3);">

            <div style="background:linear-gradient(135deg,#1a0e00,#3d2800);
                        border:2px solid #C89B3C; border-bottom:none;
                        padding:15px 20px; display:flex; align-items:center; gap:12px;
                        border-radius:12px 12px 0 0;">
                <span style="font-size:28px;">📜</span>
                <div>
                    <h2 style="margin:0; color:#C89B3C; font-size:16px; letter-spacing:3px;">
                        DECRETO REAL
                    </h2>
                    <small style="color:#888;">Última ordem do Mestre</small>
                </div>
                <?php
                $total_dec = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM avisos"));
                ?>
                <span style="margin-left:auto; background:#C89B3C; color:#010a13;
                             padding:3px 10px; border-radius:20px; font-size:12px; font-weight:bold;">
                    <?php echo $total_dec['total']; ?> decretos
                </span>
            </div>

            <?php
            $busca_avisos = mysqli_query($conn, "SELECT * FROM avisos ORDER BY id DESC LIMIT 3");
            if (mysqli_num_rows($busca_avisos) > 0):
                while ($aviso = mysqli_fetch_assoc($busca_avisos)):
                    $cor_tipo = match($aviso['tipo']) {
                        'boss_fight' => '#ff4444',
                        'missao'     => '#55aaff',
                        default      => '#C89B3C'
                    };
                    $icone_tipo = match($aviso['tipo']) {
                        'boss_fight' => '🔥',
                        'missao'     => '⚔️',
                        default      => '📢'
                    };
            ?>
            <div style="background:rgba(1,10,19,0.95); border:2px solid <?php echo $cor_tipo; ?>;
                        border-top:none; padding:15px 20px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <strong style="color:<?php echo $cor_tipo; ?>; font-size:15px;">
                        <?php echo $icone_tipo; ?> <?php echo htmlspecialchars($aviso['titulo']); ?>
                    </strong>
                    <span style="background:<?php echo $cor_tipo; ?>22; color:<?php echo $cor_tipo; ?>;
                                 padding:2px 8px; border-radius:10px; font-size:11px;
                                 border:1px solid <?php echo $cor_tipo; ?>;">
                        <?php echo strtoupper($aviso['tipo']); ?>
                    </span>
                </div>
                <p style="color:#ccc; margin:0; font-style:italic; line-height:1.6; font-size:14px;">
                    "<?php echo nl2br(htmlspecialchars($aviso['conteudo'])); ?>"
                </p>
                <small style="color:#555; display:block; margin-top:8px; text-align:right;">
                    🕐 <?php echo date('d/m/Y H:i', strtotime($aviso['data_postagem'])); ?>
                </small>
            </div>
            <?php endwhile; else: ?>
            <div style="background:rgba(1,10,19,0.95); border:2px solid #333; border-top:none;
                        padding:25px; text-align:center; border-radius:0 0 12px 12px;">
                <p style="color:#555; margin:0;">O Reino está em paz no momento.</p>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- COLUNA DIREITA: Botões de navegação -->
    <nav class="coluna-botoes">
        <a href="loja.php"       class="btn-circular" title="Loja">🛒</a>
        <a href="inventario.php" class="btn-circular" title="Inventário">🎒</a>
        <a href="ranking.php"    class="btn-circular" title="Ranking">🏆</a>
        <a href="grimorio.php"   class="btn-circular" title="Grimório">📖</a>
        <a href="batalha.php"    class="btn-circular" title="Arena de Batalha"
           style="border-color:#ff4444; color:#ff4444;">⚔️</a>
           <a href="minigame_senos.html" class="btn-circular" title="Minigame"
   style="border-color:#9b59b6; color:#9b59b6;">🎮</a>
        <a href="logout.php"     class="btn-circular btn-sair" title="Sair">🚪</a>
    </nav>

</div><!-- /layout-rpg -->

<!-- ─── MÚSICA ─── -->
<div class="music-container">
    <div id="volume-control" style="display:none; margin-bottom:10px;">
        <input type="range" id="volume-slider" min="0" max="1" step="0.1" value="0.3"
               style="accent-color:#C89B3C;">
    </div>
    <button id="btn-musica" onclick="toggleMusica()">
        <span id="icone-musica">🎵</span>
        <span id="texto-bardo">OUVIR O BARDO</span>
    </button>
</div>

<audio id="trilha-sonora" loop>
    <source src="golden_brown.mp3" type="audio/mpeg">
</audio>

<!-- ════════════════════════════════════════════════════
     SISTEMA DE NOTIFICAÇÕES
════════════════════════════════════════════════════ -->

<!-- Toasts aparecem aqui (canto superior direito) -->
<div id="toast-container" style="
    position:fixed; top:20px; right:20px; z-index:9999;
    display:flex; flex-direction:column; gap:10px;
    max-width:320px; pointer-events:none;
"></div>

<!-- Banner de batalha ativa (aparece no topo pulsando) -->
<div id="banner-batalha" style="
    display:none; position:fixed; top:0; left:0; right:0;
    background:linear-gradient(135deg,#8b0000,#ff4444);
    color:#fff; text-align:center; padding:12px 20px;
    font-weight:bold; font-size:15px; letter-spacing:1px;
    z-index:9998; cursor:pointer;
    box-shadow:0 4px 20px rgba(255,68,68,0.6);
    animation:piscar-banner 1.5s infinite;
" onclick="window.location.href='batalha.php'">
    ⚔️ <span id="banner-texto">BATALHA ATIVA!</span> — Clique para entrar na arena!
</div>

<!-- Barra discreta de status (canto inferior esquerdo) -->
<div id="status-bar" style="
    position:fixed; bottom:80px; left:20px;
    background:rgba(1,10,19,0.9); border:1px solid #333;
    border-radius:8px; padding:8px 14px;
    font-size:13px; color:#888; z-index:1000;
    transition:all 0.5s ease;
">
    <span id="status-ouro">💰 ...</span> &nbsp;|&nbsp;
    <span id="status-xp">✨ ...</span>
</div>

<style>
.toast-rpg {
    background:rgba(1,10,19,0.97);
    border-radius:8px; padding:14px 18px;
    box-shadow:0 4px 25px rgba(0,0,0,0.7);
    display:flex; align-items:flex-start; gap:12px;
    pointer-events:all;
    animation:entrar-toast 0.4s ease;
    border-left:4px solid #C89B3C;
    min-width:260px;
}
.toast-icone { font-size:24px; flex-shrink:0; margin-top:2px; }
.toast-titulo { font-weight:bold; font-size:14px; color:#F0E6D2; margin:0 0 4px 0; }
.toast-msg    { font-size:12px; color:#888; margin:0; line-height:1.4; }

@keyframes entrar-toast {
    from { opacity:0; transform:translateX(40px); }
    to   { opacity:1; transform:translateX(0); }
}
@keyframes sair-toast {
    from { opacity:1; transform:translateX(0); }
    to   { opacity:0; transform:translateX(40px); }
}
@keyframes piscar-banner {
    0%,100% { box-shadow:0 4px 20px rgba(255,68,68,0.6); }
    50%      { box-shadow:0 4px 40px rgba(255,68,68,1); }
}
.numero-subindo {
    position:fixed; font-weight:bold; font-size:20px;
    pointer-events:none; z-index:9999;
    animation:subir-numero 2s ease forwards;
}
@keyframes subir-numero {
    0%   { opacity:1; transform:translateY(0); }
    100% { opacity:0; transform:translateY(-80px); }
}
.status-mudou {
    border-color:#C89B3C !important;
    box-shadow:0 0 15px rgba(200,155,60,0.4);
}
</style>

<script>
// ─── MÚSICA ────────────────────────────────────────────
function toggleMusica() {
    var musica = document.getElementById("trilha-sonora");
    var btn    = document.getElementById("btn-musica");
    var texto  = document.getElementById("texto-bardo");
    var vol    = document.getElementById("volume-control");

    if (musica.paused) {
        musica.play().then(() => {
            btn.classList.add("tocando");
            texto.innerText = "BARDO TOCANDO";
            vol.style.display = "block";
        }).catch(() => {
            alert("O Bardo precisa de um clique inicial para tocar! Tente novamente.");
        });
    } else {
        musica.pause();
        btn.classList.remove("tocando");
        texto.innerText = "OUVIR O BARDO";
        vol.style.display = "none";
    }
}
document.getElementById("volume-slider").addEventListener("input", function(e) {
    document.getElementById("trilha-sonora").volume = e.target.value;
});

// ─── NOTIFICAÇÕES ──────────────────────────────────────
let ouroAnterior = null;
let xpAnterior   = null;
let batalhaAtiva = false;

function mostrarToast(titulo, mensagem, icone, cor, duracao = 5000) {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = 'toast-rpg';
    toast.style.borderLeftColor = cor || '#C89B3C';
    toast.innerHTML = `
        <span class="toast-icone">${icone || '🔔'}</span>
        <div>
            <p class="toast-titulo">${titulo}</p>
            <p class="toast-msg">${mensagem}</p>
        </div>`;
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.animation = 'sair-toast 0.4s ease forwards';
        setTimeout(() => toast.remove(), 400);
    }, duracao);
}

function animarGanho(texto, cor) {
    const el = document.createElement('div');
    el.className = 'numero-subindo';
    el.style.color = cor;
    el.style.left  = (window.innerWidth / 2 - 40) + 'px';
    el.style.top   = (window.innerHeight / 2) + 'px';
    el.textContent = texto;
    document.body.appendChild(el);
    setTimeout(() => el.remove(), 2000);
}

function atualizarStatusBar(ouro, xp) {
    const bar = document.getElementById('status-bar');
    document.getElementById('status-ouro').textContent = '💰 ' + ouro;
    document.getElementById('status-xp').textContent   = '✨ ' + xp + ' XP';

    if (ouroAnterior !== null && ouro > ouroAnterior) {
        animarGanho('+' + (ouro - ouroAnterior) + ' 💰', '#C89B3C');
        bar.classList.add('status-mudou');
        setTimeout(() => bar.classList.remove('status-mudou'), 3000);
    }
    if (xpAnterior !== null && xp > xpAnterior) {
        animarGanho('+' + (xp - xpAnterior) + ' ✨ XP', '#55aaff');
        const nivelAntes = Math.floor(xpAnterior / 100) + 1;
        const nivelAgora = Math.floor(xp / 100) + 1;
        if (nivelAgora > nivelAntes) {
            mostrarToast(
                '🎉 SUBIU DE NÍVEL!',
                'Você alcançou o Nível ' + nivelAgora + '! Continue avançando, Herói!',
                '⬆️', '#C89B3C', 8000
            );
        }
    }
    ouroAnterior = ouro;
    xpAnterior   = xp;
}

function atualizarBannerBatalha(batalha) {
    const banner = document.getElementById('banner-batalha');
    const layout = document.querySelector('.layout-rpg');

    if (batalha && !batalha.ja_respondeu) {
        if (!batalhaAtiva) {
            batalhaAtiva = true;
            banner.style.display = 'block';
            document.getElementById('banner-texto').textContent = batalha.titulo;
            if (layout) layout.style.paddingTop = '120px';

            const tipoCor = batalha.tipo === 'boss_fight' ? '#ff4444' : '#55aaff';
            mostrarToast(
                '⚔️ BATALHA INICIADA!',
                batalha.titulo + ' — ' + batalha.recompensa_ouro + ' ouro e ' + batalha.recompensa_xp + ' XP em jogo!',
                '🔥', tipoCor, 10000
            );
        }
    } else {
        if (batalhaAtiva) batalhaAtiva = false;
        banner.style.display = 'none';
        if (layout) layout.style.paddingTop = '';
    }
}

async function verificarNotificacoes() {
    try {
        const res = await fetch('check_notificacoes.php');
        if (!res.ok) return;
        const dados = await res.json();

        dados.notificacoes.forEach(n => {
            mostrarToast(n.titulo, n.mensagem, n.icone, n.cor);
        });

        atualizarStatusBar(dados.ouro_atual, dados.xp_atual);
        atualizarBannerBatalha(dados.batalha_ativa);

    } catch (e) {
        console.log('Radar offline:', e);
    }
}

// Inicia o radar imediatamente e a cada 10 segundos
verificarNotificacoes();
setInterval(verificarNotificacoes, 10000);
</script>

</body>
</html>