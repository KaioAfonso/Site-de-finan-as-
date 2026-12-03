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
$saldoAtual = floatval($conta['qt_saldo']);

$rendimentos = [
    'USD'  =>  0.06,
    'EUR'  =>  0.08,
    'GBP'  =>  0.10,
    'JPY'  => -0.05,
    'ARS'  => -0.20,
    'BTC'  =>  0.25,
    'ETH'  => -0.12,
    'SOL'  =>  0.18,
    'DOGE' => -0.15,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ativo = $_POST['nm_ativo'];

    $entrada = trim($_POST['vl_investido']);
    if (strpos($entrada, ',') !== false) {
        $entrada = str_replace('.', '', $entrada);
        $entrada = str_replace(',', '.', $entrada);
    }
    $valorBRL = floatval($entrada);

    if ($valorBRL > 0 && $valorBRL <= $saldoAtual && isset($rendimentos[$ativo])) {
        $taxa = $rendimentos[$ativo];
        $variacao = round(abs($valorBRL * $taxa), 2);
        $percentualTexto = ($taxa >= 0 ? "+" : "") . ($taxa * 100) . "%";

        $stmtInv = $conn->prepare("INSERT INTO tb_investimentos (id_conta, nm_ativo, vl_investido) VALUES (?, ?, ?)");
        $stmtInv->bind_param("isd", $idConta, $ativo, $valorBRL);
        $stmtInv->execute();

        if ($taxa >= 0) {
            $tipoTransacao = 'recebimento';
            $nomeExtrato = "LUCRO " . $ativo . " (" . $percentualTexto . ")";
            $desc = "Rendimento positivo sobre aporte de R$ " . number_format($valorBRL, 2, ',', '.');
        } else {
            $tipoTransacao = 'gasto';
            $nomeExtrato = "QUEDA " . $ativo . " (" . $percentualTexto . ")";
            $desc = "Variação negativa sobre aporte de R$ " . number_format($valorBRL, 2, ',', '.');
        }

        $stmtTr = $conn->prepare("INSERT INTO tb_transacoes (id_conta, ds_tipo, nm_envolvido, ds_descricao, vl_transacao) VALUES (?, ?, ?, ?, ?)");
        $stmtTr->bind_param("isssd", $idConta, $tipoTransacao, $nomeExtrato, $desc, $variacao);
        $stmtTr->execute();

        header("Location: menu.php");
        exit;
    } else {
        $erro = "Valor inválido ou saldo insuficiente para simular este investimento.";
    }
}

