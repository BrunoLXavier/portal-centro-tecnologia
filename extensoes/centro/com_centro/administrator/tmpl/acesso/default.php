<?php

/**
 * RF-55, RF-56 e RN-91 (telas 10 e 11 do mockup da fase 3): o Solicitante primeiro (RN-55), quem recebe, os acessos
 * e a biossegurança, só para leitura. O grupo Segurança vê o CPF inteiro, os arquivos e a mudança de estado; a
 * Administração vê o CPF mascarado e só acompanha.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Acesso\EstadoAcesso;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Helper\NomesDaFicha;
use Firjan\Component\Centro\Administrator\Model\NoticiaenviadaModel;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Acesso\HtmlView $this */

$item = $this->item;
$estado = static fn (string $valor): string => Text::_('COM_CENTRO_ACESSO_ESTADO_' . strtoupper($valor));
$solicitante = implode(', ', array_filter([(string) $item->nome, (string) $item->unidade, (string) $item->cargo]));
$contato = implode(' · ', array_filter([(string) $item->email, (string) $item->telefone]));
$conta = Text::_((int) $item->conta_id > 0 ? 'COM_CENTRO_NOTICIA_COM_CONTA' : 'COM_CENTRO_NOTICIA_SEM_CONTA');
$juntar = fn (string $lista): string => $this->escape(implode(', ', $this->escolhas[$lista] ?? []));
$arquivos = array_map(
    fn ($arquivo): string => '<a href="' . Route::_('index.php?option=com_centro&task=acesso.arquivo&id='
        . $arquivo->id . '&' . Session::getFormToken() . '=1') . '">' . $this->escape($arquivo->nomeOriginal) . '</a>',
    $this->arquivos
);
$quantos = $this->quantosArquivos;
// RN-119: o nome atual de cada campo; o desligado que o pedido preencheu vem com a marca.
$linhas = [
    'enviado' => [
        'COM_CENTRO_MANUTENCAO_ENVIADO',
        $this->escape(NoticiaenviadaModel::quando((string) $item->criado_em)),
    ],
    'solicitante' => [
        'COM_CENTRO_SOLICITANTE',
        $this->escape($solicitante) . '<br>' . $this->escape($contato) . " ({$conta})",
    ],
    'recebe_nome' => ['COM_CENTRO_ACESSO_QUEM_RECEBE', $this->escape((string) $item->recebe_nome) . ' · '
        . $this->escape((string) $item->recebe_telefone)],
    'cpf' => ['COM_CENTRO_ACESSO_CPF', $this->escape($this->cpf)],
    'cracha' => ['COM_CENTRO_ACESSO_CRACHA', $this->escape((string) $item->cracha)],
    'contratacao_id' => ['COM_CENTRO_ACESSO_CONTRATACAO', $this->escape((string) $item->contratacao)],
    'hub' => ['COM_CENTRO_ACESSO_HUB', $juntar(Lista::AcessosHub->value)],
    'comuns' => ['COM_CENTRO_ACESSO_COMUNS', $juntar(Lista::AcessosComuns->value)],
    'area_restrita_id' => ['COM_CENTRO_ACESSO_AREA', $this->escape((string) $item->area)],
    'treinamento' => ['COM_CENTRO_ACESSO_TREINAMENTO', $item->treinamento_em === null ? ''
        : HTMLHelper::_('date', $item->treinamento_em, 'd/m/Y', null)],
    'de_acordo' => ['COM_CENTRO_ACESSO_DE_ACORDO', $this->podeDecifrar ? implode(' · ', $arquivos)
        : ($quantos === 0 ? '' : Text::_('COM_CENTRO_ACESSO_ARQUIVOS_SO_SEGURANCA'))],
];
if (!$this->podeMudar) {
    $linhas['estado'] = ['COM_CENTRO_MANUTENCAO_ESTADO', $estado((string) $item->estado)
        . ($item->motivo === null ? '' : ': ' . $this->escape((string) $item->motivo))];
}
$linhas = NomesDaFicha::de('acesso')->linhas($linhas);
$acao = Route::_('index.php?option=com_centro&id=' . (int) $item->id);
?>
<div class="card mb-3">
    <div class="card-body">
        <dl class="row mb-0">
            <?php foreach ($linhas as $rotulo => $valor) : ?>
                <dt class="col-sm-3"><?php echo $rotulo; ?></dt>
                <dd class="col-sm-9"><?php echo $valor === '' ? '—' : $valor; ?></dd>
            <?php endforeach; ?>
        </dl>
    </div>
</div>
<?php if ($this->podeMudar) : ?>
<form action="<?php echo $acao; ?>" method="post" class="card card-body" style="max-width:640px">
    <fieldset>
        <legend class="h5"><?php echo Text::_('COM_CENTRO_MANUTENCAO_ESTADO'); ?></legend>
        <div class="d-flex flex-wrap gap-3 mb-3">
            <?php foreach (EstadoAcesso::cases() as $caso) : ?>
                <label class="form-check">
                    <input class="form-check-input" type="radio" name="estado" value="<?php echo $caso->value; ?>"
                        <?php echo $caso->value === $item->estado ? 'checked' : ''; ?> required>
                    <?php echo $estado($caso->value); ?>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <label class="form-label" for="motivo"><?php echo Text::_('COM_CENTRO_MANUTENCAO_MOTIVO'); ?></label>
    <textarea class="form-control" id="motivo" name="motivo" rows="3" maxlength="1000"
        aria-describedby="motivo-dica"><?php echo $this->escape((string) $item->motivo); ?></textarea>
    <div class="form-text" id="motivo-dica"><?php echo Text::_('COM_CENTRO_MANUTENCAO_MOTIVO_DICA'); ?></div>
    <div class="mt-3">
        <button type="submit" class="btn btn-primary" name="task" value="acesso.mudar">
            <?php echo Text::_('COM_CENTRO_MANUTENCAO_GRAVAR_ESTADO'); ?></button>
    </div>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
<?php endif; ?>
<?php if ($item->estado_em !== null) : ?>
    <p class="small text-muted mt-2">
        <?php $mudado = NoticiaenviadaModel::quando((string) $item->estado_em); ?>
        <?php echo Text::sprintf('COM_CENTRO_MANUTENCAO_ESTADO_EM', $mudado); ?></p>
<?php endif; ?>
