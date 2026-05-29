<?php
session_start();
include("conexao.php");

if (isset($_SESSION['id'])) {
    header("Location: painel.php");
    exit();
}

$query_clas  = mysqli_query($conn, "SELECT * FROM clas");
$query_perso = mysqli_query($conn, "SELECT * FROM personagens");
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Novo Herói - Reino da Matemática</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body class="corpo-login">

<div class="caixa-centralizada">
    <div class="formulario-rpg">

        <h1 class="titulo-hextech">NOVO HERÓI</h1>
        <p class="subtitulo-login">Registre seu Herói Matemático</p>

        <form action="processa_cadastro.php" method="POST">

            <input type="text" name="nome" placeholder="⚔️ Nome Completo" class="campo-login" required>
            <input type="text" name="login" placeholder="🔑 Usuário (Login)" class="campo-login" required>
            <input type="password" name="senha" placeholder="🔒 Senha" class="campo-login" required>

            <label class="label-rpg">🏰 Escolha seu Clã:</label>
            <select name="cla_id" class="campo-login" required>
                <?php while($cla = mysqli_fetch_assoc($query_clas)): ?>
                    <option value="<?php echo $cla['id']; ?>">
                        <?php echo $cla['nome_cla']; ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label class="label-rpg" style="margin-top:15px;">⚡ Escolha sua Classe:</label>
            <select name="personagem_id" class="campo-login" required>
                <?php while($p = mysqli_fetch_assoc($query_perso)): ?>
                    <option value="<?php echo $p['id']; ?>">
                        <?php echo $p['nome']; ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <button type="submit" class="btn-azul-brilhante" style="margin-top:20px;">
                ⚔️ INICIAR JORNADA
            </button>

        </form>

        <p class="link-cadastro" style="margin-top:15px;">
            Já possui conta? <a href="index.php">Voltar ao login</a>
        </p>

    </div>
</div>

</body>
</html>