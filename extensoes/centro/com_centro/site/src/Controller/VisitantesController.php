<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\CorrigirVisitantes;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\ListaDeVisitantes;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Model\VisitantesModel;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * "Corrigir visitantes" (RN-100, tela 4 do mockup da fase 4): número e código abrem a lista na sessão; com login,
 * o dono do pedido entra direto. Salvar troca só a lista de visitantes, com o token CSRF do Joomla.
 */
final class VisitantesController extends BaseController
{
    public function abrir(): void
    {
        $this->checkToken();
        $numero = $this->input->post->getInt('numero', 0);
        $resultado = $this->corrigir()->abrirComCodigo($numero, $this->input->post->getString('codigo', ''));
        if ($resultado === CorrigirVisitantes::LIBERADO) {
            $this->aplicacao()->setUserState(VisitantesModel::ESTADO_LIBERADO, $numero);
            $this->setRedirect($this->endereco($numero));

            return;
        }
        $this->setRedirect(
            Route::_('index.php?option=com_centro&view=visitantes', false),
            Text::_('COM_CENTRO_CORRIGIR_' . strtoupper($resultado)),
            'warning'
        );
    }

    public function salvar(): void
    {
        $this->checkToken();
        $numero = $this->input->post->getInt('numero', 0);
        if (!$this->modelo()->podeCorrigir($numero)) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $bruto = $this->input->post->get('jform', [], 'array');
        $dados = [
            'visitantes' => is_array($bruto['visitantes'] ?? null) ? array_values($bruto['visitantes']) : [],
            'visitantes_ciente' => (string) ($bruto['visitantes_ciente'] ?? ''),
        ];
        $lista = ListaDeVisitantes::doFormulario($dados);
        $erros = $lista->erros();
        if ($erros !== []) {
            // ADR 0007: o CPF não volta pela sessão; vazio, a correção mantém o já gravado.
            foreach (array_keys($dados['visitantes']) as $cartao) {
                unset($dados['visitantes'][$cartao]['cpf']);
            }
            $voltar = ['dados' => $dados, 'erros' => $erros];
            $this->aplicacao()->setUserState(VisitantesModel::ESTADO_FORMULARIO, $voltar);
            $this->setRedirect($this->endereco($numero), Text::_('COM_CENTRO_PEDIDO_REVISE'), 'error');

            return;
        }
        $this->corrigir()->salvar($numero, $lista);
        $this->setRedirect($this->endereco($numero), Text::_('COM_CENTRO_CORRIGIR_SALVO'));
    }

    private function corrigir(): CorrigirVisitantes
    {
        return CentroComponent::instancia()->visitantes()->corrigir();
    }

    private function modelo(): VisitantesModel
    {
        $modelo = $this->getModel('Visitantes', 'Site');
        if (!$modelo instanceof VisitantesModel) {
            throw new RuntimeException('Modelo dos visitantes ausente.');
        }

        return $modelo;
    }

    private function endereco(int $numero): string
    {
        return Route::_('index.php?option=com_centro&view=visitantes&numero=' . $numero, false);
    }

    private function aplicacao(): CMSApplication
    {
        if (!$this->app instanceof CMSApplication) {
            throw new RuntimeException('Só no site.');
        }

        return $this->app;
    }
}
