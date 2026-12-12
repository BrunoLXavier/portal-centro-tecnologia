<?php

/** RN-102: a tabela da lista da recepção, a mesma na tela e na folha impressa, agrupada por organização (RN-182). */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\PorOrganizacao;
use Firjan\Component\Centro\Site\Helper\Formato;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Visitantesdodia\HtmlView $this */

$pedido = static fn (?int $numero, string $natureza): string => $numero === null
    ? Text::_('COM_CENTRO_VISITANTES_AVULSO')
    : Text::sprintf('COM_CENTRO_VISITANTES_' . ($natureza === 'evento' ? 'EVENTO' : 'VISITA') . '_N', $numero);
$simOuNao = static fn (?bool $valor): string => $valor === null
    ? '—' : Text::_($valor ? 'COM_CENTRO_SIM' : 'COM_CENTRO_NAO');
$ouTraco = fn (string $texto): string => $texto === '' ? '—' : $this->escape($texto);
?>
<?php if ($this->visitantes === []) : ?>
    <div class="alert alert-info"><?php echo Text::_('COM_CENTRO_VISITANTES_VAZIA'); ?></div>
<?php else : ?>
    <table class="table centro-visitantes">
        <caption class="visually-hidden"><?php echo $this->escape($this->titulo); ?></caption>
        <thead>
            <tr>
                <th scope="col"><?php echo Text::_('COM_CENTRO_VISITANTES_HORARIO'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_VISITANTES_VISITANTE'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_VISITANTES_EMPRESA'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_ACESSO_CPF'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_VISITANTES_PEDIDO'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_VISITANTES_SALA'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_VISITANTES_PONTO_FOCAL'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_VISITANTES_PRIMEIRA_VEZ'); ?></th>
            </tr>
        </thead>
        <?php foreach (PorOrganizacao::agrupar($this->visitantes) as [$organizacao, $doGrupo]) : ?>
        <tbody>
            <tr class="centro-visitantes__grupo">
                <th scope="colgroup" colspan="8"><?php echo $organizacao === ''
                    ? Text::_('COM_CENTRO_VISITANTES_SEM_ORGANIZACAO') : $this->escape($organizacao); ?></th>
            </tr>
            <?php foreach ($doGrupo as $visitante) : ?>
                <tr>
                    <td class="centro-num"><?php echo Formato::hora($visitante->inicio->format('H:i')); ?></td>
                    <th scope="row"><span data-captura="ocultar"><?php echo $this->escape($visitante->nome); ?></span>
                        <div class="small text-muted fw-normal" data-captura="ocultar">
                            <?php echo $visitante->email === ''
                            ? Text::_('COM_CENTRO_VISITANTES_SEM_EMAIL') : $this->escape($visitante->email); ?></div>
                    </th>
                    <td><?php echo $ouTraco($visitante->empresa); ?></td>
                    <td data-captura="ocultar"><?php echo $ouTraco($visitante->cpf); ?></td>
                    <td><?php echo $pedido($visitante->pedido, $visitante->natureza); ?></td>
                    <td><?php echo $ouTraco($visitante->sala); ?></td>
                    <td data-captura="ocultar"><?php echo $ouTraco($visitante->pontoFocal); ?></td>
                    <td><?php echo $simOuNao($visitante->primeiraVez); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
