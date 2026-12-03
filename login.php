<?php
session_start();
include 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['ds_email']);
    $senha = $_POST['ds_senha'];

    $stmt = $conn->prepare("SELECT u.cd_usuario, u.nm_usuario, u.ds_senha, c.cd_conta 
                            FROM tb_usuarios u 
                            LEFT JOIN tb_contas c ON c.id_usuario = u.cd_usuario 
                            WHERE u.ds_email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $usuario = $res->fetch_assoc();

        if (password_verify($senha, $usuario['ds_senha']) || $senha === $usuario['ds_senha']) {
            $_SESSION['cd_usuario'] = $usuario['cd_usuario'];
            $_SESSION['nm_usuario'] = $usuario['nm_usuario'];
            $_SESSION['cd_conta'] = $usuario['cd_conta'] ? $usuario['cd_conta'] : 1;

            header("Location: menu.php");
            exit;
        } else {
            $erro = "Senha incorreta. Tente novamente.";
        }
    } else {
        $erro = "E-mail não encontrado.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Save Coin - Login</title>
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
                <h2 class="auth-heading">BEM VINDO DE VOLTA</h2>
                <p class="auth-subtitle">ORGANIZE SEU DINHEIRO. UM PASSO DE CADA VEZ.</p>
            </div>
            <div style="width: 24px;"></div>
        </div>

        <div class="login-logo-wrapper">
            <img src="logo.png" alt="Save Coin" class="login-center-logo blend-logo">
        </div>

        <?php if (isset($erro)): ?>
            <p class="error-msg"><?php echo $erro; ?></p>
        <?php endif; ?>

        <form method="POST" action="" class="auth-form">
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

            <div class="auth-submit-area">
                <button type="submit" class="btn-green-solid">ENTRAR NA SUA CONTA</button>
                <p class="auth-switch-text">
                    AINDA NÃO POSSUI UMA CONTA? <a href="cadastro.php" class="auth-link">CRIAR UMA CONTA</a>
                </p>
            </div>
        </form>

        <p class="simulator-footer-tag">- SIMULADOR DE FINANÇAS -</p>

    </main>

</body>
</html>