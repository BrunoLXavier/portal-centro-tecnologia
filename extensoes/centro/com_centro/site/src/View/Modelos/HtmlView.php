<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\View\Modelos;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedidoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\ModeloDeDocumento;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

/**
 * RN-160, tela 3 do mockup: os modelos publicados, agrupados pelo formulário e, no Pedido administrativo, pelo tipo.
 * Só baixa: preencher no site acontece dentro do formulário, porque o PDF entra no pedido.
 */
final class HtmlView extends BaseHtmlView
{
    /** @var array<string, list<array{modelo: ModeloDeDocumento, campo: string, formulario: string}>> por grupo */
    public array $grupos = [];

    public function display($tpl = null): void
    {
        $modelos = CentroComponent::instancia()->modelos();
        $publicados = [];
        foreach ($modelos->repositorio()->todos() as $modelo) {
            if ($modelo->publicado) {
                $publicados[$modelo->formulario . '|' . $modelo->campo] = $modelo;
            }
        }
        // Na ordem dos formulários e dos blocos, como no painel.
        foreach ($modelos->campos()->todos() as $campo) {
            $modelo = $publicados[$campo->formulario . '|' . $campo->campo] ?? null;
            if ($modelo === null) {
                continue;
            }
            $grupo = Text::_($campo->rotuloDoFormulario) . ($campo->formulario === PedidoAdministrativo::CHAVE
                ? ' › ' . Text::_($campo->rotuloDoBloco) : '');
            $this->grupos[$grupo][] = [
                'modelo' => $modelo,
                'campo' => Text::_($campo->rotuloDoCampo),
                'formulario' => $campo->formulario,
            ];
        }
        $this->getDocument()->setTitle(Text::_('COM_CENTRO_SITE_MODELOS_TITULO'));
        parent::display($tpl);
    }
}
