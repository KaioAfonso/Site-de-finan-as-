<?php
session_start();
include 'conexao.php';

if (!isset($_SESSION['cd_usuario'])) {
    header("Location: login.php");
    exit;
}

$idUsuario = $_SESSION['cd_usuario'];

$stmt = $conn->prepare("SELECT nm_usuario, ds_email FROM tb_usuarios WHERE cd_usuario = ?");
$stmt->bind_param("i", $idUsuario);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();

$nomeExibicao = $usuario ? strtoupper($usuario['nm_usuario']) : 'USUÁRIO';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Save Coin - Meu Perfil</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=8">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">

        <div class="extract-header-bar">
            <a href="menu.php" class="back-btn" title="Voltar para o Menu">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <h2 class="auth-heading">MEU PERFIL</h2>
            <div style="width: 24px;"></div>
        </div>

        <div class="profile-avatar-section">
            <div class="profile-avatar-circle">
                <i class="fa-solid fa-user"></i>
            </div>
            <span class="profile-username"><?php echo htmlspecialchars($nomeExibicao); ?></span>
        </div>

       <div class="profile-options-list">
            <a href="editar_perfil.php" class="card profile-option-card">
                <i class="fa-solid fa-pen profile-option-icon"></i>
                <div class="profile-option-text">
                    <span class="profile-option-title">EDITAR DADOS</span>
                    <span class="profile-option-sub">NOME, EMAIL E SENHA</span>
                </div>
            </a>

            <a href="anotacoes.php" class="card profile-option-card">
                <i class="fa-solid fa-bullseye profile-option-icon"></i>
                <div class="profile-option-text">
                    <span class="profile-option-title">METAS DE ECONOMIA</span>
                    <span class="profile-option-sub">ACOMPANHE SEUS OBJETIVOS</span>
                </div>
            </a>

            <a href="privacidade.php" class="card profile-option-card">
                <i class="fa-solid fa-shield-halved profile-option-icon"></i>
                <div class="profile-option-text">
                    <span class="profile-option-title">PRIVACIDADE E SEGURANÇA</span>
                    <span class="profile-option-sub">TERMOS E INFORMAÇÕES</span>
                </div>
            </a>
        </div>

        <div class="profile-logout-wrapper">
            <a href="logout.php" class="btn-logout-danger">SAIR DA CONTA</a>
        </div>

    </main>

</body>
</html>