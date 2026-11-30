<?php
session_start();
include 'conexao.php';

if (!isset($_SESSION['cd_usuario'])) {
    header("Location: login.php");
    exit;
}

$idConta = $_SESSION['cd_conta'] ?? 1;
$tipo = isset($_GET['tipo']) && $_GET['tipo'] === 'recebimento' ? 'recebimento' : 'gasto';

$sqlSaldo = "SELECT qt_saldo FROM tb_contas WHERE cd_conta = ?";
$stmtSaldo = $conn->prepare($sqlSaldo);
$stmtSaldo->bind_param("i", $idConta);
$stmtSaldo->execute();
$conta = $stmtSaldo->get_result()->fetch_assoc();
$saldoAtual = number_format($conta['qt_saldo'], 2, ',', '.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipoPost = $_POST['ds_tipo'];
    
    $entrada = trim($_POST['vl_transacao']);
    if (strpos($entrada, ',') !== false) {
        $entrada = str_replace('.', '', $entrada);
        $entrada = str_replace(',', '.', $entrada);
    }
    $valor = floatval($entrada);

    $envolvido = $_POST['nm_envolvido'];
    $data = !empty($_POST['dt_transacao']) ? $_POST['dt_transacao'] . ' ' . date('H:i:s') : date('Y-m-d H:i:s');
    $descricao = $_POST['ds_descricao'];

    if ($valor > 0) {
        $stmt = $conn->prepare("INSERT INTO tb_transacoes (id_conta, ds_tipo, nm_envolvido, ds_descricao, vl_transacao, dt_transacao) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssds", $idConta, $tipoPost, $envolvido, $descricao, $valor, $data);

        if ($stmt->execute()) {
            header("Location: menu.php");
            exit;
        } else {
            $erro = "Erro ao registrar transação: " . $conn->error;
        }
    } else {
        $erro = "Informe um valor maior que zero.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Save Coin - <?php echo $tipo === 'gasto' ? 'Transferir' : 'Receber'; ?></title>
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
            <h2 class="page-heading-inline">
                <?php echo $tipo === 'gasto' ? 'INFORME SEUS GASTOS' : 'INFORME SEUS GANHOS'; ?>
            </h2>
            <div style="width: 24px;"></div>
        </div>

        <?php if (isset($erro)): ?>
            <p style="color: #f44336; text-align: center; margin-bottom: 15px; font-size: 13px;"><?php echo $erro; ?></p>
        <?php endif; ?>

        <section class="card balance-card">
            <span class="section-label">SALDO RESTANTE</span>
            <div class="balance-row">
                <p class="balance-value" id="valor-saldo">R$: ******</p>
                <button type="button" class="eye-btn" onclick="alternarSaldo()" title="Mostrar/Ocultar Saldo">
                    <i class="fa-regular fa-eye-slash" id="icone-olho"></i>
                </button>
            </div>
        </section>

        <form method="POST" action="" class="transaction-form">
            <input type="hidden" name="ds_tipo" value="<?php echo $tipo; ?>">

            <div class="form-group">
                <label class="field-label">DADOS DA TRANSACAO</label>
                <div class="card input-box">
                    <i class="fa-solid fa-dollar-sign input-icon"></i>
                    <input type="text" name="vl_transacao" placeholder="EX: 150,50" required>
                </div>
            </div>

            <div class="form-group">
                <label class="field-label">REMETENTE*</label>
                <div class="card input-box">
                    <i class="fa-solid fa-user input-icon"></i>
                    <input type="text" name="nm_envolvido" placeholder="<?php echo $tipo === 'gasto' ? 'NOME DO DESTINATARIO / LOCAL' : 'NOME DE QUEM TRANSFERIU'; ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label class="field-label">DATA</label>
                <div class="card input-box">
                    <input type="date" name="dt_transacao" class="date-input">
                </div>
            </div>

            <div class="form-group">
                <label class="field-label">DESCRICAO DA TRANSFERENCIA <span class="optional-tag">( OPCIONAL )</span></label>
                <div class="card input-box textarea-box">
                    <textarea name="ds_descricao" rows="3" placeholder="DETALHES DA TRANSFERENCIA"></textarea>
                </div>
            </div>

            <div class="submit-wrapper">
                <button type="submit" class="card submit-btn">
                    <?php if ($tipo === 'gasto'): ?>
                        <i class="fa-solid fa-caret-down text-red"></i>
                        <span>TRANSFERIR</span>
                    <?php else: ?>
                        <i class="fa-solid fa-caret-up text-green"></i>
                        <span>REGISTRAR RECEBIMENTO</span>
                    <?php endif; ?>
                </button>
            </div>
        </form>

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