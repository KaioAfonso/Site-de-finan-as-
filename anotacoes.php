<?php
session_start();
include 'conexao.php';

if (!isset($_SESSION['cd_usuario'])) {
    header("Location: login.php");
    exit;
}

$idUsuario = $_SESSION['cd_usuario'];
$idConta = $_SESSION['cd_conta'] ?? 1;

function limparValor($valorStr) {
    $limpo = str_replace(['R$', ' ', '.'], '', $valorStr);
    $limpo = str_replace(',', '.', $limpo);
    return floatval($limpo);
}

// Busca o saldo atual da conta do usuário
$stmtSaldo = $conn->prepare("SELECT qt_saldo FROM tb_contas WHERE cd_conta = ?");
$stmtSaldo->bind_param("i", $idConta);
$stmtSaldo->execute();
$conta = $stmtSaldo->get_result()->fetch_assoc();
$saldoAtual = $conta ? floatval($conta['qt_saldo']) : 0.00;

// 1. Cadastrar nova meta / anotação
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'criar') {
    $nome = trim($_POST['nm_meta']);
    $anotacao = trim($_POST['ds_anotacao']);
    $objetivo = !empty($_POST['vl_objetivo']) ? limparValor($_POST['vl_objetivo']) : 0.00;
    $atual = !empty($_POST['vl_atual']) ? limparValor($_POST['vl_atual']) : 0.00;

    if (empty($nome)) {
        $erro = "Informe o título da meta ou anotação.";
    } elseif ($atual > 0 && $atual > $saldoAtual) {
        $erro = "Saldo insuficiente! Você possui R$ " . number_format($saldoAtual, 2, ',', '.') . " disponível.";
    } else {
        $stmt = $conn->prepare("INSERT INTO tb_metas (id_usuario, nm_meta, ds_anotacao, vl_objetivo, vl_atual) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issdd", $idUsuario, $nome, $anotacao, $objetivo, $atual);
        $stmt->execute();

        // Se já guardou um valor inicial, desconta do saldo via tb_transacoes
        if ($atual > 0) {
            $descTr = "Reserva inicial para meta: " . $nome;
            $nomeTr = "META: " . strtoupper($nome);
            $stmtTr = $conn->prepare("INSERT INTO tb_transacoes (id_conta, ds_tipo, nm_envolvido, ds_descricao, vl_transacao) VALUES (?, 'gasto', ?, ?, ?)");
            $stmtTr->bind_param("issd", $idConta, $nomeTr, $descTr, $atual);
            $stmtTr->execute();
        }

        header("Location: anotacoes.php");
        exit;
    }
}

// 2. Adicionar valor guardado em uma meta existente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'somar') {
    $cdMeta = intval($_POST['cd_meta']);
    $valorExtra = !empty($_POST['vl_extra']) ? limparValor($_POST['vl_extra']) : 0.00;

    if ($valorExtra <= 0) {
        $erro = "Informe um valor maior que zero.";
    } elseif ($valorExtra > $saldoAtual) {
        $erro = "Saldo insuficiente! Você possui R$ " . number_format($saldoAtual, 2, ',', '.') . " disponível.";
    } else {
        // Busca o nome da meta para registrar no extrato
        $stmtNome = $conn->prepare("SELECT nm_meta FROM tb_metas WHERE cd_meta = ? AND id_usuario = ?");
        $stmtNome->bind_param("ii", $cdMeta, $idUsuario);
        $stmtNome->execute();
        $resNome = $stmtNome->get_result()->fetch_assoc();

        if ($resNome) {
            $stmt = $conn->prepare("UPDATE tb_metas SET vl_atual = vl_atual + ? WHERE cd_meta = ? AND id_usuario = ?");
            $stmt->bind_param("dii", $valorExtra, $cdMeta, $idUsuario);
            $stmt->execute();

            // Desconta do saldo da conta lançando na tb_transacoes
            $nomeTr = "META: " . strtoupper($resNome['nm_meta']);
            $descTr = "Valor guardado na meta de economia";
            $stmtTr = $conn->prepare("INSERT INTO tb_transacoes (id_conta, ds_tipo, nm_envolvido, ds_descricao, vl_transacao) VALUES (?, 'gasto', ?, ?, ?)");
            $stmtTr->bind_param("issd", $idConta, $nomeTr, $descTr, $valorExtra);
            $stmtTr->execute();
        }

        header("Location: anotacoes.php");
        exit;
    }
}

// 3. Excluir meta
if (isset($_GET['excluir'])) {
    $cdMeta = intval($_GET['excluir']);
    $stmt = $conn->prepare("DELETE FROM tb_metas WHERE cd_meta = ? AND id_usuario = ?");
    $stmt->bind_param("ii", $cdMeta, $idUsuario);
    $stmt->execute();
    header("Location: anotacoes.php");
    exit;
}

