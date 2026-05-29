<link rel="stylesheet" href="css/estilo.css">
<?php
session_start();
include("conexao.php");

// TRAVA DE SEGURANÇA: Só entra se for Mestre
if (!isset($_SESSION['id']) || $_SESSION['nivel_acesso'] != 'mestre') {
    header("Location: painel.php"); // Aluno que tentar entrar é expulso para o painel
    exit();
}

echo "<h1>Bem-vindo, Grande Mestre!</h1>";
echo "<p>Aqui você controla o destino dos clãs.</p>";
?>

<div style="border: 2px solid red; padding: 20px;">
    <h3>Painel de Controle</h3>
    <a href="postar_missao.php"><button>Postar Nova Missão/Aviso</button></a>
    <a href="gerenciar_alunos.php"><button>Dar Ouro/XP aos Alunos</button></a>
    <a href="loja_mestre.php"><button>Criar Itens na Loja</button></a>
</div>
<br>
<a href="painel.php">Ver meu perfil de jogador</a> | <a href="logout.php">Sair</a>