<?php

/** Tela 31: uma notícia enviada, com "Transformar em notícia" e "Descartar" (RN-30, RN-39). */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Infra\Noticias\RepositorioDeNoticiasEnviadasJoomla as Enviadas;
use Firjan\Component\Centro\Administrator\Helper\NomesDaFicha;
use Firjan\Component\Centro\Administrator\Model\NoticiaenviadaModel;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Noticiaenviada\HtmlView $this */

$item = $this->item;
$recebida = $item->estado === Enviadas::RECEBIDA;
$acao = Route::_('index.php?option=com_centro&id=' . (int) $item->id);
$editarArtigo = 'index.php?option=com_content&task=article.edit&id=';
$conta = Text::_((int) $item->conta_id > 0 ? 'COM_CENTRO_NOTICIA_COM_CONTA' : 'COM_CENTRO_NOTICIA_SEM_CONTA');
$autorizacao = ['sem-pessoas' => 'COM_CENTRO_NOTICIA_SEM_PESSOAS', 'autorizada' => 'COM_CENTRO_NOTICIA_AUTORIZADA'];
// RN-119: o nome atual de cada campo; o desligado que o envio preencheu vem com a marca.
$linhas = [
    'solicitante' => ['COM_CENTRO_SOLICITANTE', $this->escape(implode(', ', array_filter([
        $item->nome,
        (string) $item->unidade,
        (string) $item->cargo,
        $item->email,
        (string) $item->telefone,
    ])) . ' (' . $conta . ')')],
    'sobre' => ['COM_CENTRO_ENVIADA_SOBRE', Text::_('COM_CENTRO_ENVIADA_SOBRE_' . strtoupper((string) $item->sobre))],
    'titulo' => ['COM_CENTRO_NOTICIA_TITULO_COLUNA', $this->escape($item->titulo)],
    'texto' => ['COM_CENTRO_NOTICIA_TEXTO', nl2br($this->escape($item->texto))],
    'categoria_id' => ['COM_CENTRO_NOTICIA_CATEGORIA_SUGERIDA', $this->escape((string) $item->categoria)],
    'edicao' => ['COM_CENTRO_NOTICIA_EDICAO_COLUNA', $this->escape((string) ($item->edicao ?? ''))],
    'secao' => ['COM_CENTRO_NOTICIA_SECAO_COLUNA', $this->escape((string) ($item->secao ?? ''))],
    'botao_texto' => ['COM_CENTRO_NOTICIA_BOTAO_COLUNA', $this->escape(
        implode(', ', array_filter([(string) $item->botao_texto, (string) $item->botao_endereco]))
    )],
];
// RN-53: a atividade fora do prédio, com o rótulo do nome pelo tipo.
$atividade = $this->atividade;
if ($atividade !== null) {
    $evento = $atividade->tipo === 'evento';
    $linhas += [
        'atividade_tipo' => ['COM_CENTRO_ENVIADA_ATIVIDADE_TIPO', Text::_(
            $evento ? 'COM_CENTRO_ENVIADA_ATIVIDADE_EVENTO' : 'COM_CENTRO_ENVIADA_ATIVIDADE_VISITA'
        )],
        'atividade_data' => [
            'COM_CENTRO_ENVIADA_ATIVIDADE_DATA',
            HTMLHelper::_('date', $atividade->data . ' 12:00', 'd/m/Y', 'UTC'),
        ],
        'atividade_nome' => [
            $evento ? 'COM_CENTRO_ENVIADA_ATIVIDADE_EVENTO_NOME' : 'COM_CENTRO_ENVIADA_ATIVIDADE_INSTITUICAO',
            $this->escape($atividade->nome),
        ],
        'atividade_formato_id' => [
            'COM_CENTRO_ENVIADA_ATIVIDADE_FORMATO',
            $this->escape((string) $atividade->formato),
        ],
        'atividade_participacao_id' => [
            'COM_CENTRO_ENVIADA_ATIVIDADE_PARTICIPACAO',
            $this->escape((string) $atividade->participacao),
        ],
        'atividade_contatos' => ['COM_CENTRO_ENVIADA_ATIVIDADE_CONTATOS', (string) (int) $atividade->contatos],
        'atividade_empresas' => [
            'COM_CENTRO_ENVIADA_ATIVIDADE_EMPRESAS',
            nl2br($this->escape((string) $atividade->empresas)),
        ],
    ];
}
$nomes = NomesDaFicha::de('noticia');
$linhas = $nomes->linhas($linhas);
$maisFotos = NoticiaenviadaModel::maisFotos($item);
?>
<div class="card mb-3">
    <div class="card-body">
        <dl class="row mb-0">
            <?php foreach ($linhas as $rotulo => $valor) : ?>
                <dt class="col-sm-3"><?php echo $rotulo; ?></dt>
                <dd class="col-sm-9"><?php echo $valor === '' ? '—' : $valor; ?></dd>
            <?php endforeach; ?>
            <dt class="col-sm-3"><?php echo $nomes->rotulo('fotos', 'COM_CENTRO_NOTICIA_FOTO_COLUNA'); ?></dt>
            <dd class="col-sm-9">
                <?php if ($item->foto === '') : ?>
                    —
                <?php else : ?>
                    <img src="<?php echo Uri::root() . $this->escape($item->foto); ?>" alt="" style="max-width:240px"
                        class="d-block mb-1">
                    "<?php echo $this->escape($item->foto_descricao); ?>";
                    <?php echo Text::_($autorizacao[$item->autorizacao] ?? 'JNONE'); ?>
                <?php endif; ?>
            </dd>
            <dt class="col-sm-3"><?php echo Text::_('COM_CENTRO_NOTICIA_MAIS_FOTOS_COLUNA'); ?></dt>
            <dd class="col-sm-9 d-flex flex-wrap gap-2">
                <?php echo $maisFotos === [] ? '—' : ''; ?>
                <?php foreach ($maisFotos as $foto) : ?>
                    <figure class="mb-0" style="width:120px">
                        <img src="<?php echo Uri::root() . $this->escape($foto['foto']); ?>" alt=""
                            class="d-block w-100">
                        <figcaption class="small"><?php echo $this->escape($foto['descricao']); ?>;
                            <?php echo Text::_($autorizacao[$foto['autorizacao']] ?? 'JNONE'); ?></figcaption>
                    </figure>
                <?php endforeach; ?>
            </dd>
            <?php if (!$recebida) : ?>
                <dt class="col-sm-3"><?php echo Text::_('COM_CENTRO_NOTICIA_SITUACAO'); ?></dt>
                <dd class="col-sm-9"><?php echo Text::_('COM_CENTRO_NOTICIAS_' . strtoupper($item->estado)); ?>
                    <?php if ($item->motivo !== null) : ?>
                        (<?php echo $this->escape($item->motivo); ?>)
                    <?php endif; ?>
                    <?php if ((int) $item->artigo_id > 0) : ?>
                        <?php $artigo = Route::_($editarArtigo . (int) $item->artigo_id); ?>
                        <a href="<?php echo $artigo; ?>"><?php echo Text::_('COM_CENTRO_NOTICIA_ABRIR_ARTIGO'); ?></a>
                    <?php endif; ?>
                </dd>
            <?php endif; ?>
        </dl>
    </div>
