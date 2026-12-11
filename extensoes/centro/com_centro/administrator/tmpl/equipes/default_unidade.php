<?php

/**
 * Uma unidade de Unidades e equipes (RN-165): os gestores só da unidade e as coordenações, com os gestores. Sem
 * unidade, o ramo junta as coordenações que ainda não têm uma.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\DadoPessoal;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Equipes\HtmlView $this */

$unidade = $this->ramo['unidade'];
$id = $unidade === null ? 0 : (int) $unidade->id;
$nome = $unidade === null ? Text::_('COM_CENTRO_COORDENACAO_SEM_UNIDADE') : (string) $unidade->nome;
$gestor = function (object $pessoa): string {
    $cargo = (string) $pessoa->cargo === '' ? '' : ' <small>' . Text::_('COM_CENTRO_COORDENADOR_CARGO_'
        . strtoupper((string) $pessoa->cargo)) . '</small>';

    return '<li data-equipes-item>' . $this->marcar('gestores', (int) $pessoa->id, (string) $pessoa->nome)
        . ' <a href="' . $this->tarefa('coordenador.edit&id=' . (int) $pessoa->id) . '" data-equipes-texto '
        . DadoPessoal::ATRIBUTO . '>'
        . $this->escape((string) $pessoa->nome) . '</a>' . $cargo . '</li>';
};
?>
<details class="centro-equipe" data-equipes-ramo>
    <summary>
        <span class="centro-equipe__seta icon-chevron-right" aria-hidden="true"></span>
        <?php if ($unidade !== null) : ?>
            <?php echo $this->marcar('cid', $id, $nome); ?>
            <span class="sortable-handler<?php echo $this->podeGerir ? '' : ' inactive'; ?>" aria-hidden="true">
                <span class="icon-ellipsis-v"></span></span>
        <?php endif; ?>
        <strong data-equipes-texto><?php echo $this->escape($nome); ?></strong>
        <?php if ($unidade !== null) : ?>
            <small><?php echo Text::_('COM_CENTRO_TIPO_' . strtoupper((string) $unidade->tipo)); ?></small>
            <?php if ((int) $unidade->publicada !== 1) : ?>
                <span class="centro-marcador centro-marcador--neutro"><?php echo Text::_('JUNPUBLISHED'); ?></span>
            <?php endif; ?>
        <?php endif; ?>
        <small class="centro-equipe__contagem"><?php echo Text::plural(
            'COM_CENTRO_EQUIPES_N_COORDENACOES',
            count($this->ramo['coordenacoes'])
        ); ?></small>
    </summary>
    <div class="centro-equipe__corpo">
        <?php if ($unidade !== null && $this->podeGerir) : ?>
        <p class="centro-equipe__acoes">
            <a class="btn btn-sm btn-outline-primary" href="<?php echo $this->tarefa('unidade.edit&id=' . $id); ?>">
                <?php echo Text::_('COM_CENTRO_EQUIPES_EDITAR_UNIDADE'); ?></a>
            <a class="btn btn-sm btn-outline-primary"
                href="<?php echo $this->tarefa('coordenacao.add&unidade_id=' . $id); ?>">
                <?php echo Text::_('COM_CENTRO_EQUIPES_NOVA_COORDENACAO'); ?></a>
            <a class="btn btn-sm btn-outline-primary"
                href="<?php echo $this->tarefa('coordenador.add&unidade_id=' . $id); ?>">
                <?php echo Text::_('COM_CENTRO_EQUIPES_NOVO_GESTOR_UNIDADE'); ?></a>
        </p>
        <?php endif; ?>
        <?php if ($this->ramo['gestores'] !== []) : ?>
        <h3 class="centro-equipe__titulo"><?php echo Text::_('COM_CENTRO_EQUIPES_GESTORES_DA_UNIDADE'); ?></h3>
        <ul class="centro-equipe__pessoas">
            <?php foreach ($this->ramo['gestores'] as $pessoa) : ?>
                <?php echo $gestor($pessoa); ?>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <?php foreach ($this->ramo['coordenacoes'] as $coordenacao) :
            $idDaCoordenacao = (int) $coordenacao->id;
            ?>
        <div class="centro-equipe__coordenacao" data-equipes-item>
            <p>
                <?php echo $this->marcar('coordenacoes', $idDaCoordenacao, (string) $coordenacao->nome); ?>
                <a href="<?php echo $this->tarefa('coordenacao.edit&id=' . $idDaCoordenacao); ?>" data-equipes-texto>
                    <strong><?php echo $this->escape((string) $coordenacao->nome); ?></strong></a>
                <small><?php echo Text::plural('COM_CENTRO_EQUIPES_N_CENTROS', (int) $coordenacao->centros); ?></small>
                <?php if ($unidade !== null && $this->podeGerir) : ?>
                <a class="btn btn-sm btn-link" href="<?php echo $this->tarefa('coordenador.add&unidade_id=' . $id
                    . '&coordenacao_id=' . $idDaCoordenacao); ?>">
                    <?php echo Text::_('COM_CENTRO_EQUIPES_NOVO_GESTOR_AQUI'); ?></a>
                <?php endif; ?>
            </p>
            <?php if ($coordenacao->gestores !== []) : ?>
            <ul class="centro-equipe__pessoas">
                <?php foreach ($coordenacao->gestores as $pessoa) : ?>
                    <?php echo $gestor($pessoa); ?>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php if ($this->ramo['gestores'] === [] && $this->ramo['coordenacoes'] === []) : ?>
            <p class="form-text"><?php echo Text::_('COM_CENTRO_EQUIPES_UNIDADE_VAZIA'); ?></p>
        <?php endif; ?>
    </div>
</details>
