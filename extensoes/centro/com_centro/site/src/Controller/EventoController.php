<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\EnvioDoPedido;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeEvento;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\FimDoPedido;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Visitas\DocumentoEnviado;
use Firjan\Component\Centro\Site\Model\EventoModel;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use RuntimeException;

\defined('_JEXEC') or die;

/** "Pedir evento" (RN-27): recebe o pedido e os documentos (RN-49), com o token CSRF do Joomla. */
final class EventoController extends BaseController
{
    use ComEnvioPeloSite;
    use ComDocumentosGerados;

    private const CAMPO_DO_MODELO = 'o_evento.documentos';

    public function enviar(): void
    {
        $this->checkToken();
        $modelo = $this->getModel('Evento', 'Site');
        if (!$modelo instanceof EventoModel) {
            throw new RuntimeException('Modelo do evento ausente.');
        }
        $dados = $this->dadosDoFormulario($modelo);
        $arquivos = (array) $this->input->files->get('jform', [], 'raw');
        $documentos = DocumentoEnviado::doCampo((array) ($arquivos['documentos'] ?? []));
        $gerados = $this->documentosGerados(FimDoPedido::EVENTO);
        $erros = $modelo->errosDoFormulario($dados);
        if ($erros !== []) {
            $this->devolverGerados(FimDoPedido::EVENTO, $gerados);
            $this->voltarAoFormulario($modelo, $dados, ['erros' => self::comAvisoDosAnexos($erros, $documentos)]);

            return;
        }
        $pedido = new PedidoDeEvento($dados);
        $resultado = CentroComponent::instancia()->pedirEvento()->executar(
            $pedido,
            self::comGerados($documentos, $gerados, self::CAMPO_DO_MODELO),
            $this->conta($modelo),
            new EnvioDoPedido($this->chaveDoEnvio(), (int) ($dados['enviar_mesmo_assim'] ?? 0) === 1)
        );
        if ($resultado->foiEnviado()) {
            $this->prenderGerados(FimDoPedido::EVENTO, $gerados, (int) $resultado->id, $this->conta($modelo)?->id);
            $visitantes = $this->guardarVisitantes($resultado->id, $dados, $this->conta($modelo) !== null);
            $this->irParaAConfirmacao($modelo, $modelo->resumoDoEvento($pedido, $resultado) + $visitantes);

            return;
        }
        if ($resultado->foiBloqueado()) {
            $this->app->enqueueMessage(Text::_('COM_CENTRO_PEDIDO_BLOQUEADO'), 'warning');
        }
        $this->devolverGerados(FimDoPedido::EVENTO, $gerados);
        $this->voltarAoFormulario($modelo, $dados, [
            'erros' => self::comAvisoDosAnexos($resultado->erros, $documentos),
            'conflitos' => $modelo->conflitosParaATela($resultado->conflitos),
        ]);
    }

    /**
     * O navegador não devolve os arquivos à página: quem tinha escolhido documentos é avisado de escolher de novo.
     *
     * @param array<string, string> $erros
     * @param list<DocumentoEnviado> $documentos
     * @return array<string, string>
     */
    private static function comAvisoDosAnexos(array $erros, array $documentos): array
    {
        $escolheu = array_filter($documentos, static fn (DocumentoEnviado $documento): bool => $documento->enviada());

        return $escolheu === [] ? $erros : $erros + ['documentos' => Text::_('COM_CENTRO_EVENTO_ESCOLHA_DE_NOVO')];
    }
}
