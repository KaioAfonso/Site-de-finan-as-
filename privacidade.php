<?php
session_start();
if (!isset($_SESSION['cd_usuario'])) {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Save Coin - Privacidade e Segurança</title>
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
            <h2 class="auth-heading">PRIVACIDADE E SEGURANÇA</h2>
            <div style="width: 24px;"></div>
        </div>

        <div class="profile-options-list" style="max-width: 520px; gap: 18px;">
            <section class="card" style="padding: 22px 24px;">
                <span class="section-label" style="color: #d4a644;">TERMOS DE USO E SIMULAÇÃO</span>
                <p style="font-size: 12px; line-height: 1.7; color: #cfd2dc;">
                    A <strong>Save Coin</strong> é uma plataforma de gestão financeira pessoal e simulador de finanças criada para ajudar os usuários a organizar e administrar seu dinheiro em um ambiente seguro e educativo. Contudo, é importante destacar que <strong>nenhuma operação realizada no sistema envolve dinheiro real</strong>, funcionando exclusivamente para registrar, acompanhar e simular seus gastos, investimentos e ganhos.
                </p>
            </section>

            <section class="card" style="padding: 22px 24px;">
                <span class="section-label" style="color: #4caf50;">SEGURANÇA DE DADOS</span>
                <p style="font-size: 12px; line-height: 1.7; color: #cfd2dc;">
                    Seus dados financeiros e informações pessoais de cadastro são protegidos e utilizados somente para fins de funcionamento e personalização do serviço dentro da plataforma, sem compartilhamento com terceiros.
                </p>
            </section>
        </div>

    </main>

</body>
</html>