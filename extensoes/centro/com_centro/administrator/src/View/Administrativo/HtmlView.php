<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Administrativo;

use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\AnexoGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\EnviarOQueFalta;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedidoAdministrativo;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Helper\NavegacaoDaFicha;
use Firjan\Component\Centro\Administrator\Helper\NomesDaFicha;
use Firjan\Component\Centro\Administrator\Helper\RespostasDaFicha;
use Firjan\Component\Centro\Administrator\Model\AdministrativoModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/**
 * RF-60 e RN-110 (tela 10 do mockup da fase 5): um pedido administrativo, com o Solicitante, as respostas do caminho,
 * os anexos e a mudança de estado. Financeiro e Administração veem tudo, dados sensíveis inclusive (9B).
 */
final class HtmlView extends BaseHtmlView
{
    public object $item;

    /** @var list<list<array{string, string, bool}>> RN-168: as respostas do tipo e as de entrega e dados contábeis */
    public array $respostas = [];

    /** @var list<object> as correções enviadas, para a linha do tempo */
    public array $correcoes = [];

    /** @var list<AnexoGuardado> */
    public array $anexos = [];

    public NomesDaFicha $nomes;

    /** @var array<string, string> RN-147: o nome do documento, em HTML, por campo de anexo */
    public array $documentos = [];

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof AdministrativoModel) {
            throw new \RuntimeException('Modelo do pedido administrativo ausente.');
        }
        $numero = Factory::getApplication()->getInput()->getInt('id', 0);
        $item = $modelo->item($numero);
        if ($item === null) {
            throw new \RuntimeException(Text::_('COM_CENTRO_ADMINISTRATIVO_NAO_ENCONTRADO'), 404);
        }
        $modelo->marcarAberto($numero);
        // Os rótulos das respostas são os do formulário do site.
        Factory::getApplication()->getLanguage()->load('com_centro', JPATH_SITE . '/components/com_centro');
        $centro = CentroComponent::instancia();
        $guarda = $centro->administrativo()->guarda();
        $this->item = $item;
        $this->nomes = NomesDaFicha::de(PedidoAdministrativo::CHAVE);
        $this->respostas = (new RespostasDaFicha($guarda->opcoes, $guarda->cifra))->emGrupos(
            (string) $item->respostas,
            [$this->nomes->bloco((string) $item->tipo), $this->nomes->bloco(PedidoAdministrativo::ENTREGA)]
        );
        $this->anexos = $guarda->arquivos->doPedido($numero);
        $this->correcoes = $modelo->correcoes($numero);
        // RN-147: cada arquivo com o nome do documento; os enviados na correção, com o nome do campo da correção.
        $doTipo = $this->nomes->bloco((string) $item->tipo);
        foreach ($this->anexos as $anexo) {
            $this->documentos[$anexo->campo] ??= $anexo->campo === EnviarOQueFalta::CAMPO
                ? Text::_('COM_CENTRO_ADMINISTRATIVO_ARQUIVOS_DA_CORRECAO')
                : ($doTipo->nomePelaChave($anexo->campo, PedidoAdministrativo::ANEXOS_ANTIGOS[$anexo->campo] ?? '')
                    ?: htmlspecialchars($anexo->campo));
        }
        ToolbarHelper::title(Text::sprintf(
            'COM_CENTRO_ADMINISTRATIVO_NUMERO',
            $numero,
            Text::_('COM_CENTRO_ADM_TIPO_' . strtoupper((string) $item->tipo))
        ));
        NavegacaoDaFicha::barra('administrativos', 'administrativo', $numero);
        parent::display($tpl);
    }
}
