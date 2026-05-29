<?php
/**
 * conexao.php — Portal para o Banco de Dados
 * Versão com mysqli (compatibilidade) + PDO (segurança)
 * Coloque na RAIZ do projeto
 */

$host    = "localhost";
$usuario = "root";
$senha   = "";
$banco   = "gamificacao_math";

// ─── CONEXÃO ANTIGA (mysqli) — mantida para páginas que ainda usam $conn ──
$conn = mysqli_connect($host, $usuario, $senha, $banco);

if (!$conn) {
    error_log("Erro mysqli: " . mysqli_connect_error());
    die("Serviço temporariamente indisponível. Tente novamente.");
}
mysqli_set_charset($conn, "utf8mb4");

// ─── CONEXÃO NOVA (PDO) — usada nas páginas da Fase 2 em diante ───────────
try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$banco;charset=utf8mb4",
        $usuario,
        $senha,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log("Erro PDO: " . $e->getMessage());
    die("Serviço temporariamente indisponível. Tente novamente.");
}
?>