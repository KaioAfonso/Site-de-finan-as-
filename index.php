<?php
session_start();


if (isset($_SESSION['cd_usuario'])) {
    header("Location: menu.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Save Coin - Bem-vindo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header class="navbar">
        <a href="index.php" class="logo-link" title="Save Coin">
            <img src="logo.png" alt="Logo Save Coin" class="navbar-logo blend-logo">
        </a>
        <img src="logo 2.png" alt="SAVE COIN" class="navbar-wordmark">
        <a href="login.php" class="menu-btn" title="Entrar">
            <i class="fa-solid fa-bars"></i>
        </a>
    </header>

    <main class="welcome-container">

        <img src="logo.png" alt="Logo Save Coin" class="welcome-hero-logo blend-logo">

        <div class="welcome-title-row">
            <span class="welcome-title-text">SEJA BEM VINDO A</span>
            <img src="logo 2.png" alt="SAVE COIN" class="welcome-wordmark">
        </div>

        <p class="welcome-description">
            A SAVE COIN É UMA PLATAFORMA INTELIGENTE DE GESTÃO FINANCEIRA PESSOAL QUE UNE O CONTROLE DIÁRIO DE RECEITAS E DESPESAS À SIMULAÇÃO DE CENÁRIOS FUTUROS. MAIS DO QUE APENAS ANOTAR GASTOS, O SISTEMA PERMITE VISUALIZAR SEU SALDO EM TEMPO REAL, ORGANIZAR SUAS MOVIMENTAÇÕES E PROJETAR O IMPACTO DE SUAS DECISÕES FINANCEIRAS PARA AJUDAR VOCÊ A ECONOMIZAR E ALCANÇAR SEUS OBJETIVOS COM SEGURANÇA.
        </p>

        <div class="welcome-actions">
            <div class="welcome-action-group">
                <span class="welcome-action-label">SUA PRIMEIRA VEZ AQUI?</span>
                <a href="cadastro.php" class="btn-gold-solid">CRIE SUA CONTA</a>
            </div>

            <div class="welcome-action-group">
                <span class="welcome-action-label">JÁ POSSUI UMA CONTA?</span>
                <a href="login.php" class="btn-gold-outline">FAZER LOGIN</a>
            </div>
        </div>

    </main>

</body>
</html>