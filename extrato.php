<?php
session_start();
include 'conexao.php';

if (!isset($_SESSION['cd_usuario'])) {
    header("Location: login.php");
    exit;
}

$idConta = $_SESSION['cd_conta'] ?? 1;

if (isset($_GET['excluir'])) {
    $idExcluir = intval($_GET['excluir']);
    $stmtDel = $conn->prepare("DELETE FROM tb_transacoes WHERE cd_transacao = ? AND id_conta = ?");
    $stmtDel->bind_param("ii", $idExcluir, $idConta);
    $stmtDel->execute();
    header("Location: extrato.php");
    exit;
}

$sql = "SELECT * FROM tb_transacoes WHERE id_conta = ? ORDER BY dt_transacao DESC, cd_transacao DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $idConta);
$stmt->execute();
$res = $stmt->get_result();

$mesesPt = [
    '01' => 'JANEIRO', '02' => 'FEVEREIRO', '03' => 'MARÇO',
    '04' => 'ABRIL',   '05' => 'MAIO',      '06' => 'JUNHO',
    '07' => 'JULHO',   '08' => 'AGOSTO',    '09' => 'SETEMBRO',
    '10' => 'OUTUBRO', '11' => 'NOVEMBRO',  '12' => 'DEZEMBRO'
];

