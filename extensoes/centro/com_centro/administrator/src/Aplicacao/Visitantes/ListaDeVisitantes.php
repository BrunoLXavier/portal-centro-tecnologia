<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitantes;

/**
 * Os visitantes de um pedido como vêm do formulário (RN-98): a lista pode ficar vazia; com visitantes, a ciência de
 * que os dados servem para liberar a entrada é obrigatória.
 */
final readonly class ListaDeVisitantes
{
    public const MAXIMO = 200;

    /** @param array<int, Visitante> $visitantes pela posição do cartão, para o erro cair no cartão certo */
    public function __construct(public array $visitantes, public bool $ciente)
    {
    }

    /** @param array<string, mixed> $dados com "visitantes" (lista de cartões) e "visitantes_ciente" */
    public static function doFormulario(array $dados): self
    {
        $cartoes = is_array($dados['visitantes'] ?? null) ? $dados['visitantes'] : [];
        $visitantes = [];
        foreach (array_values($cartoes) as $posicao => $cartao) {
            if (is_array($cartao) && self::preenchido($cartao)) {
                $visitantes[$posicao] = Visitante::doCartao($cartao);
            }
        }

        return new self($visitantes, (string) ($dados['visitantes_ciente'] ?? '') === '1');
    }

    /** @return array<string, string> mensagem por campo, como "visitantes.2.email" */
    public function erros(): array
    {
        $erros = [];
        if (count($this->visitantes) > self::MAXIMO) {
            return ['visitantes' => 'Use no máximo 200 visitantes por pedido.'];
        }
        foreach ($this->visitantes as $ordem => $visitante) {
            foreach ($visitante->erros() as $campo => $mensagem) {
                $erros["visitantes.{$ordem}.{$campo}"] = $mensagem;
            }
        }
        if ($this->visitantes !== [] && !$this->ciente) {
            $erros['visitantes_ciente'] = 'Confirme que os visitantes sabem para que servem os dados.';
        }

        return $erros;
    }

    /**
     * Cartão todo vazio é ignorado, como um "Adicionar visitante" que ninguém preencheu.
     *
     * @param array<string, mixed> $cartao
     */
    private static function preenchido(array $cartao): bool
    {
        foreach (['nome', 'email', 'empresa', 'cargo', 'telefone', 'cpf'] as $campo) {
            if (trim((string) ($cartao[$campo] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }
}
