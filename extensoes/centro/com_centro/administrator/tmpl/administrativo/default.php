<?php

/**
 * RF-60, RN-109 e RN-110 (tela 10 do mockup da fase 5): o Solicitante, as respostas do caminho e os anexos, que
 * baixam com o nome "Adm-nº-campo-ordem"; e a mudança de estado, com o texto que quem pediu lê.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\EstadoAdministrativo;
use Firjan\Component\Centro\Administrator\Model\NoticiaenviadaModel;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Administrativo\HtmlView $this */

$item = $this->item;
$estado = static fn (string $valor): string => Text::_('COM_CENTRO_ADMINISTRATIVO_ESTADO_' . strtoupper($valor));
$solicitante = implode(', ', array_filter([(string) $item->nome, (string) $item->unidade, (string) $item->cargo]));
$contato = implode(' · ', array_filter([(string) $item->email, (string) $item->telefone]));
$conta = Text::_((int) $item->conta_id > 0 ? 'COM_CENTRO_NOTICIA_COM_CONTA' : 'COM_CENTRO_NOTICIA_SEM_CONTA');
// RN-147: o nome do documento antes de cada arquivo.
$anexos = array_map(
    fn ($anexo): string => '<span class="text-muted">' . ($this->documentos[$anexo->campo] ?? '') . ':</span> '
        . '<a href="' . Route::_('index.php?option=com_centro&task=administrativo.anexo&id='
        . $anexo->id . '&' . Session::getFormToken() . '=1') . '">' . $this->escape($anexo->nomeOriginal) . '</a>'
        . ($anexo->rodada > 0 ? ' <span class="badge text-bg-info">' . Text::_('COM_CENTRO_ADMINISTRATIVO_CORRECAO')
        . '</span>' : ''),
    $this->anexos
);
$acao = Route::_('index.php?option=com_centro&id=' . (int) $item->id);
?>
<div class="card mb-3">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3"><?php echo Text::_('COM_CENTRO_MANUTENCAO_ENVIADO'); ?></dt>
            <dd class="col-sm-9">
                <?php echo $this->escape(NoticiaenviadaModel::quando((string) $item->criado_em)); ?></dd>
            <dt class="col-sm-3"><?php echo Text::_('COM_CENTRO_SOLICITANTE'); ?></dt>
            <dd class="col-sm-9"><?php echo $this->escape($solicitante); ?><br>
                <?php echo $this->escape($contato) . " ({$conta})"; ?></dd>
            <?php if ((string) $item->coordenacao !== '') : ?>
                <dt class="col-sm-3"><?php echo $this->nomes->bloco('o_pedido')
                    ->rotulo('coordenacao', 'COM_CENTRO_ADMINISTRATIVO_COORDENACAO'); ?></dt>
                <dd class="col-sm-9"><?php echo $this->escape((string) $item->coordenacao); ?></dd>
            <?php elseif ($item->plataforma !== null) : ?>
                <dt class="col-sm-3"><?php echo Text::_('COM_CENTRO_ADMINISTRATIVO_PLATAFORMA'); ?></dt>
                <dd class="col-sm-9"><?php echo $this->escape((string) $item->plataforma); ?></dd>
            <?php endif; ?>
            <?php foreach ($this->respostas as [$rotulo, $valor]) : ?>
                <dt class="col-sm-3"><?php echo $rotulo; ?></dt>
                <dd class="col-sm-9" style="white-space:pre-line"><?php echo $this->escape($valor); ?></dd>
            <?php endforeach; ?>
            <dt class="col-sm-3"><?php echo Text::_('COM_CENTRO_ADMINISTRATIVO_ANEXOS'); ?></dt>
            <dd class="col-sm-9"><?php echo $anexos === [] ? '—' : implode('<br>', $anexos); ?></dd>
        </dl>
    </div>
</div>
<form action="<?php echo $acao; ?>" method="post" class="card card-body" style="max-width:640px">
    <fieldset>
        <legend class="h5"><?php echo Text::_('COM_CENTRO_MANUTENCAO_ESTADO'); ?></legend>
        <div class="d-flex flex-wrap gap-3 mb-3">
            <?php foreach (EstadoAdministrativo::cases() as $caso) : ?>
                <label class="form-check">
                    <input class="form-check-input" type="radio" name="estado" value="<?php echo $caso->value; ?>"
                        <?php echo $caso->value === $item->estado ? 'checked' : ''; ?> required>
                    <?php echo $estado($caso->value); ?>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <label class="form-label" for="texto"><?php echo Text::_('COM_CENTRO_ADMINISTRATIVO_TEXTO'); ?></label>
    <textarea class="form-control" id="texto" name="texto" rows="3" maxlength="2000"
        aria-describedby="texto-dica"><?php echo $this->escape((string) $item->texto_financeiro); ?></textarea>
    <div class="form-text" id="texto-dica"><?php echo Text::_('COM_CENTRO_ADMINISTRATIVO_TEXTO_DICA'); ?></div>
    <div class="mt-3">
        <button type="submit" class="btn btn-primary" name="task" value="administrativo.mudar">
            <?php echo Text::_('COM_CENTRO_MANUTENCAO_GRAVAR_ESTADO'); ?></button>
    </div>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
<?php if ($item->estado_em !== null) : ?>
    <p class="small text-muted mt-2">
        <?php $mudado = NoticiaenviadaModel::quando((string) $item->estado_em); ?>
        <?php echo Text::sprintf('COM_CENTRO_MANUTENCAO_ESTADO_EM', $mudado); ?></p>
<?php endif; ?>
