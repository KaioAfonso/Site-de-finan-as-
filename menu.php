<?php
session_start();
include 'conexao.php';

if (!isset($_SESSION['cd_usuario'])) {
    header("Location: login.php");
    exit;
}

$idConta = $_SESSION['cd_conta'] ?? 1;

$sqlSaldo = "SELECT qt_saldo FROM tb_contas WHERE cd_conta = ?";
$stmtSaldo = $conn->prepare($sqlSaldo);
$stmtSaldo->bind_param("i", $idConta);
$stmtSaldo->execute();
$conta = $stmtSaldo->get_result()->fetch_assoc();
$saldoAtual = number_format($conta['qt_saldo'], 2, ',', '.');

$sqlExtrato = "SELECT * FROM tb_transacoes WHERE id_conta = ? ORDER BY cd_transacao DESC LIMIT 3";
$stmtExtrato = $conn->prepare($sqlExtrato);
$stmtExtrato->bind_param("i", $idConta);
$stmtExtrato->execute();
$resExtrato = $stmtExtrato->get_result();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Save Coin - Menu Principal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=12">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">

        <div class="simulator-badge">
            <i class="fa-solid fa-circle-info"></i>
            <span>SIMULADOR DE CONTROLE FINANCEIRO • REGISTRO DE GASTOS E GANHOS</span>
        </div>

        <section class="row-cards">
            <a href="investimentos.php" class="card currency-card" style="text-decoration: none;">
                <p class="currency-label">
                    <strong>1 USD:</strong> R$ 5,75 <span style="color: #4caf50; font-weight: 700;">(+6%)</span>
                </p>
                <i class="fa-solid fa-arrow-trend-up icon-up"></i>
            </a>

            <a href="investimentos.php" class="card currency-card" style="text-decoration: none;">
                <p class="currency-label">
                    <strong>1 ETH:</strong> 2.234 USD <span style="color: #f44336; font-weight: 700;">(-12%)</span>
                </p>
                <i class="fa-solid fa-arrow-trend-down icon-down"></i>
            </a>
        </section>

        <section class="card balance-card">
            <span class="section-label">SALDO</span>
            <div class="balance-row">
                <p class="balance-value" id="valor-saldo">R$: ******</p>
                <button class="eye-btn" onclick="alternarSaldo()" title="Mostrar/Ocultar Saldo">
                    <i class="fa-regular fa-eye-slash" id="icone-olho"></i>
                </button>
            </div>
        </section>

        <section class="actions-grid">
            <a href="transacao.php?tipo=gasto" class="card action-btn">
                <i class="fa-solid fa-caret-down text-red"></i>
                <span>TRANSFERIR</span>
            </a>

            <a href="transacao.php?tipo=recebimento" class="card action-btn">
                <i class="fa-solid fa-caret-up text-green"></i>
                <span>RECEBER</span>
            </a>

            <a href="extrato.php" class="card action-btn">
                <i class="fa-solid fa-receipt text-yellow"></i>
                <span>EXTRATO</span>
            </a>

            <a href="investimentos.php" class="card action-btn">
                <i class="fa-solid fa-chart-simple text-cyan"></i>
                <span>INVESTIR</span>
            </a>
        </section>

        <section class="extract-section">
            <span class="section-label">RESUMO EXTRATO</span>

            <?php while($item = $resExtrato->fetch_assoc()): ?>
                <div class="card extract-item">
                    <?php if($item['ds_tipo'] == 'gasto' || $item['ds_tipo'] == 'investimento'): ?>
                        <i class="fa-solid fa-caret-down text-red extract-arrow"></i>
                    <?php else: ?>
                        <i class="fa-solid fa-caret-up text-green extract-arrow"></i>
                    <?php endif; ?>

                    <div class="extract-info">
                        <span class="extract-title"><?php echo strtoupper($item['nm_envolvido']); ?></span>
                        <span class="extract-amount">
                            <?php echo (($item['ds_tipo'] == 'gasto' || $item['ds_tipo'] == 'investimento') ? '-' : '+') . number_format($item['vl_transacao'], 2, ',', '.'); ?>
                        </span>
                    </div>
                    <span class="extract-date"><?php echo date('d/m/y', strtotime($item['dt_transacao'])); ?></span>
                </div>
            <?php endwhile; ?>
        </section>

    </main>

    <script>
        let visivel = false;
        function alternarSaldo() {
            const texto = document.getElementById('valor-saldo');
            const icone = document.getElementById('icone-olho');
            visivel = !visivel;

            if (visivel) {
                texto.innerText = 'R$: <?php echo $saldoAtual; ?>';
                texto.style.color = '#ffffff';
                icone.classList.replace('fa-eye-slash', 'fa-eye');
            } else {
                texto.innerText = 'R$: ******';
                texto.style.color = '#555863';
                icone.classList.replace('fa-eye', 'fa-eye-slash');
            }
        }
    </script>

</body>
</html>