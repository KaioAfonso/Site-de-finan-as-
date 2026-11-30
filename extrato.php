<?php
session_start();
include 'conexao.php';

if (!isset($_SESSION['cd_usuario'])) {
    header("Location: login.php");
    exit;
}

$idConta = $_SESSION['cd_conta'] ?? 1;

if (isset($_GET['excluir'])) {
    $idExcluir = intval($_GET['excluir']);
    $stmtDel = $conn->prepare("DELETE FROM tb_transacoes WHERE cd_transacao = ? AND id_conta = ?");
    $stmtDel->bind_param("ii", $idExcluir, $idConta);
    $stmtDel->execute();
    header("Location: extrato.php");
    exit;
}

$sql = "SELECT * FROM tb_transacoes WHERE id_conta = ? ORDER BY dt_transacao DESC, cd_transacao DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $idConta);
$stmt->execute();
$res = $stmt->get_result();

$mesesPt = [
    '01' => 'JANEIRO', '02' => 'FEVEREIRO', '03' => 'MARÇO',
    '04' => 'ABRIL',   '05' => 'MAIO',      '06' => 'JUNHO',
    '07' => 'JULHO',   '08' => 'AGOSTO',    '09' => 'SETEMBRO',
    '10' => 'OUTUBRO', '11' => 'NOVEMBRO',  '12' => 'DEZEMBRO'
];

$grupos = [];
while ($row = $res->fetch_assoc()) {
    $timestamp = strtotime($row['dt_transacao']);
    $mesNum = date('m', $timestamp);
    $ano = date('Y', $timestamp);
    $chave = $ano . '-' . $mesNum;

    if (!isset($grupos[$chave])) {
        $grupos[$chave] = [
            'titulo' => $mesesPt[$mesNum],
            'itens' => [],
            'saldo_mes' => 0
        ];
    }

    $grupos[$chave]['itens'][] = $row;

    if ($row['ds_tipo'] == 'recebimento') {
        $grupos[$chave]['saldo_mes'] += $row['vl_transacao'];
    } else {
        $grupos[$chave]['saldo_mes'] -= $row['vl_transacao'];
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Save Coin - Extrato Detalhado</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=6">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">

        <div class="extract-header-bar">
            <a href="menu.php" class="back-btn" title="Voltar para o Menu">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <h2 class="page-heading-inline">EXTRATO DETALHADO</h2>
            <div style="width: 24px;"></div>
        </div>

        <?php foreach ($grupos as $grupo): ?>
            <section class="month-card">
                
                <div class="month-card-header">
                    <?php echo $grupo['titulo']; ?>
                </div>

                <div class="month-card-body">
                    <?php foreach ($grupo['itens'] as $item): ?>
                        <div class="month-item">
                            <?php if ($item['ds_tipo'] == 'gasto' || $item['ds_tipo'] == 'investimento'): ?>
                                <i class="fa-solid fa-caret-down text-red extract-arrow"></i>
                            <?php else: ?>
                                <i class="fa-solid fa-caret-up text-green extract-arrow"></i>
                            <?php endif; ?>

                            <div class="extract-info">
                                <span class="extract-title"><?php echo strtoupper($item['nm_envolvido']); ?></span>
                                <span class="extract-amount">
                                    <?php 
                                        $sinal = ($item['ds_tipo'] == 'gasto' || $item['ds_tipo'] == 'investimento') ? '-' : '';
                                        echo $sinal . number_format($item['vl_transacao'], 2, ',', '.'); 
                                    ?>
                                </span>
                            </div>

                            <span class="extract-date">
                                <?php echo date('d/m/y', strtotime($item['dt_transacao'])); ?>
                            </span>

                            <a href="extrato.php?excluir=<?php echo $item['cd_transacao']; ?>" 
                               class="delete-item-btn" 
                               title="Excluir lançamento"
                               onclick="return confirm('Deseja excluir esta movimentação? O saldo será estornado.');">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="month-card-footer">
                    SALDO: <?php echo number_format($grupo['saldo_mes'], 2, ',', '.'); ?>
                </div>

            </section>
        <?php endforeach; ?>

    </main>

</body>
</html>