$ativos = [
    'MOEDAS' => [
        ['sigla' => 'USD', 'nome' => 'Dólar Americano', 'cotacao' => 'R$ 5,75', 'rendimento' => '+6%',  'tendencia' => 'up'],
        ['sigla' => 'EUR', 'nome' => 'Euro',            'cotacao' => '1.12 USD', 'rendimento' => '+8%',  'tendencia' => 'up'],
        ['sigla' => 'GBP', 'nome' => 'Libra Esterlina', 'cotacao' => '1.34 USD', 'rendimento' => '+10%', 'tendencia' => 'up'],
        ['sigla' => 'JPY', 'nome' => 'Iene Japonês',    'cotacao' => '0.0065 USD', 'rendimento' => '-5%', 'tendencia' => 'down'],
        ['sigla' => 'ARS', 'nome' => 'Peso Argentino',  'cotacao' => '0.0009 USD', 'rendimento' => '-20%', 'tendencia' => 'down'],
    ],
    'CRIPTOMOEDAS' => [
        ['sigla' => 'BTC',  'nome' => 'Bitcoin',  'cotacao' => '75.809 USD', 'rendimento' => '+25%', 'tendencia' => 'up'],
        ['sigla' => 'SOL',  'nome' => 'Solana',   'cotacao' => '185 USD',    'rendimento' => '+18%', 'tendencia' => 'up'],
        ['sigla' => 'ETH',  'nome' => 'Ethereum', 'cotacao' => '2.234 USD',  'rendimento' => '-12%', 'tendencia' => 'down'],
        ['sigla' => 'DOGE', 'nome' => 'Dogecoin', 'cotacao' => '0.072 USD',  'rendimento' => '-15%', 'tendencia' => 'down'],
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
    <link rel="stylesheet" href="style.css?v=12">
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
            <span class="section-label">SIMULADOR DE RENDIMENTO (SALDO ATUAL: R$ <?php echo number_format($saldoAtual, 2, ',', '.'); ?>)</span>
            <form method="POST" action="">
                <div class="sim-controls">
                    <select name="nm_ativo" id="select-ativo" onchange="calcularRendimento()">
                        <optgroup label="Moedas">
                            <option value="USD" data-rendimento="0.06">USD - Dólar (+6%)</option>
                            <option value="EUR" data-rendimento="0.08">EUR - Euro (+8%)</option>
                            <option value="GBP" data-rendimento="0.10">GBP - Libra (+10%)</option>
                            <option value="JPY" data-rendimento="-0.05">JPY - Iene (-5%)</option>
                            <option value="ARS" data-rendimento="-0.20">ARS - Peso Arg. (-20%)</option>
                        </optgroup>
                        <optgroup label="Criptomoedas">
                            <option value="BTC" data-rendimento="0.25">BTC - Bitcoin (+25%)</option>
                            <option value="SOL" data-rendimento="0.18">SOL - Solana (+18%)</option>
                            <option value="ETH" data-rendimento="-0.12">ETH - Ethereum (-12%)</option>
                            <option value="DOGE" data-rendimento="-0.15">DOGE - Dogecoin (-15%)</option>
                        </optgroup>
                    </select>

                    <input type="text" name="vl_investido" id="input-valor-brl" placeholder="Valor a simular (Ex: 100,00)" oninput="calcularRendimento()" required>
                </div>

                <div class="sim-summary-box" id="resultado-simulacao">
                    <p class="sim-result">Escolha um ativo e digite um valor para simular o ganho ou perda no saldo</p>
                </div>

                <button type="submit" class="sim-submit-btn">APLICAR RESULTADO NO SALDO</button>
            </form>
        </section>

        <?php foreach ($ativos as $categoria => $lista): ?>
            <section class="invest-group">
                <span class="section-label"><?php echo $categoria; ?></span>

                <?php foreach ($lista as $item): ?>
                    <div class="card invest-item" onclick="selecionarAtivo('<?php echo $item['sigla']; ?>')">
                        <p class="invest-text">
                            <strong>1 <?php echo $item['sigla']; ?> (<?php echo $item['nome']; ?>):</strong> <?php echo $item['cotacao']; ?>
                            <span style="color: <?php echo $item['tendencia'] === 'up' ? '#4caf50' : '#f44336'; ?>; font-weight: 700; margin-left: 8px;">
                                (<?php echo $item['rendimento']; ?>)
                            </span>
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
        const saldoAtual = <?php echo json_encode($saldoAtual); ?>;

        function formatarBRL(valor) {
            return valor.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function calcularRendimento() {
            const select = document.getElementById('select-ativo');
            const taxa = parseFloat(select.options[select.selectedIndex].getAttribute('data-rendimento'));
            const sigla = select.value;
            let raw = document.getElementById('input-valor-brl').value.trim();

            if (raw.includes(',')) {
                raw = raw.replace(/\./g, '').replace(',', '.');
            }
            const valorInvestido = parseFloat(raw);
            const boxResultado = document.getElementById('resultado-simulacao');

            if (!valorInvestido || valorInvestido <= 0) {
                boxResultado.innerHTML = '<p class="sim-result">Escolha um ativo e digite um valor para simular o ganho ou perda no saldo</p>';
                return;
            }

            if (valorInvestido > saldoAtual) {
                boxResultado.innerHTML = `<p class="sim-result" style="color: #f44336;">Saldo insuficiente! Seu máximo disponível é R$ ${formatarBRL(saldoAtual)}</p>`;
                return;
            }

            const resultado = valorInvestido * taxa;
            const novoSaldo = saldoAtual + resultado;
            const positivo = taxa >= 0;
            const cor = positivo ? '#4caf50' : '#f44336';
            const sinal = positivo ? '+' : '-';
            const rotulo = positivo ? 'Lucro simulado' : 'Prejuízo simulado';
            const percentual = (positivo ? '+' : '') + (taxa * 100).toFixed(0) + '%';

            boxResultado.innerHTML = `
                <p class="sim-result" style="margin-bottom: 6px;">
                    Simulando <strong>R$ ${formatarBRL(valorInvestido)}</strong> em <strong>${sigla}</strong> (${percentual}):
                </p>
                <p class="sim-result" style="margin-bottom: 6px;">
                    ${rotulo}: <strong style="color: ${cor};">${sinal} R$ ${formatarBRL(Math.abs(resultado))}</strong>
                </p>
                <p class="sim-result" style="margin-bottom: 0; font-size: 13px;">
                    Seu saldo irá de R$ ${formatarBRL(saldoAtual)} para <strong style="color: #ffffff;">R$ ${formatarBRL(novoSaldo)}</strong>
                </p>
            `;
        }

        function selecionarAtivo(sigla) {
            const select = document.getElementById('select-ativo');
            select.value = sigla;
            calcularRendimento();
            document.getElementById('input-valor-brl').focus();
        }
    </script>

</body>
</html>