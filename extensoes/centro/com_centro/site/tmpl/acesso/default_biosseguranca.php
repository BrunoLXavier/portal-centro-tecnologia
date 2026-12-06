<?php

/**
 * "Biossegurança" do Pedir acesso (tela 4 do mockup da fase 3): abre só com área restrita que pede (RN-89), pelo
 * script de default_acessos.php; fechada, os campos não vão no envio.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Acesso\RegraDoDeAcordo;
use Firjan\Component\Centro\Site\Helper\CartaoDeArquivo;
use Firjan\Component\Centro\Site\Helper\ModeloDoCampo;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Acesso\HtmlView $this */

$desenho = $this->desenho;
$erro = fn (string $nome): string => isset($this->erros[$nome])
    ? '<div class="invalid-feedback d-block" id="erro-' . $nome . '">' . $this->escape($this->erros[$nome]) . '</div>'
    : '';
$escolhida = is_string($this->dados['area_restrita_id'] ?? null) ? $this->dados['area_restrita_id'] : '';
$escolhidaPede = $this->marcas?->pedeBiosseguranca((int) $escolhida) === true;
$aceitos = '.' . implode(',.', RegraDoDeAcordo::TIPOS) . ',' . implode(',', array_keys(RegraDoDeAcordo::TIPOS));
$treinamento = is_string($this->dados['treinamento'] ?? null) ? $this->dados['treinamento'] : '';
$limites = $desenho->limites('de_acordo');
$rotulo = fn (string $nome, string $chave): string => '<label for="jform_' . $nome . '">'
    . $desenho->rotulo($nome, $chave) . ($desenho->obrigatorio($nome, true) ? ' *' : '') . '</label>';
$deAcordo = fn (): string => $rotulo('de_acordo', 'COM_CENTRO_SITE_ACESSO_DE_ACORDO')
    . ModeloDoCampo::faixa('acesso', 'biosseguranca.de_acordo')
    . '<input class="form-control" type="file" id="jform_de_acordo" name="jform[de_acordo][]" multiple '
    . $desenho->atributos('de_acordo', 'required') . ' accept="' . $this->escape($aceitos)
    . '" aria-describedby="de_acordo-dica"><div class="form-text" id="de_acordo-dica">'
    . $desenho->ajuda('de_acordo', 'COM_CENTRO_SITE_ACESSO_DE_ACORDO_DICA') . '</div>'
    . $erro('de_acordo');
$maximoDoDeAcordo = $limites?->arquivos ?? RegraDoDeAcordo::MAXIMO_DE_ARQUIVOS;
$megabytesDoDeAcordo = $limites?->megabytes ?? intdiv(RegraDoDeAcordo::MAXIMO_DE_BYTES, RegraDoDeAcordo::MEGABYTE);
?>
<div class="centro-pedido__revela" data-biosseguranca<?php echo $escolhidaPede ? '' : ' hidden'; ?>>
    <h2><?php echo $desenho->tituloDoBloco('biosseguranca', Text::_('COM_CENTRO_SITE_ACESSO_BIOSSEGURANCA')); ?></h2>
    <?php echo $desenho->introducaoDoBloco('biosseguranca') . '<p class="form-text">'
        . Text::_('COM_CENTRO_SITE_ACESSO_BIOSSEGURANCA_DICA') . '</p>'; ?>
    <?php echo $desenho->campos('biosseguranca', [
        'treinamento' => fn (): string => '<div class="control-group">'
            . $rotulo('treinamento', 'COM_CENTRO_SITE_ACESSO_TREINAMENTO')
            . '<input type="date" class="form-control' . (isset($this->erros['treinamento']) ? ' is-invalid' : '')
            . '" id="jform_treinamento" name="jform[treinamento]" ' . $desenho->atributos('treinamento', 'required')
            . ' value="' . $this->escape($treinamento) . '">' . $erro('treinamento') . '</div>',
        'de_acordo' => fn (): string => CartaoDeArquivo::envolver($deAcordo(), $maximoDoDeAcordo, $megabytesDoDeAcordo),
    ]); ?>
</div>
