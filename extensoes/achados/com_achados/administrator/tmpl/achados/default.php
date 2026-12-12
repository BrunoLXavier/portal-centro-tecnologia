<?php

/** Tela 16: achados, com filtros e a atividade que a administração ainda não leu em negrito (RF-ACH-03). */

declare(strict_types=1);

use Blx\Component\Achados\Administrator\Dominio\EstadoAchado;
use Blx\Component\Achados\Administrator\Dominio\TipoMarcacao;
use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use Blx\Component\Achados\Administrator\Helper\Resumo;
use Blx\Component\Achados\Administrator\Model\AchadosModel;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Blx\Component\Achados\Administrator\View\Achados\HtmlView $this */

$listas = AchadosComponent::instancia()->listas();
$opcao = fn (string $filtro, string $valor, string $texto): string => '<option value="' . $this->escape($valor) . '"'
    . ((string) $this->filtros[$filtro] === $valor ? ' selected' : '') . '>' . $this->escape($texto) . '</option>';
$data = static fn (string $utc): string => HTMLHelper::_('date', $utc, 'd/m H\hi');
?>
<form action="<?php echo Route::_('index.php?option=com_achados&view=achados'); ?>" method="post" name="adminForm"
    id="adminForm">
    <div class="d-flex flex-wrap gap-2 mb-3">
        <select name="estado" class="form-select w-auto"
            aria-label="<?php echo Text::_('COM_ACHADOS_FILTRO_ESTADO'); ?>"
            onchange="this.form.submit()">
            <?php echo $opcao('estado', AchadosModel::NAO_ENCERRADOS, Text::_('COM_ACHADOS_FILTRO_NAO_ENCERRADOS')); ?>
            <?php echo $opcao('estado', '', Text::_('COM_ACHADOS_FILTRO_TODOS_ESTADOS')); ?>
            <?php foreach (EstadoAchado::cases() as $estado) : ?>
                <?php echo $opcao('estado', $estado->value, $listas->nomeDoEstado($estado)); ?>
            <?php endforeach; ?>
        </select>
        <select name="tipo" class="form-select w-auto" aria-label="<?php echo Text::_('COM_ACHADOS_FILTRO_TIPO'); ?>"
            onchange="this.form.submit()">
            <?php echo $opcao('tipo', '', Text::_('COM_ACHADOS_FILTRO_TODOS_TIPOS')); ?>
            <?php foreach ([TipoMarcacao::Erro, TipoMarcacao::Atencao, TipoMarcacao::Sugestao] as $tipo) : ?>
                <?php echo $opcao('tipo', $tipo->value, $listas->nomeDoTipo($tipo)); ?>
            <?php endforeach; ?>
        </select>
        <select name="autor" class="form-select w-auto" data-captura="ocultar"
            aria-label="<?php echo Text::_('COM_ACHADOS_FILTRO_AUTOR'); ?>"
            onchange="this.form.submit()">
            <?php echo $opcao('autor', '0', Text::_('COM_ACHADOS_FILTRO_TODOS_AUTORES')); ?>
            <?php foreach ($this->autores as $id => $nome) : ?>
                <?php echo $opcao('autor', (string) $id, $nome); ?>
            <?php endforeach; ?>
        </select>
        <select name="periodo" class="form-select w-auto"
            aria-label="<?php echo Text::_('COM_ACHADOS_FILTRO_PERIODO'); ?>"
            onchange="this.form.submit()">
            <?php foreach (AchadosModel::PERIODOS as $dias) : ?>
                <?php $texto = $dias === 0
                    ? Text::_('COM_ACHADOS_FILTRO_TODO_PERIODO') : Text::sprintf('COM_ACHADOS_FILTRO_DIAS', $dias); ?>
                <?php echo $opcao('periodo', (string) $dias, $texto); ?>
            <?php endforeach; ?>
        </select>
        <?php $busca = Text::_('COM_ACHADOS_FILTRO_BUSCA'); ?>
        <input type="search" name="busca" class="form-control w-auto"
            value="<?php echo $this->escape($this->filtros['busca']); ?>"
            placeholder="<?php echo $busca; ?>" aria-label="<?php echo $busca; ?>">
        <button type="submit" class="btn btn-primary"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></button>
    </div>
    <?php if ($this->linhas === []) : ?>
        <div class="alert alert-info"><?php echo Text::_('COM_ACHADOS_NENHUM'); ?></div>
    <?php else : ?>
        <table class="table">
            <thead>
                <tr>
                    <th scope="col"><?php echo Text::_('COM_ACHADOS_REGISTRADO_EM'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_ACHADOS_AUTOR'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_ACHADOS_TELA'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_ACHADOS_MARCACOES'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_ACHADOS_ESTADO'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_ACHADOS_ULTIMA_ATIVIDADE'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->linhas as $linha) : ?>
                    <?php $naoLido = in_array((int) $linha->id, $this->naoLidos, true); ?>
                    <tr<?php echo $naoLido ? ' class="fw-bold"' : ''; ?>>
                        <td><?php echo $data((string) $linha->criado_em); ?></td>
                        <td data-captura="ocultar"><?php echo $this->escape((string) $linha->autor_nome); ?></td>
                        <?php $abrir = Route::_('index.php?option=com_achados&view=achado&id=' . (int) $linha->id); ?>
                        <td><a href="<?php echo $abrir; ?>">
                            <?php echo $this->escape(Resumo::tela($linha)); ?></a>
                            <?php if ($naoLido) : ?>
                                <span class="visually-hidden"><?php echo Text::_('COM_ACHADOS_NAO_LIDO'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $this->escape(Resumo::marcacoes($linha->marcacoes)); ?></td>
                        <?php $estado = $listas->nomeDoEstado(EstadoAchado::from((string) $linha->estado)); ?>
                        <td><?php echo $this->escape($estado); ?></td>
                        <td><?php echo $data((string) $linha->atualizado_em); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="small"><?php echo Text::_('COM_ACHADOS_LEGENDA_NAO_LIDO'); ?></p>
    <?php endif; ?>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
