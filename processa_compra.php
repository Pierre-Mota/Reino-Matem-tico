<?php
session_start();
include("conexao.php");

// Só alunos logados podem comprar
if (!isset($_SESSION['id'])) {
    header("Location: index.php");
    exit();
}

$usuario_id = $_SESSION['id'];
$cla_id     = $_SESSION['cla_id'];
$item_id    = intval($_POST['item_id']);

// Busca o preço do item
$res_item = mysqli_query($conn, "SELECT * FROM itens WHERE id = '$item_id'");
$item = mysqli_fetch_assoc($res_item);

if (!$item) {
    echo "<script>alert('Item não encontrado!'); window.location.href='loja.php';</script>";
    exit();
}

// Verifica ouro do clã
$res_cla = mysqli_query($conn, "SELECT ouro_total FROM clas WHERE id = '$cla_id'");
$cla = mysqli_fetch_assoc($res_cla);

if ($cla['ouro_total'] < $item['preco']) {
    echo "<script>alert('Ouro insuficiente! Seu clã precisa de mais 💰.'); window.location.href='loja.php';</script>";
    exit();
}

// Desconta o ouro do clã
mysqli_query($conn, "UPDATE clas SET ouro_total = ouro_total - {$item['preco']} WHERE id = '$cla_id'");

// Verifica se já tem o item no inventário
$res_inv = mysqli_query($conn, "SELECT * FROM inventario WHERE usuario_id='$usuario_id' AND item_id='$item_id'");

if (mysqli_num_rows($res_inv) > 0) {
    // Já tem — só aumenta a quantidade
    mysqli_query($conn, "UPDATE inventario SET quantidade = quantidade + 1 WHERE usuario_id='$usuario_id' AND item_id='$item_id'");
} else {
    // Não tem — insere novo
    mysqli_query($conn, "INSERT INTO inventario (usuario_id, item_id, quantidade) VALUES ('$usuario_id', '$item_id', 1)");
}

// Registra no log
$nome_item = mysqli_real_escape_string($conn, $item['nome']);
// Busca o nome do comprador
$res_nome = mysqli_query($conn, "SELECT nome_completo FROM usuarios WHERE id = '$usuario_id'");
$dados_nome = mysqli_fetch_assoc($res_nome);
$nome_comprador = mysqli_real_escape_string($conn, $dados_nome['nome_completo']);

// Log com nome real
mysqli_query($conn, "INSERT INTO logs (mensagem) VALUES ('$nome_comprador comprou: $nome_item')");

echo "<script>alert('✅ {$item['nome']} adquirido com sucesso!'); window.location.href='loja.php';</script>";
?>