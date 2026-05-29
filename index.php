<?php
session_start();
// Se já estiver logado, vai direto pro painel
if (isset($_SESSION['id'])) {
    header("Location: painel.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Login - Reino da Matemática</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body class="corpo-login">

    <div class="caixa-centralizada">
        <div class="formulario-rpg">

            <h1 class="titulo-hextech">REINO MATEMÁTICA</h1>
            <p class="subtitulo-login">Identifique-se, Viajante</p>

            <form action="login.php" method="POST">

                <input type="text" name="usuario" placeholder="Seu Login"
                       class="campo-login" required>

                <input type="password" name="senha" placeholder="Sua Senha"
                       class="campo-login" required>

                <button type="submit" class="btn-azul-brilhante">ENTRAR NO REINO</button>

                <p class="link-cadastro">
                    Novo por aqui? 
                    <a href="cadastro.php">Recrutar Novo Herói</a>
                </p>

            </form>
        </div>
    </div>

    <!-- Botão de música -->
<button id="btn-musica" onclick="toggleMusica()" 
        style="position: fixed; bottom: 20px; right: 20px; 
               background: #010a13; border: 2px solid #c89b3c; 
               color: #c89b3c; padding: 10px 16px; 
               cursor: pointer; font-size: 18px; border-radius: 6px;">
    🔇
</button>

<audio id="musica-fundo" loop>
    <source src="audio/Golden_Brown.mp3" type="audio/mpeg">
</audio>

<script>
    let tocando = false;
    const musica = document.getElementById('musica-fundo');
    const btn = document.getElementById('btn-musica');

    // Toca ao primeiro clique em qualquer lugar
    document.addEventListener('click', function () {
        if (!tocando) {
            musica.play();
            tocando = true;
            btn.textContent = '🔊';
        }
    }, { once: true });

    function toggleMusica() {
        if (tocando) {
            musica.pause();
            btn.textContent = '🔇';
        } else {
            musica.play();
            btn.textContent = '🔊';
        }
        tocando = !tocando;
    }
</script>