<?php

/**
 * RF-14 e RN-60 (tela 9 do mockup da fase 2): o Solicitante primeiro (RN-55), os dados do pedido só para leitura e
 * a mudança de estado; "Não atendido" exige o motivo, que quem pediu lê.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Manutencao\EstadoManutencao;
use Firjan\Component\Centro\Administrator\Helper\NomesDaFicha;
use Firjan\Component\Centro\Administrator\Model\NoticiaenviadaModel;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Manutencao\HtmlView $this */

$item = $this->item;
$texto = static fn (string $prefixo, string $valor): string => Text::_($prefixo . strtoupper($valor));
$solicitante = implode(', ', array_filter([(string) $item->nome, (string) $item->unidade, (string) $item->cargo]));
$contato = implode(' · ', array_filter([(string) $item->email, (string) $item->telefone]));
$conta = Text::_((int) $item->conta_id > 0 ? 'COM_CENTRO_NOTICIA_COM_CONTA' : 'COM_CENTRO_NOTICIA_SEM_CONTA');
// RN-119: o nome atual de cada campo; o desligado que o pedido preencheu vem com a marca.
$linhas = NomesDaFicha::de('manutencao')->linhas([
    'enviado' => [
        'COM_CENTRO_MANUTENCAO_ENVIADO',
        $this->escape(NoticiaenviadaModel::quando((string) $item->criado_em)),
    ],
    'solicitante' => [
        'COM_CENTRO_SOLICITANTE',
        $this->escape($solicitante) . '<br>' . $this->escape($contato) . " ({$conta})",
    ],
    'tipo' => ['COM_CENTRO_MANUTENCAO_TIPO', $texto('COM_CENTRO_MANUTENCAO_TIPO_', (string) $item->tipo)],
    'prioridade' => [
        'COM_CENTRO_MANUTENCAO_PRIORIDADE',
        $texto('COM_CENTRO_MANUTENCAO_PRIORIDADE_', (string) $item->prioridade),
    ],
    'justificativa' => [
        'COM_CENTRO_MANUTENCAO_JUSTIFICATIVA',
        nl2br($this->escape((string) $item->justificativa)),
    ],
    'descricao' => ['COM_CENTRO_MANUTENCAO_DESCRICAO', nl2br($this->escape((string) $item->descricao))],
    'equipamento' => ['COM_CENTRO_MANUTENCAO_EQUIPAMENTO', $this->escape((string) $item->equipamento)],
]);
$acao = Route::_('index.php?option=com_centro&id=' . (int) $item->id);
?>
<div class="card mb-3">
    <div class="card-body">
        <dl class="row mb-0">
            <?php foreach ($linhas as [$rotulo, $valor]) : ?>
                <dt class="col-sm-3"><?php echo $rotulo; ?></dt>
                <dd class="col-sm-9"><?php echo $valor === '' ? '—' : $valor; ?></dd>
            <?php endforeach; ?>
        </dl>
    </div>
</div>
<form action="<?php echo $acao; ?>" method="post" class="card card-body" style="max-width:640px">
    <fieldset>
        <legend class="h5"><?php echo Text::_('COM_CENTRO_MANUTENCAO_ESTADO'); ?></legend>
        <div class="d-flex flex-wrap gap-3 mb-3">
            <?php foreach (EstadoManutencao::cases() as $estado) : ?>
                <label class="form-check">
                    <input class="form-check-input" type="radio" name="estado" value="<?php echo $estado->value; ?>"
                        <?php echo $estado->value === $item->estado ? 'checked' : ''; ?> required>
                    <?php echo $texto('COM_CENTRO_MANUTENCAO_ESTADO_', $estado->value); ?>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <label class="form-label" for="motivo"><?php echo Text::_('COM_CENTRO_MANUTENCAO_MOTIVO'); ?></label>
    <textarea class="form-control" id="motivo" name="motivo" rows="3" maxlength="1000"
        aria-describedby="motivo-dica"><?php echo $this->escape((string) $item->motivo); ?></textarea>
    <div class="form-text" id="motivo-dica"><?php echo Text::_('COM_CENTRO_MANUTENCAO_MOTIVO_DICA'); ?></div>
    <div class="mt-3">
        <button type="submit" class="btn btn-primary" name="task" value="manutencao.mudar">
            <?php echo Text::_('COM_CENTRO_MANUTENCAO_GRAVAR_ESTADO'); ?></button>
    </div>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
<?php if ($item->estado_em !== null) : ?>
    <p class="small text-muted mt-2">
        <?php $mudado = NoticiaenviadaModel::quando((string) $item->estado_em); ?>
        <?php echo Text::sprintf('COM_CENTRO_MANUTENCAO_ESTADO_EM', $mudado); ?></p>
<?php endif; ?>