$grupos = [];
while ($row = $res->fetch_assoc()) {
    $timestamp = strtotime($row['dt_transacao']);
    $mesNum = date('m', $timestamp);
    $ano = date('Y', $timestamp);
    $chave = $ano . '-' . $mesNum;

    if (!isset($grupos[$chave])) {
        $grupos[$chave] = [
            'titulo' => $mesesPt[$mesNum],
            'itens' => [],
            'saldo_mes' => 0
        ];
    }

    $grupos[$chave]['itens'][] = $row;

    if ($row['ds_tipo'] == 'recebimento') {
        $grupos[$chave]['saldo_mes'] += $row['vl_transacao'];
    } else {
        $grupos[$chave]['saldo_mes'] -= $row['vl_transacao'];
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Save Coin - Extrato Detalhado</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=14">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">

        <div class="extract-header-bar">
            <a href="menu.php" class="back-btn" title="Voltar para o Menu">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <h2 class="page-heading-inline">EXTRATO DETALHADO</h2>
            <div style="width: 24px;"></div>
        </div>

        <?php if (empty($grupos)): ?>
            <div class="card" style="padding: 30px; text-align: center; color: #7d8290; font-size: 13px;">
                Nenhuma movimentação registrada ainda.
            </div>
        <?php endif; ?>

        <?php foreach ($grupos as $grupo): ?>
            <section class="month-card">
                
                <div class="month-card-header">
                    <?php echo $grupo['titulo']; ?>
                </div>

                <div class="month-card-body">
                    <?php foreach ($grupo['itens'] as $item): ?>
                        <?php
                            $ehSaida = ($item['ds_tipo'] == 'gasto' || $item['ds_tipo'] == 'investimento');
                            $sinal = $ehSaida ? '-' : '+';
                            $valorFormatado = $sinal . ' R$ ' . number_format($item['vl_transacao'], 2, ',', '.');
                            $dataCompleta = date('d/m/Y \à\s H:i', strtotime($item['dt_transacao']));
                            $descricaoTexto = !empty(trim($item['ds_descricao'])) ? $item['ds_descricao'] : 'Nenhuma descrição informada para esta movimentação.';
                        ?>
                        <div class="month-item clickable-item"
                             onclick="abrirDetalhes(this)"
                             data-nome="<?php echo htmlspecialchars(strtoupper($item['nm_envolvido']), ENT_QUOTES); ?>"
                             data-valor="<?php echo htmlspecialchars($valorFormatado, ENT_QUOTES); ?>"
                             data-tipo="<?php echo $ehSaida ? 'saida' : 'entrada'; ?>"
                             data-data="<?php echo htmlspecialchars($dataCompleta, ENT_QUOTES); ?>"
                             data-descricao="<?php echo htmlspecialchars($descricaoTexto, ENT_QUOTES); ?>">

                            <?php if ($ehSaida): ?>
                                <i class="fa-solid fa-caret-down text-red extract-arrow"></i>
                            <?php else: ?>
                                <i class="fa-solid fa-caret-up text-green extract-arrow"></i>
                            <?php endif; ?>

                            <div class="extract-info">
                                <span class="extract-title"><?php echo strtoupper($item['nm_envolvido']); ?></span>
                                <span class="extract-amount">
                                    <?php echo ($ehSaida ? '-' : '') . number_format($item['vl_transacao'], 2, ',', '.'); ?>
                                </span>
                            </div>

                            <span class="extract-date">
                                <?php echo date('d/m/y', strtotime($item['dt_transacao'])); ?>
                            </span>

                            <a href="extrato.php?excluir=<?php echo $item['cd_transacao']; ?>" 
                               class="delete-item-btn" 
                               title="Excluir lançamento"
                               onclick="event.stopPropagation(); return confirm('Deseja excluir esta movimentação? O saldo será estornado.');">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="month-card-footer">
                    SALDO: <?php echo number_format($grupo['saldo_mes'], 2, ',', '.'); ?>
                </div>

            </section>
        <?php endforeach; ?>

    </main>

    <div class="modal-overlay" id="modal-detalhes" onclick="fecharModalFora(event)">
        <div class="modal-card">
            <div class="modal-header">
                <span class="modal-badge" id="modal-tipo-badge">MOVIMENTAÇÃO</span>
                <button type="button" class="modal-close-btn" onclick="fecharDetalhes()" title="Fechar">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <h3 class="modal-title" id="modal-nome">NOME</h3>
            <p class="modal-amount" id="modal-valor">R$ 0,00</p>

            <div class="modal-info-group">
                <span class="modal-label">DATA E HORÁRIO</span>
                <p class="modal-text" id="modal-data">00/00/0000</p>
            </div>

            <div class="modal-info-group">
                <span class="modal-label">DESCRIÇÃO</span>
                <p class="modal-description-box" id="modal-descricao">Sem descrição</p>
                <button type="button" class="modal-toggle-desc-btn" id="btn-toggle-desc" onclick="alternarDescricao()" style="display: none;">
                    MOSTRAR MAIS
                </button>
            </div>
        </div>
    </div>

    <script>
        let descricaoCompleta = '';
        let descricaoExpandida = false;
        const LIMITE_CARACTERES = 120;

        function atualizarTextoDescricao() {
            const elDescricao = document.getElementById('modal-descricao');
            const btnToggle = document.getElementById('btn-toggle-desc');

            if (descricaoCompleta.length <= LIMITE_CARACTERES) {
                elDescricao.innerText = descricaoCompleta;
                btnToggle.style.display = 'none';
                return;
            }

            btnToggle.style.display = 'inline-block';

            if (descricaoExpandida) {
                elDescricao.innerText = descricaoCompleta;
                btnToggle.innerText = 'MOSTRAR MENOS';
            } else {
                elDescricao.innerText = descricaoCompleta.substring(0, LIMITE_CARACTERES) + '...';
                btnToggle.innerText = 'MOSTRAR MAIS';
            }
        }

        function alternarDescricao() {
            descricaoExpandida = !descricaoExpandida;
            atualizarTextoDescricao();
        }

        function abrirDetalhes(elemento) {
            const nome = elemento.getAttribute('data-nome');
            const valor = elemento.getAttribute('data-valor');
            const tipo = elemento.getAttribute('data-tipo');
            const data = elemento.getAttribute('data-data');
            descricaoCompleta = elemento.getAttribute('data-descricao') || '';
            descricaoExpandida = false;

            const badge = document.getElementById('modal-tipo-badge');
            const elValor = document.getElementById('modal-valor');

            document.getElementById('modal-nome').innerText = nome;
            elValor.innerText = valor;
            document.getElementById('modal-data').innerText = data;

            atualizarTextoDescricao();

            if (tipo === 'saida') {
                badge.innerText = 'SAÍDA / GASTO';
                badge.style.color = '#f44336';
                badge.style.backgroundColor = 'rgba(244, 67, 54, 0.12)';
                elValor.style.color = '#f44336';
            } else {
                badge.innerText = 'ENTRADA / GANHO';
                badge.style.color = '#4caf50';
                badge.style.backgroundColor = 'rgba(76, 175, 80, 0.12)';
                elValor.style.color = '#4caf50';
            }

            document.getElementById('modal-detalhes').classList.add('show');
        }

        function fecharDetalhes() {
            document.getElementById('modal-detalhes').classList.remove('show');
        }

        function fecharModalFora(event) {
            if (event.target.id === 'modal-detalhes') {
                fecharDetalhes();
            }
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                fecharDetalhes();
            }
        });
    </script>

</body>
</html>