// 4. Buscar metas do usuário
$stmtLista = $conn->prepare("SELECT * FROM tb_metas WHERE id_usuario = ? ORDER BY cd_meta DESC");
$stmtLista->bind_param("i", $idUsuario);
$stmtLista->execute();
$resMetas = $stmtLista->get_result();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Save Coin - Metas de Economia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=11">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">

        <div class="extract-header-bar">
            <a href="perfil.php" class="back-btn" title="Voltar para o Perfil">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div class="auth-title-group">
                <h2 class="auth-heading">METAS DE ECONOMIA</h2>
                <p class="auth-subtitle">SALDO DISPONÍVEL: R$ <?php echo number_format($saldoAtual, 2, ',', '.'); ?></p>
            </div>
            <div style="width: 24px;"></div>
        </div>

        <?php if (isset($erro)): ?>
            <p class="error-msg"><?php echo $erro; ?></p>
        <?php endif; ?>

        <!-- FORMULÁRIO DE NOVA META / ANOTAÇÃO -->
        <section class="card goal-form-card">
            <span class="section-label">NOVO OBJETIVO OU ANOTAÇÃO</span>

            <form method="POST" action="">
                <input type="hidden" name="acao" value="criar">

                <div class="form-group">
                    <label class="field-label">TÍTULO DA META*</label>
                    <div class="card input-box goal-input">
                        <i class="fa-solid fa-bullseye input-icon"></i>
                        <input type="text" name="nm_meta" placeholder="EX: RESERVA DE EMERGÊNCIA, VIAGEM..." required>
                    </div>
                </div>

                <div class="goal-values-row">
                    <div class="form-group">
                        <label class="field-label">VALOR OBJETIVO <span class="optional-tag">(OPCIONAL)</span></label>
                        <div class="card input-box goal-input">
                            <i class="fa-solid fa-dollar-sign input-icon"></i>
                            <input type="text" name="vl_objetivo" placeholder="EX: 2000,00">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="field-label">JÁ GUARDADO <span class="optional-tag">(OPCIONAL)</span></label>
                        <div class="card input-box goal-input">
                            <i class="fa-solid fa-piggy-bank input-icon"></i>
                            <input type="text" name="vl_atual" placeholder="EX: 350,00">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="field-label">ANOTAÇÕES / ESTRATÉGIA <span class="optional-tag">(OPCIONAL)</span></label>
                    <div class="card input-box textarea-box goal-input">
                        <textarea name="ds_anotacao" rows="3" placeholder="ESCREVA SEU PLANO PARA ALCANÇAR ESSA META..."></textarea>
                    </div>
                </div>

                <button type="submit" class="btn-green-solid goal-save-btn">
                    <i class="fa-solid fa-plus"></i> SALVAR META
                </button>
            </form>
        </section>

        <section class="goals-list-section">
            <span class="section-label">MEUS OBJETIVOS E ANOTAÇÕES</span>

            <?php if ($resMetas->num_rows === 0): ?>
                <div class="card empty-goals-card">
                    <i class="fa-solid fa-bullseye"></i>
                    <p>VOCÊ AINDA NÃO CRIOU NENHUMA META. USE O FORMULÁRIO ACIMA PARA COMEÇAR.</p>
                </div>
            <?php else: ?>
                <?php while ($meta = $resMetas->fetch_assoc()): ?>
                    <?php
                        $temValor = $meta['vl_objetivo'] > 0;
                        $porcentagem = 0;
                        if ($temValor) {
                            $porcentagem = min(100, round(($meta['vl_atual'] / $meta['vl_objetivo']) * 100, 1));
                        }
                    ?>
                    <article class="card goal-item-card">
                        <div class="goal-item-header">
                            <div class="goal-item-title-box">
                                <i class="fa-solid fa-bullseye text-gold"></i>
                                <h3><?php echo htmlspecialchars(strtoupper($meta['nm_meta'])); ?></h3>
                            </div>
                            <a href="anotacoes.php?excluir=<?php echo $meta['cd_meta']; ?>"
                               class="delete-item-btn"
                               title="Excluir meta"
                               onclick="return confirm('Deseja excluir esta meta?');">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                        </div>

                        <?php if (!empty($meta['ds_anotacao'])): ?>
                            <p class="goal-note-text"><?php echo nl2br(htmlspecialchars($meta['ds_anotacao'])); ?></p>
                        <?php endif; ?>

                        <?php if ($temValor): ?>
                            <div class="goal-progress-area">
                                <div class="goal-progress-labels">
                                    <span>GUARDADO: <strong>R$ <?php echo number_format($meta['vl_atual'], 2, ',', '.'); ?></strong></span>
                                    <span>META: <strong>R$ <?php echo number_format($meta['vl_objetivo'], 2, ',', '.'); ?></strong> (<?php echo str_replace('.', ',', $porcentagem); ?>%)</span>
                                </div>
                                <div class="goal-progress-track">
                                    <div class="goal-progress-fill" style="width: <?php echo $porcentagem; ?>%;"></div>
                                </div>
                            </div>

                            <form method="POST" action="" class="goal-add-form">
                                <input type="hidden" name="acao" value="somar">
                                <input type="hidden" name="cd_meta" value="<?php echo $meta['cd_meta']; ?>">
                                <input type="text" name="vl_extra" placeholder="Adicionar valor (ex: 50,00)" required>
                                <button type="submit">+ GUARDAR</button>
                            </form>
                        <?php endif; ?>

                        <div class="goal-item-footer">
                            CRIADO EM <?php echo date('d/m/Y', strtotime($meta['dt_criacao'])); ?>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php endif; ?>
        </section>

    </main>

</body>
</html>