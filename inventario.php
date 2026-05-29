<?php
require_once("auth.php");
    require_once("conexao.php");
    exigir_login();

$usuario_id = $_SESSION['id'];

// GROUP BY agrupa itens iguais, SUM soma as quantidades
$sql_inv = "SELECT i.id as item_id, i.nome, i.descricao, i.icone, SUM(inv.quantidade) as total
            FROM inventario inv
            JOIN itens i ON inv.item_id = i.id
            WHERE inv.usuario_id = '$usuario_id'
            GROUP BY inv.item_id";

$res_inv = mysqli_query($conn, $sql_inv);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Inventário - Reino da Matemática</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body class="corpo-loja">
    <style>
    body {
        background: linear-gradient(rgba(0,0,0,0.75), rgba(0,0,0,0.75)),
                    url('tela_inventario.jpg') no-repeat center center fixed !important;
        background-size: cover !important;
    }
</style>

    <a href="painel.php" class="btn-voltar">⬅ VOLTAR AO PAINEL</a>

    <div style="max-width: 800px; margin: auto; padding: 20px; text-align: center;">
        <h1 class="titulo-hextech">🎒 MEU INVENTÁRIO</h1>
        <p style="color:#888;">Seus itens épicos acumulados na jornada</p>

        <?php if (mysqli_num_rows($res_inv) > 0): ?>
            <div style="display:flex; flex-wrap:wrap; gap:20px; justify-content:center; margin-top:20px;">
            <?php while($item = mysqli_fetch_assoc($res_inv)): ?>
                <div class="formulario-rpg" style="width:200px; padding:20px; text-align:center;">
                    <img src="img/<?php echo $item['icone']; ?>" width="60" 
                         onerror="this.style.display='none'"
                         style="margin-bottom:10px;">
                    <h3 style="color:#C89B3C;"><?php echo htmlspecialchars($item['nome']); ?></h3>
                    <p style="font-size:0.85em; color:#aaa;"><?php echo htmlspecialchars($item['descricao']); ?></p>
                    <p style="font-size:24px; color:gold; font-weight:bold;">x<?php echo $item['total']; ?></p>
                    <!-- Adicione dentro do card de cada item, após o número de quantidade -->
<?php 
// Poção do Tempo (id=1) e Pergaminho (id=2) são usados pelo professor
// Poção de XP (id=3) pode ser usada pelo próprio aluno
$pode_usar = true; // todos têm botão usar
if ($pode_usar): ?>
    <form action="usar_item.php" method="POST" style="margin-top:10px;">
        <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
        <button type="submit" class="btn-mestre" 
                style="background:#55aaff; color:#010a13; width:100%; padding:8px;"
                onclick="return confirm('Usar <?php echo htmlspecialchars($item['nome']); ?>?')">
            ⚡ USAR ITEM
        </button>
    </form>
<?php endif; ?>
                </div>
            <?php endwhile; ?>
            </div>

        <?php else: ?>
            <div class="formulario-rpg" style="margin-top:30px; padding:30px;">
                <p style="font-size:40px;">📦</p>
                <p style="color:#888;">Seu inventário está vazio.<br>Visite a loja e gaste seu ouro!</p>
                <a href="loja.php" class="btn-azul-brilhante" style="display:inline-block; margin-top:15px;">
                    🛒 IR À LOJA
                </a>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>