</div>
<?php if ($recebida && $this->podeTratar) : ?>
    <div class="d-flex flex-wrap gap-3 align-items-end">
        <form action="<?php echo $acao; ?>" method="post">
            <button type="submit" class="btn btn-primary" name="task" value="noticiaenviada.transformar">
                <?php echo Text::_('COM_CENTRO_NOTICIA_TRANSFORMAR'); ?></button>
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
        <form action="<?php echo $acao; ?>" method="post" class="d-flex gap-2 align-items-end">
            <div>
                <label class="form-label" for="motivo_id"><?php echo Text::_('COM_CENTRO_NOTICIA_MOTIVO'); ?></label>
                <select class="form-select" id="motivo_id" name="motivo_id" required>
                    <option value=""><?php echo Text::_('COM_CENTRO_SELECIONE'); ?></option>
                    <?php foreach ($this->motivos as $motivo) : ?>
                        <option value="<?php echo (int) $motivo->id; ?>">
                            <?php echo $this->escape($motivo->nome); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-outline-danger" name="task" value="noticiaenviada.descartar">
                <?php echo Text::_('COM_CENTRO_NOTICIA_DESCARTAR'); ?></button>
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
    </div>
    <p class="small text-muted mt-2"><?php echo Text::_('COM_CENTRO_NOTICIA_TRANSFORMAR_DICA'); ?></p>
<?php endif; ?>
