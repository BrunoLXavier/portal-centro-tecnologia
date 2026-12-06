<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Formulario;

use Firjan\Component\Centro\Administrator\Controller\FormularioController;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\BlocoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoEfetivo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConfiguracaoEfetiva;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TetoDoServidor;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TextoAjustado;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TextoDoCatalogo;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Uri\Uri;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Telas 2 e 3 do mockup da configuração (RF-63, RN-114 a RN-118): os blocos do formulário na ordem efetiva, com
 * aparece, obrigatório e limite de cada campo, e o diálogo de editar. Nada vale no site antes de Salvar.
 */
final class HtmlView extends BaseHtmlView
{
    public ConfiguracaoEfetiva $configuracao;

    public TetoDoServidor $teto;

    /** @var array<string, string> as mensagens do último Salvar recusado, por "bloco" ou "bloco.campo" */
    public array $erros = [];

    /** @var array<string, TextoAjustado> os textos que a administração mudou, pela chave (RN-121) */
    public array $textosMudados = [];

    /** @var list<TextoDoCatalogo> os textos que o leiaute default_textos desenha */
    public array $textosDaSecao = [];

    /** O bloco e os campos que o leiaute default_bloco desenha. */
    public BlocoDoCatalogo $bloco;

    /** @var list<CampoEfetivo> */
    public array $campos = [];

    /** O campo que o leiaute default_campo desenha. */
    public CampoEfetivo $campo;

    /** A ordem que o bloco e o campo de cima desenhados mandam: o lugar que ocupam na tela (ver vagas()). */
    public int $ordemDoBloco = 0;

    public int $ordemDoCampo = 0;

    public function display($tpl = null): void
    {
        $aplicacao = Factory::getApplication();
        if (!$aplicacao instanceof CMSApplication) {
            throw new RuntimeException('Só no painel.');
        }
        $aplicacao->getLanguage()->load('com_centro', JPATH_SITE . '/components/com_centro');
        $composicao = CentroComponent::instancia()->formularios();
        $chave = $aplicacao->getInput()->getCmd('formulario', '');
        $configuracao = ($composicao->consultar())($chave);
        if ($configuracao === null) {
            throw new RuntimeException(Text::_('COM_CENTRO_FORMULARIOS_DESCONHECIDO'), 404);
        }
        $this->configuracao = $configuracao;
        $this->teto = $composicao->teto()->ler();
        foreach ($composicao->textos()->doFormulario($chave) as $texto) {
            $this->textosMudados[$texto->chave] = $texto;
        }
        $erros = $aplicacao->getUserState(FormularioController::ERROS, []);
        $this->erros = is_array($erros) ? $erros : [];
        $aplicacao->setUserState(FormularioController::ERROS, null);
        $this->barra();
        parent::display($tpl);
    }

    /**
     * A ordem de cada lugar da tela é a posição no catálogo de quem o ocupa sem ajuste: as posições dos itens, em
     * ordem crescente. Quem está no próprio lugar não vira ajuste ao salvar, e o script troca só os valores.
     *
     * @param list<int> $posicoes as posições no catálogo, na ordem da tela
     * @return list<int>
     */
    public static function vagas(array $posicoes): array
    {
        sort($posicoes);

        return $posicoes;
    }

    /**
     * Os blocos na ordem da tela (RN-116): o primeiro, os livres e o último, cada um com a ordem que manda.
     *
     * @return list<array{BlocoDoCatalogo, list<CampoEfetivo>, int}>
     */
    public function blocosNaTela(): array
    {
        $porPosicao = ['primeiro' => [], 'livre' => [], 'ultimo' => []];
        foreach ($this->configuracao->blocos() as [$bloco, $campos]) {
            $porPosicao[$bloco->posicao->value][] = [$bloco, $campos, 0];
        }
        $livres = $porPosicao['livre'];
        $vagas = self::vagas(array_map(fn (array $grupo): int => $this->indiceDoBloco($grupo[0]), $livres));
        foreach ($vagas as $lugar => $ordem) {
            $porPosicao['livre'][$lugar][2] = $ordem;
        }

        return array_merge($porPosicao['primeiro'], $porPosicao['livre'], $porPosicao['ultimo']);
    }

    /**
     * Os textos do catálogo (RF-67): os da página e, por e-mail de aviso, o assunto e o texto.
     *
     * @return array{list<TextoDoCatalogo>, array<string, list<TextoDoCatalogo>>}
     */
    public function textosSeparados(): array
    {
        $daPagina = [];
        $porEmail = [];
        foreach ($this->configuracao->catalogo->textos as $texto) {
            if ($texto->email === null) {
                $daPagina[] = $texto;
            } else {
                $porEmail[$texto->email][] = $texto;
            }
        }

        return [$daPagina, $porEmail];
    }

    /** A posição do bloco no catálogo, que é a ordem dele quando ninguém o moveu. */
    public function indiceDoBloco(BlocoDoCatalogo $bloco): int
    {
        return (int) array_search($bloco, $this->configuracao->catalogo->blocos, true);
    }

    /** A posição do campo no bloco do catálogo, que é a ordem dele quando ninguém o moveu. */
    public function indiceDoCampo(CampoEfetivo $campo): int
    {
        return (int) array_search($campo->catalogo, $this->bloco->campos, true);
    }

    /** Campo de cima: o que abre um grupo e se move com os dependentes que o seguem (RN-117). */
    public function deCima(CampoEfetivo $campo): bool
    {
        $pai = $campo->catalogo->pai;

        return $pai === null || $this->bloco->campo($pai) === null;
    }

    private function barra(): void
    {
        $catalogo = $this->configuracao->catalogo;
        ToolbarHelper::title(Text::sprintf('COM_CENTRO_FORMULARIOS_TITULO', Text::_($catalogo->titulo)));
        ToolbarHelper::apply('formulario.salvar', 'JAPPLY');
        ToolbarHelper::save('formulario.salvarEFechar', 'JSAVE');
        ToolbarHelper::link('index.php?option=com_centro&view=formularios', 'JTOOLBAR_CLOSE', 'cancel');
        if ($catalogo->paginaNoSite !== null) {
            ToolbarHelper::link(Uri::root() . $catalogo->paginaNoSite, 'COM_CENTRO_FORMULARIOS_VER_NO_SITE', 'eye');
        }
    }
}
