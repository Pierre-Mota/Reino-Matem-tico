<?php
require_once("auth.php");
    require_once("conexao.php");
    exigir_login();

// Ranking individual por XP
$sql_herois = "SELECT u.nome_completo, u.xp, u.classe, c.nome_cla
               FROM usuarios u
               LEFT JOIN clas c ON u.cla_id = c.id
               WHERE u.nivel_acesso = 'aluno'
               ORDER BY u.xp DESC";
$res_herois = mysqli_query($conn, $sql_herois);

// Ranking de clãs por ouro
$sql_clas = "SELECT nome_cla, ouro_total 
             FROM clas 
             ORDER BY ouro_total DESC";
$res_clas = mysqli_query($conn, $sql_clas);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="css/estilo.css">
    <title>Hall da Fama</title>
</head>
<body style="
    background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)),
    url('tela_ranking.jpg') no-repeat center center fixed;
    background-size: cover;
    color: white;
    font-family: sans-serif;">
    <a href="painel.php" class="btn-voltar">⬅ VOLTAR AO PAINEL</a>

    <div style="max-width: 900px; margin: auto; text-align: center; padding: 20px;">
        <h1 class="titulo-hextech">🏆 HALL DA FAMA</h1>

        <!-- RANKING DE HERÓIS -->
        <h2 style="color: #C89B3C; margin-top: 30px;">⚔️ Ranking de Heróis</h2>
        <table style="width:100%; background:rgba(1,10,19,0.9); border-collapse:collapse; border:1px solid #C89B3C;">
            <thead>
                <tr style="background:#C89B3C; color:#010A13;">
                    <th style="padding:15px;">POSIÇÃO</th>
                    <th>HERÓI</th>
                    <th>CLASSE</th>
                    <th>CLÃ</th>
                    <th>XP</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $pos = 1;
            $medalhas = ['🥇','🥈','🥉'];
            while ($aluno = mysqli_fetch_assoc($res_herois)):
                $medalha = $medalhas[$pos-1] ?? $pos.'º';
            ?>
                <tr style="border-bottom:1px solid #333;">
                    <td style="padding:15px; font-size:20px;"><?php echo $medalha; ?></td>
                    <td><?php echo htmlspecialchars($aluno['nome_completo']); ?></td>
                    <td style="color:#55aaff;"><?php echo htmlspecialchars($aluno['classe'] ?? 'Aventureiro'); ?></td>
                    <td><?php echo htmlspecialchars($aluno['nome_cla'] ?? 'Sem Clã'); ?></td>
                    <td style="color:gold; font-weight:bold;"><?php echo $aluno['xp']; ?> XP</td>
                </tr>
            <?php $pos++; endwhile; ?>
            </tbody>
        </table>

        <!-- RANKING DE CLÃS -->
        <h2 style="color:#C89B3C; margin-top:40px;">🏰 Ranking de Clãs</h2>
        <table style="width:100%; background:rgba(1,10,19,0.9); border-collapse:collapse; border:1px solid #C89B3C;">
            <thead>
                <tr style="background:#C89B3C; color:#010A13;">
                    <th style="padding:15px;">POSIÇÃO</th>
                    <th>CLÃ</th>
                    <th>OURO</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $pos2 = 1;
            while ($cla = mysqli_fetch_assoc($res_clas)):
                $medalha2 = $medalhas[$pos2-1] ?? $pos2.'º';
            ?>
                <tr style="border-bottom:1px solid #333;">
                    <td style="padding:15px; font-size:20px;"><?php echo $medalha2; ?></td>
                    <td style="font-weight:bold;"><?php echo htmlspecialchars($cla['nome_cla']); ?></td>
                    <td style="color:gold; font-weight:bold;">💰 <?php echo $cla['ouro_total']; ?></td>
                </tr>
            <?php $pos2++; endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>