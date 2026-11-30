<?php
session_start();
if (!isset($_SESSION['cd_usuario'])) {
    header("Location: login.php");
    exit;
}

$dicas = [
    [
        'titulo' => 'REGISTRE CADA CENTAVO DIARIAMENTE',
        'icone'  => 'fa-solid fa-coins',
        'texto'  => 'PEQUENOS GASTOS INVISÍVEIS (COMO CAFÉS, LANCHES OU ASSINATURAS ESQUECIDAS) CORROEM O ORÇAMENTO NO FIM DO MÊS. ANOTAR TODAS AS ENTRADAS E SAÍDAS AJUDA A ENXERGAR PARA ONDE O DINHEIRO REALMENTE ESTÁ INDO.'
    ],
    [
        'titulo' => 'MONTE SUA RESERVA DE EMERGÊNCIA ANTES DE INVESTIR',
        'icone'  => 'fa-regular fa-life-ring',
        'texto'  => 'ANTES DE BUSCAR RENDIMENTOS MAIORES EM ATIVOS VARIÁVEIS, GUARDE O EQUIVALENTE A 3 A 6 MESES DO SEU CUSTO DE VIDA EM UMA APLICAÇÃO SEGURA E DE RESGATE IMEDIATO PARA COBRIR IMPREVISTOS.'
    ],
    [
        'titulo' => 'DEFINA METAS FINANCEIRAS CLARAS E COM PRAZO',
        'icone'  => 'fa-solid fa-bullseye',
        'texto'  => 'GUARDAR DINHEIRO FICA MUITO MAIS FÁCIL QUANDO HÁ UM MOTIVO ESPECÍFICO — COMO QUITAR UMA DÍVIDA, FAZER UMA VIAGEM OU COMPRAR UM EQUIPAMENTO. ESTABELEÇA O VALOR TOTAL E O PRAZO DESEJADO PARA ACOMPANHAR SUA EVOLUÇÃO MÊS A MÊS.'
    ],
    [
        'titulo' => 'EVITE COMPRAS POR IMPULSO COM A REGRA DAS 24 HORAS',
        'icone'  => 'fa-solid fa-hand-holding-dollar',
        'texto'  => 'ANTES DE FAZER QUALQUER COMPRA NÃO PLANEJADA, ESPERE 24 HORAS. ESSE INTERVALO AJUDA A DIFERENCIAR UMA NECESSIDADE REAL DE UMA VONTADE PASSAGEIRA, EVITANDO GASTOS DESNECESSÁRIOS NO SEU EXTRATO.'
    ]
];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Save Coin - Dicas Financeiras</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=9">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">

        <div class="extract-header-bar">
            <a href="menu.php" class="back-btn" title="Voltar para o Menu">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <h2 class="auth-heading">DICAS FINANCEIRAS</h2>
            <div style="width: 24px;"></div>
        </div>

        <div class="tips-list">
            <?php foreach ($dicas as $dica): ?>
                <article class="tip-card">
                    <div class="tip-card-header">
                        <?php echo $dica['titulo']; ?>
                    </div>
                    <div class="tip-card-body">
                        <div class="tip-icon-box">
                            <i class="<?php echo $dica['icone']; ?>"></i>
                        </div>
                        <p class="tip-text">
                            <?php echo $dica['texto']; ?>
                        </p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

    </main>

</body>
</html>