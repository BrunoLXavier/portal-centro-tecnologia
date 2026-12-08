<?php

/**
 * Tela 21: sugestões do "Outro" das listas (RN-04, RN-179), com as opções parecidas para associar num clique (4B) e o
 * link para o pedido de origem (RF-78).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Listas\Sugestao;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Sugestoes\HtmlView $this */

$acao = Route::_('index.php?option=com_centro');
$formato = 'd/m H\hi';
$iso = 'Y-m-d H:i:s';
// RF-78: a origem diz o formulário e o número do pedido; as de antes têm só a visita ou o administrativo.
$destinos = [
    'visita' => ['task=visita.edit&id=', 'COM_CENTRO_SUGESTAO_DA_VISITA'],
    'evento' => ['task=visita.edit&id=', 'COM_CENTRO_SUGESTAO_DO_EVENTO'],
    'administrativo' => ['view=administrativo&id=', 'COM_CENTRO_SUGESTAO_DO_ADMINISTRATIVO'],
    'acesso' => ['view=acesso&id=', 'COM_CENTRO_SUGESTAO_DO_ACESSO'],
    'manutencao' => ['view=manutencao&id=', 'COM_CENTRO_SUGESTAO_DA_MANUTENCAO'],
    'noticia' => ['view=noticiaenviada&id=', 'COM_CENTRO_SUGESTAO_DA_NOTICIA'],
];
$origem = static function (Sugestao $sugestao) use ($destinos): string {
    [$formulario, $numero] = match (true) {
        $sugestao->origem !== null => [$sugestao->origem->formulario, $sugestao->origem->pedidoId],
        $sugestao->visitaId !== null => ['visita', $sugestao->visitaId],
        default => ['administrativo', (int) $sugestao->administrativoId],
    };
    [$endereco, $texto] = $destinos[$formulario] ?? $destinos['visita'];

    return '<a href="' . Route::_('index.php?option=com_centro&' . $endereco . $numero) . '">'
        . Text::sprintf($texto, $numero) . '</a>';
};
?>
<p><?php echo Text::_('COM_CENTRO_SUGESTOES_EXPLICACAO'); ?></p>

<?php if ($this->sugestoes === []) : ?>
    <div class="alert alert-info"><?php echo Text::_('COM_CENTRO_SEM_SUGESTOES'); ?></div>
<?php else : ?>
    <table class="table">
        <thead>
            <tr>
                <th scope="col"><?php echo Text::_('COM_CENTRO_LISTA'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_TEXTO_DIGITADO'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_PARECIDAS'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_USADO_EM'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_RECEBIDO'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_DECISAO'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($this->sugestoes as $sugestao) : ?>
                <tr>
                    <td><?php echo Text::_('COM_CENTRO_LISTA_' . strtoupper($sugestao->lista->value)); ?></td>
                    <th scope="row"><?php echo $this->escape($sugestao->texto); ?></th>
                    <td>
                        <?php foreach ($this->parecidas[$sugestao->id] ?? [] as $parecida) : ?>
                            <form action="<?php echo $acao; ?>" method="post"
                                class="d-flex gap-2 align-items-center mb-1">
                                <b><?php echo $this->escape($parecida->nome); ?></b>
                                <input type="hidden" name="sugestao_id" value="<?php echo $sugestao->id; ?>">
                                <input type="hidden" name="opcao_id" value="<?php echo (int) $parecida->id; ?>">
                                <?php echo HTMLHelper::_('form.token'); ?>
                                <button type="submit" name="task" value="sugestoes.associar"
                                    class="btn btn-sm btn-secondary">
                                    <?php echo Text::_('COM_CENTRO_ASSOCIAR'); ?></button>
                            </form>
                        <?php endforeach; ?>
                        <?php if (($this->parecidas[$sugestao->id] ?? []) === []) : ?>
                            <span class="text-muted"><?php echo Text::_('COM_CENTRO_NENHUMA_PARECIDA'); ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $origem($sugestao); ?></td>
                    <td><?php echo HTMLHelper::_('date', $sugestao->recebidaEm->format($iso), $formato); ?></td>
                    <td>
                        <form action="<?php echo $acao; ?>" method="post"
                            class="d-flex flex-wrap gap-2 align-items-center">
                            <input type="hidden" name="sugestao_id" value="<?php echo $sugestao->id; ?>">
                            <?php echo HTMLHelper::_('form.token'); ?>
                            <button type="submit" name="task" value="sugestoes.criar" class="btn btn-sm btn-primary">
                                <?php echo Text::_('COM_CENTRO_CRIAR_OPCAO'); ?></button>
                            <label class="visually-hidden" for="associar-<?php echo $sugestao->id; ?>">
                                <?php echo Text::_('COM_CENTRO_ASSOCIAR_A'); ?></label>
                            <select name="opcao_id" id="associar-<?php echo $sugestao->id; ?>"
                                class="form-select form-select-sm w-auto">
                                <option value=""><?php echo Text::_('COM_CENTRO_ASSOCIAR_A'); ?></option>
                                <?php foreach ($this->opcoes[$sugestao->lista->value] as $opcao) : ?>
                                    <option value="<?php echo $opcao->id; ?>">
                                        <?php echo $this->escape($opcao->nome); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" name="task" value="sugestoes.associar"
                                class="btn btn-sm btn-secondary">
                                <?php echo Text::_('COM_CENTRO_CONFIRMAR'); ?></button>
                            <button type="submit" name="task" value="sugestoes.descartar"
                                class="btn btn-sm btn-outline-secondary">
                                <?php echo Text::_('COM_CENTRO_DESCARTAR'); ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<p class="small text-muted"><?php echo Text::_('COM_CENTRO_DESCARTAR_MANTEM_TEXTO'); ?></p>
