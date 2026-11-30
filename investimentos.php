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
$saldoAtual = $conta['qt_saldo'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ativo = $_POST['nm_ativo'];
    
    $entrada = trim($_POST['vl_investido']);
    if (strpos($entrada, ',') !== false) {
        $entrada = str_replace('.', '', $entrada);
        $entrada = str_replace(',', '.', $entrada);
    }
    $valorBRL = floatval($entrada);

    if ($valorBRL > 0 && $valorBRL <= $saldoAtual) {
        $stmtInv = $conn->prepare("INSERT INTO tb_investimentos (id_conta, nm_ativo, vl_investido) VALUES (?, ?, ?)");
        $stmtInv->bind_param("isd", $idConta, $ativo, $valorBRL);
        $stmtInv->execute();

        $nomeExtrato = "INVESTIMENTO " . $ativo;
        $desc = "Simulação de compra de ativo";
        $stmtTr = $conn->prepare("INSERT INTO tb_transacoes (id_conta, ds_tipo, nm_envolvido, ds_descricao, vl_transacao) VALUES (?, 'investimento', ?, ?, ?)");
        $stmtTr->bind_param("issd", $idConta, $nomeExtrato, $desc, $valorBRL);
        $stmtTr->execute();

        header("Location: menu.php");
        exit;
    } else {
        $erro = "Valor inválido ou saldo insuficiente para simular este aporte.";
    }
}

$ativos = [
    'MOEDAS' => [
        ['sigla' => 'BRL', 'cotacao' => '0.20 USD', 'taxa_brl' => 1.00,      'tendencia' => 'down'],
        ['sigla' => 'EUR', 'cotacao' => '1.12 USD', 'taxa_brl' => 6.15,      'tendencia' => 'up'],
        ['sigla' => 'GBP', 'cotacao' => '1,34 USD', 'taxa_brl' => 7.35,      'tendencia' => 'up'],
    ],
    'CRIPTOMOEDAS' => [
        ['sigla' => 'BTC', 'cotacao' => '75.809 USD', 'taxa_brl' => 415000.00, 'tendencia' => 'up'],
        ['sigla' => 'ETH', 'cotacao' => '2.234 USD',  'taxa_brl' => 12200.00,  'tendencia' => 'down'],
        ['sigla' => 'DOGE', 'cotacao' => '0,072 USD', 'taxa_brl' => 0.40,      'tendencia' => 'up'],
    ]
];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Save Coin - Investimentos</title>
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
            <h2 class="page-heading-inline">INVESTIMENTOS</h2>
            <div style="width: 24px;"></div>
        </div>

        <?php if (isset($erro)): ?>
            <p style="color: #f44336; text-align: center; margin-bottom: 15px; font-size: 12px;"><?php echo $erro; ?></p>
        <?php endif; ?>

        <section class="card sim-box">
            <span class="section-label">SIMULADOR DE CONVERSÃO (SALDO: R$ <?php echo number_format($saldoAtual, 2, ',', '.'); ?>)</span>
            <form method="POST" action="">
                <div class="sim-controls">
                    <select name="nm_ativo" id="select-ativo" onchange="calcularConversao()">
                        <option value="EUR" data-taxa="6.15">EUR (Euro)</option>
                        <option value="GBP" data-taxa="7.35">GBP (Libra)</option>
                        <option value="BTC" data-taxa="415000">BTC (Bitcoin)</option>
                        <option value="ETH" data-taxa="12200">ETH (Ethereum)</option>
                        <option value="DOGE" data-taxa="0.40">DOGE (Dogecoin)</option>
                    </select>

                    <input type="text" name="vl_investido" id="input-valor-brl" placeholder="Ex: 150,50" oninput="calcularConversao()" required>
                </div>

                <p class="sim-result" id="resultado-conversao">Digite um valor em R$ para simular a compra</p>

                <button type="submit" class="sim-submit-btn">SIMULAR INVESTIMENTO</button>
            </form>
        </section>

        <?php foreach ($ativos as $categoria => $lista): ?>
            <section class="invest-group">
                <span class="section-label"><?php echo $categoria; ?></span>

                <?php foreach ($lista as $item): ?>
                    <div class="card invest-item" onclick="selecionarAtivo('<?php echo $item['sigla']; ?>')">
                        <p class="invest-text">
                            <strong>1 <?php echo $item['sigla']; ?>:</strong> <?php echo $item['cotacao']; ?>
                        </p>
                        <?php if ($item['tendencia'] === 'up'): ?>
                            <i class="fa-solid fa-arrow-trend-up icon-up-sm"></i>
                        <?php else: ?>
                            <i class="fa-solid fa-arrow-trend-down icon-down-sm"></i>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>

    </main>

    <script>
        function calcularConversao() {
            const select = document.getElementById('select-ativo');
            const taxa = parseFloat(select.options[select.selectedIndex].getAttribute('data-taxa'));
            const sigla = select.value;
            let raw = document.getElementById('input-valor-brl').value.trim();
            if (raw.includes(',')) {
                raw = raw.replace(/\./g, '').replace(',', '.');
            }
            const valorBRL = parseFloat(raw);
            const textoResultado = document.getElementById('resultado-conversao');

            if (!valorBRL || valorBRL <= 0) {
                textoResultado.innerText = 'Digite um valor em R$ para simular a compra';
                return;
            }

            const convertido = valorBRL / taxa;
            const casas = (sigla === 'BTC' || sigla === 'ETH') ? 6 : 2;
            textoResultado.innerHTML = `R$ ${valorBRL.toFixed(2).replace('.', ',')} equivale a <strong>${convertido.toFixed(casas)} ${sigla}</strong>`;
        }

        function selecionarAtivo(sigla) {
            if (sigla === 'BRL') return;
            const select = document.getElementById('select-ativo');
            select.value = sigla;
            calcularConversao();
            document.getElementById('input-valor-brl').focus();
        }
    </script>

</body>
</html>