<?php
/**
 * usar_item.php — Alquimia do Inventário (VERSÃO ATUALIZADA)
 * Aplica efeitos reais de acordo com tipo_efeito do item no banco.
 * Coloque na RAIZ do projeto.
 */
require_once("auth.php");
require_once("conexao.php");
exigir_login();

$usuario_id = $_SESSION['id'];
$cla_id     = $_SESSION['cla_id'];
$item_id    = (int) ($_POST['item_id'] ?? 0);

if (!$item_id) {
    header("Location: inventario.php");
    exit();
}

// Verifica se o usuário tem o item
$stmt = $pdo->prepare("
    SELECT inv.*, i.nome, i.tipo_efeito, i.valor_efeito, i.descricao
    FROM inventario inv
    JOIN itens i ON inv.item_id = i.id
    WHERE inv.usuario_id = ? AND inv.item_id = ?
");
$stmt->execute([$usuario_id, $item_id]);
$inv = $stmt->fetch();

if (!$inv || $inv['quantidade'] < 1) {
    echo "<script>alert('Você não possui este item!'); window.location.href='inventario.php';</script>";
    exit();
}

$tipo_efeito  = $inv['tipo_efeito']  ?? 'cosmetico';
$valor_efeito = $inv['valor_efeito'] ?? 0;
$nome_item    = $inv['nome'];
$mensagem_resultado = '';
$titulo_notif = '';
$icone_notif  = '⚡';
$cor_notif    = '#C89B3C';

// ─── APLICA O EFEITO CORRETO ──────────────────────────────────────────
switch ($tipo_efeito) {

    case 'xp_bonus':
        // Dá XP direto para o aluno
        $pdo->prepare("UPDATE usuarios SET xp = xp + ? WHERE id = ?")
            ->execute([$valor_efeito, $usuario_id]);
        $mensagem_resultado = "✅ Você ganhou +{$valor_efeito} XP!";
        $titulo_notif = "⚡ Item Usado!";
        $icone_notif  = '✨';
        $cor_notif    = '#55aaff';
        break;

    case 'ouro_bonus':
        // Dá ouro para o clã inteiro
        $pdo->prepare("UPDATE clas SET ouro_total = ouro_total + ? WHERE id = ?")
            ->execute([$valor_efeito, $cla_id]);
        $mensagem_resultado = "✅ Seu clã ganhou +{$valor_efeito} de ouro!";
        $titulo_notif = "💰 Tesouro Encontrado!";
        $icone_notif  = '💰';
        $cor_notif    = '#C89B3C';
        break;

    case 'dica_batalha':
        // Libera a dica da batalha ativa para este aluno
        $batalha = $pdo->query("SELECT * FROM batalhas WHERE status = 'ativa' LIMIT 1")->fetch();
        if (!$batalha) {
            echo "<script>alert('Não há batalha ativa para usar este item!'); window.location.href='inventario.php';</script>";
            exit();
        }
        if (!$batalha['dica']) {
            echo "<script>alert('O Mestre não cadastrou uma dica para esta batalha.'); window.location.href='inventario.php';</script>";
            exit();
        }
        // Cria notificação PESSOAL com a dica
        $pdo->prepare("
            INSERT INTO notificacoes (tipo, titulo, mensagem, icone, cor, usuario_id)
            VALUES ('sistema', '📜 Dica da Batalha!', ?, '📜', '#9b59b6', ?)
        ")->execute([$batalha['dica'], $usuario_id]);

        $mensagem_resultado = "✅ Dica enviada! Fique atento às notificações.";
        $titulo_notif = "📜 Pergaminho Usado!";
        $icone_notif  = '📜';
        $cor_notif    = '#9b59b6';
        break;

    case 'escudo_cla':
        // Protege o clã de perder ouro (salva um flag na sessão por enquanto)
        $_SESSION['escudo_ativo'] = true;
        $mensagem_resultado = "✅ Escudo do Clã ativado! Seu clã está protegido.";
        $titulo_notif = "🛡️ Escudo Ativado!";
        $icone_notif  = '🛡️';
        $cor_notif    = '#00aaff';
        break;

    default:
        // Item cosmético / sem efeito mecânico
        $mensagem_resultado = "✅ {$nome_item} usado com estilo!";
        $titulo_notif = "⚡ Item Usado!";
        break;
}

// ─── DIMINUI A QUANTIDADE NO INVENTÁRIO ──────────────────────────────
if ($inv['quantidade'] > 1) {
    $pdo->prepare("UPDATE inventario SET quantidade = quantidade - 1 WHERE usuario_id = ? AND item_id = ?")
        ->execute([$usuario_id, $item_id]);
} else {
    $pdo->prepare("DELETE FROM inventario WHERE usuario_id = ? AND item_id = ?")
        ->execute([$usuario_id, $item_id]);
}

// ─── LOG + NOTIFICAÇÃO GLOBAL ─────────────────────────────────────────
$nome_usuario = $_SESSION['nome'];

// Log para o mestre
$pdo->prepare("INSERT INTO logs (mensagem) VALUES (?)")
    ->execute(["$nome_usuario usou o item: $nome_item"]);

// Registra uso
$pdo->prepare("INSERT INTO uso_itens (usuario_id, item_id) VALUES (?, ?)")
    ->execute([$usuario_id, $item_id]);

// Notificação pessoal de confirmação
$pdo->prepare("
    INSERT INTO notificacoes (tipo, titulo, mensagem, icone, cor, usuario_id)
    VALUES ('item', ?, ?, ?, ?, ?)
")->execute([$titulo_notif, "$nome_item: $mensagem_resultado", $icone_notif, $cor_notif, $usuario_id]);

echo "<script>alert('" . addslashes($mensagem_resultado) . "'); window.location.href='inventario.php';</script>";
?>