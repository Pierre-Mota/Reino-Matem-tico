<link rel="stylesheet" href="css/estilo.css">
<?php
// (Incluir a trava de segurança igual ao admin.php aqui)

if(isset($_POST['dar_recompensa'])) {
    $aluno_id = $_POST['aluno_id'];
    $ouro_ganho = $_POST['ouro'];
    $xp_ganho = $_POST['xp'];

    $sql = "UPDATE usuarios SET ouro = ouro + $ouro_ganho, xp = xp + $xp_ganho WHERE id = $aluno_id";
    mysqli_query($conn, $sql);
    echo "<p style='color: green;'>Recompensa entregue!</p>";
}

// Busca todos os alunos
$alunos = mysqli_query($conn, "SELECT * FROM usuarios WHERE nivel_acesso = 'aluno'");
?>

<h3>Distribuir Recompensas</h3>
<table border="1">
    <tr>
        <th>Aluno</th>
        <th>Clã</th>
        <th>Ação</th>
    </tr>
    <?php while($a = mysqli_fetch_assoc($alunos)) { ?>
    <tr>
        <td><?php echo $a['nome_completo']; ?></td>
        <td>ID do Clã: <?php echo $a['cla_id']; ?></td>
        <td>
            <form method="POST">
                <input type="hidden" name="aluno_id" value="<?php echo $a['id']; ?>">
                <input type="number" name="ouro" placeholder="Ouro">
                <input type="number" name="xp" placeholder="XP">
                <button type="submit" name="dar_recompensa">Enviar</button>
            </form>
        </td>
    </tr>
    <?php } ?>
</table>