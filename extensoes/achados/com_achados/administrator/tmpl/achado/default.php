<?php

/**
 * Tela 17: captura ampliada, marcações, conversa com resposta ao autor, mudança de estado com comentário
 * opcional, histórico (sem editar nem excluir) e dados técnicos (RF-ACH-03, RN-ACH-07 e RN-ACH-08).
 */

declare(strict_types=1);

use Blx\Component\Achados\Administrator\Dominio\EstadoAchado;
use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Blx\Component\Achados\Administrator\View\Achado\HtmlView $this */

$chamado = $this->chamado;
$achado = $chamado->achado;
$id = (int) $achado->id;
$listas = AchadosComponent::instancia()->listas();
$layouts = JPATH_ADMINISTRATOR . '/components/com_achados/layouts';
$tecnicos = $chamado->tecnicos;
$acao = Route::_('index.php?option=com_achados&id=' . $id);
$imagem = Route::_('index.php?option=com_achados&task=captura.exibir&id=' . $id, false);
$linhasTecnicas = [
    'COM_ACHADOS_TEC_AUTOR' => $achado->autor_nome . ' (' . implode(', ', (array) ($tecnicos['perfis'] ?? [])) . ')',
    'COM_ACHADOS_TEC_TELA' => $achado->endereco,
    'COM_ACHADOS_TEC_VERSAO' => $tecnicos['versao'] ?? '',
    'COM_ACHADOS_TEC_NAVEGADOR' => $tecnicos['navegador'] ?? '',
    'COM_ACHADOS_TEC_TAMANHO' => $tecnicos['tela'] ?? '',
];
$erros = (array) ($tecnicos['erros'] ?? []);
?>
<div class="row">
    <div class="col-lg-7">
        <h2><?php echo $this->escape((string) ($achado->titulo_tela ?: $achado->endereco)); ?></h2>
        <?php echo LayoutHelper::render('achados.captura', ['chamado' => $chamado, 'imagem' => $imagem], $layouts); ?>
        <?php echo LayoutHelper::render('achados.conversa', ['chamado' => $chamado], $layouts); ?>
        <form action="<?php echo $acao; ?>" method="post" class="mt-2">
            <label class="form-label" for="achados-resposta">
                <?php echo Text::_('COM_ACHADOS_RESPONDER_AO_AUTOR'); ?></label>
            <textarea class="form-control" id="achados-resposta" name="comentario" rows="3" required></textarea>
            <button type="submit" class="btn btn-primary mt-2" name="task" value="achado.responder">
                <?php echo Text::_('COM_ACHADOS_RESPONDER'); ?></button>
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
    </div>
    <div class="col-lg-5">
        <form action="<?php echo $acao; ?>" method="post" class="card card-body mb-3">
            <label class="form-label" for="achados-estado"><?php echo Text::_('COM_ACHADOS_ESTADO'); ?></label>
            <select class="form-select" id="achados-estado" name="estado">
                <?php foreach (EstadoAchado::cases() as $estado) : ?>
                    <?php $marcado = $estado->value === $achado->estado ? ' selected' : ''; ?>
                    <option value="<?php echo $estado->value; ?>"<?php echo $marcado; ?>>
                        <?php echo $this->escape($listas->nomeDoEstado($estado)); ?></option>
                <?php endforeach; ?>
            </select>
            <label class="form-label mt-2" for="achados-comentario-estado">
                <?php echo Text::_('COM_ACHADOS_COMENTARIO_DA_MUDANCA'); ?></label>
            <textarea class="form-control" id="achados-comentario-estado" name="comentario_estado" rows="2"></textarea>
            <button type="submit" class="btn btn-primary mt-2" name="task" value="achado.mudarestado">
                <?php echo Text::_('COM_ACHADOS_MUDAR_ESTADO'); ?></button>
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
        <div class="card card-body mb-3">
            <h2 class="h5"><?php echo Text::_('COM_ACHADOS_DADOS_TECNICOS'); ?></h2>
            <dl class="mb-0">
                <?php foreach ($linhasTecnicas as $rotulo => $valor) : ?>
                    <dt><?php echo Text::_($rotulo); ?></dt>
                    <?php // RN-ACH-05: o nome de quem relatou sai coberto numa captura desta tela. ?>
                    <?php $autor = $rotulo === 'COM_ACHADOS_TEC_AUTOR'; ?>
                    <dd class="text-break"<?php echo $autor ? ' data-captura="ocultar"' : ''; ?>>
                        <?php echo $this->escape((string) $valor); ?></dd>
                <?php endforeach; ?>
                <dt><?php echo Text::_('COM_ACHADOS_TEC_ERROS'); ?></dt>
                <dd><?php echo $erros === [] ? Text::_('COM_ACHADOS_TEC_SEM_ERROS')
                    : '<ul class="small">' . implode('', array_map(
                        fn (string $erro): string => '<li>' . $this->escape($erro) . '</li>',
                        $erros
                    )) . '</ul>'; ?></dd>
            </dl>
        </div>
        <p class="small"><?php echo Text::sprintf('COM_ACHADOS_RETENCAO', $this->diasDeRetencao); ?></p>
    </div>
</div>
