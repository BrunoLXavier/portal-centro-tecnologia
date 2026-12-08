<?php

/**
 * Página Início do painel (RN-163): "Esperando a administração" com os atalhos, à esquerda, e "Hoje no prédio", à
 * direita (abaixo, nas telas estreitas).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\Subtitulo;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Inicio\HtmlView $this */

$destaques = ['visitas' => 'COM_CENTRO_INICIO_CONFLITOS', 'manutencoes' => 'COM_CENTRO_INICIO_URGENTES'];
?>
<?php echo Subtitulo::de(Text::_('COM_CENTRO_INICIO_SUB')); ?>
<div class="centro-inicio">
    <?php if ($this->pendencias !== [] || $this->atalhos !== []) : ?>
    <section aria-labelledby="centro-esperando">
        <h2 id="centro-esperando" class="h4"><?php echo Text::_('COM_CENTRO_INICIO_ESPERANDO'); ?></h2>
        <?php if ($this->pendencias !== []) : ?>
        <ul class="centro-fila card">
            <?php foreach ($this->pendencias as $tipo => $pendencia) : ?>
            <li>
                <span>
                    <strong><?php echo Text::_('COM_CENTRO_INICIO_TIPO_' . strtoupper($tipo)); ?></strong>
                    <small><?php echo $this->idade($pendencia); ?>
                        <?php if ($pendencia->destaque > 0 && isset($destaques[$tipo])) : ?>
                            <?php echo Text::plural($destaques[$tipo], $pendencia->destaque); ?>
                        <?php endif; ?></small>
                </span>
                <span class="centro-fila__n<?php echo $pendencia->quantidade === 0 ? ' centro-fila__n--zero' : ''; ?>">
                    <?php echo $pendencia->quantidade; ?></span>
                <a class="btn btn-sm btn-outline-primary"
                    href="<?php echo Route::_('index.php?option=com_centro&view=' . $tipo); ?>"
                    aria-label="<?php echo $this->escape(Text::sprintf(
                        'COM_CENTRO_INICIO_ABRIR_TIPO',
                        Text::_('COM_CENTRO_INICIO_TIPO_' . strtoupper($tipo))
                    )); ?>"><?php echo Text::_('COM_CENTRO_INICIO_ABRIR'); ?></a>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <?php if ($this->atalhos !== []) : ?>
        <p class="centro-atalhos">
            <?php foreach ($this->atalhos as [$texto, $endereco, $principal]) : ?>
            <a class="btn <?php echo $principal ? 'btn-primary' : 'btn-outline-primary'; ?>"
                href="<?php echo Route::_($endereco); ?>"><?php echo Text::_($texto); ?></a>
            <?php endforeach; ?>
        </p>
        <?php endif; ?>
    </section>
    <?php endif; ?>
    <?php if ($this->mostraHoje) : ?>
    <section aria-labelledby="centro-hoje">
        <h2 id="centro-hoje" class="h4"><?php echo Text::sprintf('COM_CENTRO_INICIO_HOJE', $this->diaDeHoje); ?></h2>
        <ul class="centro-hoje card">
            <?php foreach ($this->hoje as $item) :
                $hora = $item->continua ? Text::_('COM_CENTRO_INICIO_CONTINUA') : $item->inicio->format('H:i');
                $estado = (string) $item->estado;
                [$titulo, $detalhe] = $item->avulso()
                    ? [
                        Text::sprintf('COM_CENTRO_INICIO_AVULSO', $item->titulo),
                        Text::sprintf('COM_CENTRO_INICIO_PONTO_FOCAL', $item->pontoFocal),
                    ]
                    : [$item->titulo, $item->sala];
                ?>
            <li>
                <time><?php echo $hora; ?></time>
                <span>
                    <strong><?php echo $this->escape($titulo); ?></strong>
                    <small><?php echo $this->escape($detalhe); ?>
                        <?php if (!$item->avulso()) : ?>
                            <?php echo $item->visitantes > 0
                                ? Text::plural('COM_CENTRO_INICIO_VISITANTES', $item->visitantes) : ''; ?>
                        <span class="centro-marcador centro-marcador--<?php echo $this->escape($estado); ?>">
                            <?php echo Text::_('COM_CENTRO_ESTADO_' . strtoupper($estado)); ?></span>
                        <?php endif; ?></small>
                </span>
            </li>
            <?php endforeach; ?>
            <?php if ($this->hoje === []) : ?>
            <li class="centro-hoje__vazio"><?php echo Text::_('COM_CENTRO_INICIO_HOJE_VAZIO'); ?></li>
            <?php endif; ?>
        </ul>
        <p class="form-text"><?php echo Text::_('COM_CENTRO_INICIO_HOJE_AJUDA'); ?></p>
    </section>
    <?php endif; ?>
</div>
