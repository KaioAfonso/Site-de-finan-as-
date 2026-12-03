<?php
session_start();
include 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nm_usuario']);
    $email = trim($_POST['ds_email']);
    $senha = $_POST['ds_senha'];
    $confirmarSenha = $_POST['confirmar_senha'];

    if ($senha !== $confirmarSenha) {
        $erro = "As senhas não coincidem!";
    } else {
        $check = $conn->prepare("SELECT cd_usuario FROM tb_usuarios WHERE ds_email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $resCheck = $check->get_result();

        if ($resCheck->num_rows > 0) {
            $erro = "Este e-mail já está cadastrado.";
        } else {
            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

            $stmtUser = $conn->prepare("INSERT INTO tb_usuarios (nm_usuario, ds_email, ds_senha) VALUES (?, ?, ?)");
            $stmtUser->bind_param("sss", $nome, $email, $senhaHash);

            if ($stmtUser->execute()) {
                $novoUsuarioId = $conn->insert_id;

                $saldoInicial = 0.00;
                $stmtConta = $conn->prepare("INSERT INTO tb_contas (id_usuario, qt_saldo) VALUES (?, ?)");
                $stmtConta->bind_param("id", $novoUsuarioId, $saldoInicial);
                $stmtConta->execute();
                $novaContaId = $conn->insert_id;

                $_SESSION['cd_usuario'] = $novoUsuarioId;
                $_SESSION['nm_usuario'] = $nome;
                $_SESSION['cd_conta'] = $novaContaId;

                header("Location: menu.php");
                exit;
            } else {
                $erro = "Erro ao criar conta: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Save Coin - Crie sua Conta</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=6">
</head>
<body>

    <header class="navbar">
        <a href="index.php" class="logo-link" title="Início">
            <img src="logo.png" alt="Logo Save Coin" class="navbar-logo blend-logo">
        </a>
        <img src="logo 2.png" alt="SAVE COIN" class="navbar-wordmark">
        <div style="width: 36px;"></div>
    </header>

    <main class="container">

        <div class="extract-header-bar">
            <a href="index.php" class="back-btn" title="Voltar para Início">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div class="auth-title-group">
                <h2 class="auth-heading">CRIE SUA CONTA</h2>
                <p class="auth-subtitle">COMECE A ACOMPANHAR SUAS FINANÇAS</p>
            </div>
            <div style="width: 24px;"></div>
        </div>

        <?php if (isset($erro)): ?>
            <p class="error-msg"><?php echo $erro; ?></p>
        <?php endif; ?>

        <form method="POST" action="" class="auth-form">
            <div class="form-group">
                <label class="field-label">NOME COMPLETO</label>
                <div class="card input-box">
                    <input type="text" name="nm_usuario" required>
                </div>
            </div>

            <div class="form-group">
                <label class="field-label">EMAIL</label>
                <div class="card input-box">
                    <input type="email" name="ds_email" required>
                </div>
            </div>

            <div class="form-group">
                <label class="field-label">SENHA</label>
                <div class="card input-box">
                    <input type="password" name="ds_senha" required>
                </div>
            </div>

            <div class="form-group">
                <label class="field-label">CONFIRMAR SENHA</label>
                <div class="card input-box">
                    <input type="password" name="confirmar_senha" required>
                </div>
            </div>

            <div class="auth-submit-area">
                <button type="submit" class="btn-green-solid">CRIAR CONTA</button>
                <p class="auth-switch-text">
                    JÁ POSSUI UMA CONTA? FAZER <a href="login.php" class="auth-link">LOGIN</a>
                </p>
            </div>
        </form>

    </main>

</body>
</html>