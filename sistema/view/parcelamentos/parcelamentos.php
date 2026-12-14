<?php
require_once __DIR__ . '/../../configuracao/conexao.php';
require_once __DIR__ . '/../../model/parcelamento.php';

$csrf = csrfToken();
encerrarSessaoLeitura();

$parcelamentos = [];
$resumoMes = [];
$erroBanco = null;

try {
    $parcelamentos = parcListar();
    $resumoMes = parcResumoMensal($parcelamentos, (int) date('Y'), (int) date('n'));
} catch (Throwable $erro) {
    error_log('[Parcelamentos] ' . $erro->getMessage());
    $erroBanco = 'Não foi possível consultar os parcelamentos agora. Verifique a conexão com o banco.';
}

$totalRegistros = count($parcelamentos);
$textoRegistros = $totalRegistros . ($totalRegistros === 1 ? ' parcelamento' : ' parcelamentos');
$saldoTotal = parcSaldoTotal($parcelamentos);
?>
<section
    class="module-view parcelamentos"
    data-module-view="parcelamentos"
    data-parc-csrf="<?= parcE($csrf) ?>"
>
    <div class="page-head parc-page-head">
        <div>
            <span class="eyebrow">Minha administração</span>
            <h1>Parcelamentos</h1>
            <p class="page-sub">
                Acompanhe as compras parceladas e o impacto de cada mês.
            </p>
        </div>
    </div>

    <div class="parc-toolbar">
        <span class="parc-total" data-parc-total><?= parcE($textoRegistros) ?></span>

        <span class="parc-saldo-total">
            Saldo devedor total:
            <strong data-parc-saldo-total><?= parcE(parcMoeda($saldoTotal)) ?></strong>
        </span>

        <span class="toolbar-spacer"></span>

        <button
            class="btn btn-primary parc-new-desktop"
            type="button"
            data-parc-new
            data-modal-open="#modalNovoParcelamento"
        >
            <i class="fa fa-plus" aria-hidden="true"></i>
            Registrar novo
        </button>
    </div>

    <?php if ($erroBanco !== null): ?>
        <div class="parc-alert" role="alert">
            <i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
            <?= parcE($erroBanco) ?>
        </div>
    <?php endif; ?>

    <div class="parc-layout">
        <div class="parc-col-list">
            <div class="parc-list" data-parc-list>
                <?php include __DIR__ . '/_lista.php'; ?>
            </div>
        </div>

        <aside class="parc-col-resumo">
            <div data-parc-resumo>
                <?php include __DIR__ . '/_resumo.php'; ?>
            </div>
        </aside>
    </div>

    <div class="parc-mobile-bar">
        <button
            class="btn btn-primary parc-new-mobile"
            type="button"
            data-parc-new
            data-modal-open="#modalNovoParcelamento"
        >
            <i class="fa fa-plus" aria-hidden="true"></i>
            Registrar novo
        </button>
    </div>
</section>
