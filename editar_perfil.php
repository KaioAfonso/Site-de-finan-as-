<?php
session_start();
include 'conexao.php';

if (!isset($_SESSION['cd_usuario'])) {
    header("Location: login.php");
    exit;
}

$idUsuario = $_SESSION['cd_usuario'];


$stmt = $conn->prepare("SELECT nm_usuario, ds_email, ds_senha FROM tb_usuarios WHERE cd_usuario = ?");
$stmt->bind_param("i", $idUsuario);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $novoNome = trim($_POST['nm_usuario']);
    $novoEmail = trim($_POST['ds_email']);
    $senhaAtual = $_POST['senha_atual'];
    $novaSenha = $_POST['nova_senha'];

   
    if (password_verify($senhaAtual, $usuario['ds_senha']) || $senhaAtual === $usuario['ds_senha']) {
        
 
        $checkEmail = $conn->prepare("SELECT cd_usuario FROM tb_usuarios WHERE ds_email = ? AND cd_usuario != ?");
        $checkEmail->bind_param("si", $novoEmail, $idUsuario);
        $checkEmail->execute();

        if ($checkEmail->get_result()->num_rows > 0) {
            $erro = "Este e-mail já está em uso por outra conta.";
        } else {
            if (!empty($novaSenha)) {
               
                $novaSenhaHash = password_hash($novaSenha, PASSWORD_DEFAULT);
                $upd = $conn->prepare("UPDATE tb_usuarios SET nm_usuario = ?, ds_email = ?, ds_senha = ? WHERE cd_usuario = ?");
                $upd->bind_param("sssi", $novoNome, $novoEmail, $novaSenhaHash, $idUsuario);
            } else {
                
                $upd = $conn->prepare("UPDATE tb_usuarios SET nm_usuario = ?, ds_email = ? WHERE cd_usuario = ?");
                $upd->bind_param("ssi", $novoNome, $novoEmail, $idUsuario);
            }

            if ($upd->execute()) {
                $_SESSION['nm_usuario'] = $novoNome;
                header("Location: perfil.php");
                exit;
            } else {
                $erro = "Erro ao atualizar dados: " . $conn->error;
            }
        }
    } else {
        $erro = "Senha atual incorreta. Não foi possível salvar as alterações.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Save Coin - Editar Perfil</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=8">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">

        <div class="extract-header-bar">
            <a href="perfil.php" class="back-btn" title="Voltar para Perfil">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <h2 class="auth-heading">EDITAR PERFIL</h2>
            <div style="width: 24px;"></div>
        </div>

        <div class="profile-avatar-section" style="margin-bottom: 22px;">
            <div class="profile-avatar-circle">
                <i class="fa-solid fa-user"></i>
            </div>
        </div>

        <?php if (isset($erro)): ?>
            <p class="error-msg"><?php echo $erro; ?></p>
        <?php endif; ?>

        <form method="POST" action="" class="auth-form">
            <div class="form-group">
                <label class="field-label">NOME COMPLETO</label>
                <div class="card input-box">
                    <input type="text" name="nm_usuario" value="<?php echo htmlspecialchars($usuario['nm_usuario']); ?>" placeholder="NOME COMPLETO" required>
                </div>
            </div>

            <div class="form-group">
                <label class="field-label">EMAIL</label>
                <div class="card input-box">
                    <input type="email" name="ds_email" value="<?php echo htmlspecialchars($usuario['ds_email']); ?>" placeholder="USER@GMAIL.COM" required>
                </div>
            </div>

            <div class="form-group">
                <label class="field-label">SENHA</label>
                <div class="card input-box">
                    <input type="password" name="senha_atual" placeholder="SENHA ATUAL" required>
                </div>
            </div>

            <div class="form-group">
                <label class="field-label">NOVA SENHA <span class="optional-tag">*OPCIONAL</span></label>
                <div class="card input-box">
                    <input type="password" name="nova_senha" placeholder="NOVA SENHA">
                </div>
            </div>

            <div class="auth-submit-area">
                <button type="submit" class="btn-green-solid">CONFIRMAR ALTERAÇÕES</button>
            </div>
        </form>

    </main>

</body>
</html>