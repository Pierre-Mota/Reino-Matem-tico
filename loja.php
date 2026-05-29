<?php
require_once("auth.php");
    require_once("conexao.php");
    exigir_login();

$cla_id = $_SESSION['cla_id'];

// Puxa ouro do clã
$sql_ouro = "SELECT ouro_total, nome_cla FROM clas WHERE id = '$cla_id'";
$res_ouro = mysqli_query($conn, $sql_ouro);
$dados_cla = mysqli_fetch_assoc($res_ouro);

// Puxa itens
$query_itens = mysqli_query($conn, "SELECT * FROM itens");
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="css/estilo.css">
    <title>Bazar do Reino</title>
</head>
<body class="corpo-loja">
    <a href="painel.php" class="btn-voltar">⬅ VOLTAR AO PAINEL</a>

    <div style="text-align: center; padding: 20px;">
        <h1 class="titulo-hextech">🛒 Loja do Mestre 🧙‍♂️🪙 </h1>
        <p>Tesouro do Clã (<?php echo $dados_cla['nome_cla']; ?>): <span style="color: gold;">💰 <?php echo $dados_cla['ouro_total']; ?></span></p>
    </div>

    <div style="display: flex; justify-content: center; gap: 20px; flex-wrap: wrap; padding: 20px;">
        <?php while($item = mysqli_fetch_assoc($query_itens)): ?>
        <div class="formulario-rpg" style="width: 250px; padding: 20px;">
            <img src="img/<?php echo $item['icone']; ?>" width="60" style="margin-bottom: 10px;">
            <h3><?php echo $item['nome']; ?></h3>
            <p style="font-size: 0.9em; min-height: 50px;"><?php echo $item['descricao']; ?></p>
            <p style="color: gold; font-weight: bold;">💰 <?php echo $item['preco']; ?></p>
            
            <form action="processa_compra.php" method="POST">
                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                <button type="submit" class="btn-azul-brilhante">COMPRAR</button>
            </form>
        </div>
        <?php endwhile; ?>
    </div>
</body>
</html>