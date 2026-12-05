<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\View\Visitantes;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\VisitanteGravado;
use Firjan\Component\Centro\Administrator\Dominio\Pessoas\Cpf;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Model\VisitantesModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * "Corrigir visitantes" (RN-100, tela 4 do mockup da fase 4): sem liberação, o formulário de número e código;
 * liberado, o bloco Visitantes do pedido, com os cartões já gravados e o CPF só nos dois últimos dígitos.
 */
final class HtmlView extends BaseHtmlView
{
    public int $numero = 0;

    public bool $liberado = false;

    /** @var list<array<string, mixed>> os cartões, no formato do bloco do pedido */
    public array $visitantes = [];

    public bool $visitantesCiente = false;

    public bool $cpfDisponivel = false;

    /** @var array<string, string> */
    public array $erros = [];

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof VisitantesModel) {
            throw new RuntimeException('Modelo dos visitantes ausente.');
        }
        $this->numero = Factory::getApplication()->getInput()->getInt('numero', 0);
        $this->liberado = $modelo->podeCorrigir($this->numero);
        if ($this->liberado) {
            $this->prepararLista($modelo);
        }
        $this->getDocument()->setTitle(Text::_('COM_CENTRO_CORRIGIR_TITULO'));
        parent::display($tpl);
    }

    private function prepararLista(VisitantesModel $modelo): void
    {
        $guardado = $modelo->guardado();
        $this->cpfDisponivel = CentroComponent::instancia()->acesso()->guarda()->disponivel();
        if ($guardado !== []) {
            $dados = is_array($guardado['dados'] ?? null) ? $guardado['dados'] : [];
            $this->visitantes = array_values(array_filter((array) ($dados['visitantes'] ?? []), 'is_array'));
            $this->visitantesCiente = (string) ($dados['visitantes_ciente'] ?? '') === '1';
            $this->erros = is_array($guardado['erros'] ?? null) ? $guardado['erros'] : [];

            return;
        }
        $gravados = CentroComponent::instancia()->visitantes()->corrigir()->lista($this->numero);
        $this->visitantes = array_map(self::cartao(...), $gravados);
        $this->visitantesCiente = $gravados !== [];
    }

    /** @return array<string, string> o cartão no formato do bloco; o CPF gravado não volta inteiro (RN-100) */
    private static function cartao(VisitanteGravado $visitante): array
    {
        $primeira = $visitante->primeiraVez;

        return [
            'id' => (string) $visitante->id,
            'nome' => $visitante->nome,
            'email' => $visitante->email,
            'empresa' => $visitante->empresa,
            'cargo' => $visitante->cargo,
            'telefone' => $visitante->telefone,
            'cpf_gravado' => $visitante->cpfFinais === null ? '' : Cpf::mascaraDosFinais($visitante->cpfFinais),
            'primeira_vez' => $primeira === null ? '' : ($primeira ? '1' : '0'),
        ];
    }
}
