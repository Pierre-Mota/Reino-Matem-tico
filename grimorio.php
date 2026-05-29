<?php
require_once("auth.php");
    require_once("conexao.php");
    exigir_login();

// Busca todas as aulas do grimório
$sql = "SELECT g.*, u.nome_completo as mestre_nome 
        FROM grimorio g
        LEFT JOIN usuarios u ON g.mestre_id = u.id
        ORDER BY g.data_aula DESC";
$res = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Grimório - Reino da Matemática</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body style="
    background: linear-gradient(rgba(0,0,0,0.72), rgba(0,0,0,0.72)),
    url('tela_grimorio.jpg') no-repeat center center fixed;
    background-size: cover;
    color: white;
    font-family: sans-serif;">
    <a href="painel.php" class="btn-voltar">⬅ VOLTAR AO PAINEL</a>

    <div style="max-width: 850px; margin: auto; padding: 20px;">
        <h1 class="titulo-hextech" style="text-align:center;">📖 GRIMÓRIO DO REINO</h1>
        <p style="text-align:center; color:#888;">Registro de todos os ensinamentos e feitiços matemáticos</p>

        <?php if (mysqli_num_rows($res) > 0): ?>
            <?php while($aula = mysqli_fetch_assoc($res)): ?>
            <div class="formulario-rpg" style="margin-bottom:20px; padding:20px; text-align:left;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <h3 style="color:#C89B3C; margin:0;">
                        📜 <?php echo htmlspecialchars($aula['titulo']); ?>
                    </h3>
                    <small style="color:#888;">
                        📅 <?php echo date('d/m/Y', strtotime($aula['data_aula'])); ?>
                    </small>
                </div>
                <hr style="border:0; border-top:1px solid #333; margin:10px 0;">
                <p style="color:#ddd; line-height:1.7;">
                    <?php echo nl2br(htmlspecialchars($aula['conteudo'])); ?>
                </p>
                <small style="color:#555;">
                    Registrado por: <?php echo htmlspecialchars($aula['mestre_nome'] ?? 'Mestre'); ?>
                </small>
            </div>
            <?php endwhile; ?>

        <?php else: ?>
            <div class="formulario-rpg" style="text-align:center; padding:40px;">
                <p style="font-size:40px;">📖</p>
                <p style="color:#888;">O Grimório ainda está vazio.<br>O Mestre registrará os ensinamentos em breve.</p>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>