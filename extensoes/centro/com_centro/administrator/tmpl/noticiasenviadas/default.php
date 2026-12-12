<?php

/** Tela 31: notícias enviadas pelo site, com quem enviou e se tinha conta (RN-30, RN-37). */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\DadoPessoal;
use Firjan\Component\Centro\Administrator\Helper\OpcoesDaTela;
use Firjan\Component\Centro\Administrator\Model\NoticiaenviadaModel;
use Firjan\Component\Centro\Administrator\Model\NoticiasenviadasModel;
use Firjan\Component\Centro\Administrator\Helper\ColunasDaTabela;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

ColunasDaTabela::usar();

/** @var \Firjan\Component\Centro\Administrator\View\Noticiasenviadas\HtmlView $this */

$abrir = 'index.php?option=com_centro&view=noticiaenviada&id=';
?>
<?php // RN-53, RN-168: filtros Situação e "Sobre o quê?"; o formulário GET repete a view (seção 15 do AGENTS.md). ?>
<form action="<?php echo Route::_('index.php'); ?>" method="get" class="d-flex flex-wrap gap-2 mb-3">
    <input type="hidden" name="option" value="com_centro">
    <input type="hidden" name="view" value="noticiasenviadas">
    <label class="visually-hidden" for="filtro-situacao"><?php echo Text::_('COM_CENTRO_NOTICIA_SITUACAO'); ?></label>
    <select id="filtro-situacao" name="situacao" class="form-select w-auto" onchange="this.form.submit()">
        <?php foreach (NoticiasenviadasModel::SITUACOES as $situacao) : ?>
            <option value="<?php echo $situacao; ?>"<?php echo $situacao === $this->situacao ? ' selected' : ''; ?>>
                <?php echo Text::sprintf(
                    'COM_CENTRO_SITUACAO_FILTRO',
                    Text::_('COM_CENTRO_NOTICIAS_' . strtoupper($situacao))
                ); ?></option>
        <?php endforeach; ?>
    </select>
    <label class="visually-hidden" for="filtro-sobre"><?php echo Text::_('COM_CENTRO_ENVIADA_SOBRE'); ?></label>
    <select id="filtro-sobre" name="sobre" class="form-select w-auto" onchange="this.form.submit()">
        <option value=""><?php echo Text::_('COM_CENTRO_ENVIADA_SOBRE_TODOS'); ?></option>
        <?php foreach (NoticiasenviadasModel::SOBRE as $sobre) : ?>
            <option value="<?php echo $sobre; ?>"<?php echo $sobre === $this->sobre ? ' selected' : ''; ?>>
                <?php echo Text::_('COM_CENTRO_ENVIADA_SOBRE_' . strtoupper($sobre)); ?></option>
        <?php endforeach; ?>
    </select>
</form>
<?php if ($this->itens === []) : ?>
    <div class="alert alert-info"><?php echo Text::_('COM_CENTRO_NOTICIAS_ENVIADAS_VAZIA'); ?></div>
<?php else : ?>
    <table class="table" id="centro-noticiasenviadas" data-name="centro-noticiasenviadas">
        <caption class="visually-hidden"><?php echo Text::_('COM_CENTRO_NOTICIAS_ENVIADAS'); ?></caption>
        <thead>
            <tr>
                <th scope="col" class="centro-coluna-titulo">
                    <?php echo Text::_('COM_CENTRO_NOTICIA_TITULO_COLUNA'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_NOTICIA_ENVIADA_POR'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_ENVIADA_SOBRE'); ?></th>
                <th scope="col" data-centro-oculta class="w-5">
                    <?php echo Text::_('COM_CENTRO_ENVIADA_ATIVIDADE_CONTATOS'); ?></th>
                <th scope="col" data-centro-oculta><?php echo Text::_('COM_CENTRO_NOTICIA_CATEGORIA_SUGERIDA'); ?></th>
                <th scope="col" class="w-5"><?php echo Text::_('COM_CENTRO_NOTICIA_COM_FOTO'); ?></th>
                <th scope="col" class="w-10"><?php echo Text::_('COM_CENTRO_NOTICIA_RECEBIDA_EM'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($this->itens as $item) : ?>
                <tr>
                    <th scope="row">
                        <a href="<?php echo Route::_($abrir . (int) $item->id); ?>">
                            <?php echo $this->escape($item->titulo); ?></a>
                        <?php if ($item->atividade !== null) : ?>
                            <?php $partes = [$item->atividade, (string) $item->participacao]; ?>
                            <?php $linha = implode(', ', array_filter($partes)); ?>
                            <div class="small text-muted fw-normal"><?php echo $this->escape($linha); ?></div>
                        <?php endif; ?>
                    </th>
                    <td>
                        <?php echo DadoPessoal::marcar($this->escape($item->nome)); ?>
                        <div class="small text-muted"><?php echo DadoPessoal::marcar($this->escape($item->email)); ?>,
                            <?php echo Text::_((int) $item->conta_id > 0
                                ? 'COM_CENTRO_NOTICIA_COM_CONTA' : 'COM_CENTRO_NOTICIA_SEM_CONTA'); ?></div>
                    </td>
                    <td><?php echo Text::_('COM_CENTRO_ENVIADA_SOBRE_' . strtoupper((string) $item->sobre)); ?></td>
                    <td><?php echo $item->contatos === null ? '—' : (int) $item->contatos; ?></td>
                    <td><?php echo $this->escape((string) $item->categoria); ?></td>
                    <td><?php echo Text::_($item->foto !== '' ? 'JYES' : 'JNO'); ?></td>
                    <td><?php echo NoticiaenviadaModel::quando((string) $item->criada_em); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php echo ColunasDaTabela::padrao('centro-noticiasenviadas'); ?>
<?php endif; ?>
<?php echo OpcoesDaTela::painel('noticias'); ?>
