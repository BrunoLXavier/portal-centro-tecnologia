<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Formularios;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\RegistroDeCatalogos;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Ajuste;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Catalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TextoAjustado;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Helper\TextosDoFormulario;
use Firjan\Component\Centro\Administrator\Helper\OpcoesDaTela;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** Tela 1 do mockup da configuração (RF-63): um formulário por linha e os blocos comuns num grupo à parte. */
final class HtmlView extends BaseHtmlView
{
    /** @var list<array{chave: string, titulo: string, campos: int, mudados: int, ultima: string, nota: string}> */
    public array $formularios = [];

    /** @var list<array{chave: string, titulo: string, campos: int, mudados: int, ultima: string, nota: string}> */
    public array $comuns = [];

    public function display($tpl = null): void
    {
        Factory::getApplication()->getLanguage()->load('com_centro', JPATH_SITE . '/components/com_centro');
        $composicao = CentroComponent::instancia()->formularios();
        $registro = $composicao->registro();
        $ajustes = $composicao->ajustes();
        $textos = $composicao->textos();
        foreach ($registro->todos() as $catalogo) {
            $comum = RegistroDeCatalogos::ehComum($catalogo->chave);
            $linha = [
                'chave' => $catalogo->chave,
                'titulo' => Text::_($catalogo->titulo),
                'campos' => self::campos($catalogo),
                'mudados' => count($ajustes->doFormulario($catalogo->chave))
                    + count($textos->doFormulario($catalogo->chave)),
                'ultima' => TextosDoFormulario::ultimaMudanca(self::maisRecente(
                    $ajustes->ultimaMudanca($catalogo->chave),
                    $textos->ultimaMudanca($catalogo->chave)
                )),
                'nota' => $comum ? TextosDoFormulario::ondeSeUsa($catalogo->chave, $registro) : self::nota($catalogo),
            ];
            if ($comum) {
                $this->comuns[] = $linha;
            } else {
                $this->formularios[] = $linha;
            }
        }
        ToolbarHelper::title(Text::_('COM_CENTRO_FORMULARIOS'));
        OpcoesDaTela::botao();
        parent::display($tpl);
    }

    /** Quem mudou por último, nos campos ou nos textos (RF-67). */
    private static function maisRecente(?Ajuste $ajuste, ?TextoAjustado $texto): Ajuste|TextoAjustado|null
    {
        if ($ajuste === null || $texto === null) {
            return $ajuste ?? $texto;
        }

        return $texto->alteradoEm > $ajuste->alteradoEm ? $texto : $ajuste;
    }

    /** Os campos do próprio formulário, sem os dos blocos comuns, que têm linha própria. */
    private static function campos(Catalogo $catalogo): int
    {
        return array_sum(array_map(static fn ($bloco) => count($bloco->campos), $catalogo->blocos));
    }

    /** O pedido administrativo agrupa os campos por tipo (tela 1). */
    private static function nota(Catalogo $catalogo): string
    {
        return $catalogo->chave === 'administrativo'
            ? Text::_('COM_CENTRO_FORMULARIOS_NOTA_ADMINISTRATIVO')
            : '';
    }
}
