<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\ListaDeVisitantes;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\CamposDoFormulario;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PeriodoDoFormulario;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Visitas\ChaveDoEnvio;
use Firjan\Component\Centro\Site\Model\PedidoModel;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/** O que os envios de visita e de evento dividem: quem envia, de onde (RN-23) e a volta ao formulário. */
trait ComEnvioPeloSite
{
    /**
     * Os campos do formulário filtrados, com início e fim em aaaa-mm-dd hh:mm: o calendário lê dd/mm/aaaa como
     * mês/dia na volta ao formulário.
     *
     * @return array<string, mixed>
     */
    private function dadosDoFormulario(PedidoModel $modelo): array
    {
        $bruto = $this->input->post->get('jform', [], 'array');
        $dados = PeriodoDoFormulario::juntar($modelo->filtrar(is_array($bruto) ? $bruto : []));
        foreach (['inicio_em', 'fim_em'] as $campo) {
            $dados[$campo] = CamposDoFormulario::instante(trim((string) ($dados[$campo] ?? '')));
        }
        // RN-98: os cartões de visitantes não estão no formulário do Joomla, que os descartaria no filtro.
        $dados['visitantes'] = is_array($bruto['visitantes'] ?? null) ? array_values($bruto['visitantes']) : [];
        $dados['visitantes_ciente'] = (string) ($bruto['visitantes_ciente'] ?? '');

        return $modelo->semDesligados($dados);
    }

    /**
     * RN-98, RN-100: grava os visitantes do pedido já registrado e, sem login, cria o código de correção. Devolve
     * o número e o código para a confirmação; o envio descartado pela armadilha (sem número) não grava nada.
     *
     * @param array<string, mixed> $dados
     * @return array{numero: int, codigo: string}
     */
    private function guardarVisitantes(?int $numero, array $dados, bool $comConta): array
    {
        if ($numero === null) {
            return ['numero' => 0, 'codigo' => ''];
        }
        $visitantes = CentroComponent::instancia()->visitantes();
        $codigo = $visitantes->guardar()->executar(
            $numero,
            ListaDeVisitantes::doFormulario($dados),
            !$comConta,
            $visitantes->relogio()->agora()
        );

        return ['numero' => $numero, 'codigo' => (string) $codigo];
    }

    /**
     * Guarda o que a pessoa digitou, para a tela voltar preenchida, com os erros ou o aviso de conflito.
     *
     * @param array<string, mixed> $dados
     * @param array{erros: array<string, string>, conflitos?: list<array<string, string>>} $retorno
     */
    private function voltarAoFormulario(PedidoModel $modelo, array $dados, array $retorno): void
    {
        unset($dados[PedidoDeVisita::ARMADILHA], $dados['enviar_mesmo_assim']);
        // ADR 0007: o CPF dos visitantes não volta pela sessão; a pessoa digita de novo.
        foreach (array_keys((array) ($dados['visitantes'] ?? [])) as $cartao) {
            unset($dados['visitantes'][$cartao]['cpf']);
        }
        $this->aplicacao()->setUserState($modelo::ESTADO_FORMULARIO, ['dados' => $dados] + $retorno);
        if ($retorno['erros'] !== []) {
            $this->app->enqueueMessage(Text::_('COM_CENTRO_PEDIDO_REVISE'), 'error');
        }
        $this->setRedirect(Route::_('index.php?option=com_centro&view=' . $modelo::FORMULARIO, false));
    }

    /**
     * A confirmação vale uma vez (tela 5).
     *
     * @param array<string, string|bool> $resumo
     */
    private function irParaAConfirmacao(PedidoModel $modelo, array $resumo): void
    {
        $this->aplicacao()->setUserState($modelo::ESTADO_FORMULARIO, null);
        $this->aplicacao()->setUserState($modelo::ESTADO_ENVIADO, $resumo);
        $this->setRedirect(
            Route::_('index.php?option=com_centro&view=' . $modelo::FORMULARIO . '&layout=enviado', false)
        );
    }

    private function aplicacao(): CMSApplication
    {
        if (!$this->app instanceof CMSApplication) {
            throw new RuntimeException('O pedido só vale no site.');
        }

        return $this->app;
    }

    private function conta(PedidoModel $modelo): ?Conta
    {
        $usuario = $this->app->getIdentity();
        if ($usuario === null || $usuario->guest) {
            return null;
        }

        return new Conta((int) $usuario->id, $modelo->nomeDoCargo((int) $usuario->id));
    }

    /** Ponto de atenção 4: IP somado ao cookie do navegador, embaralhados com o segredo do site. */
    private function chaveDoEnvio(): string
    {
        return ChaveDoEnvio::calcular(
            $this->input->server->getString('REMOTE_ADDR', ''),
            $this->input->cookie->getString(ChaveDoEnvio::COOKIE, ''),
            (string) $this->app->get('secret')
        );
    }
}
