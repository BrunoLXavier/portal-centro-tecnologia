<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Listas;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\RespostaOutro;

/**
 * RN-179: o "Outro" das listas de um envio. A lista manda "outro" no lugar do ID (ou entre os IDs, na de várias) e o
 * texto vem em "<campo>_outro". Escolher só "Outro" numa lista obrigatória a satisfaz (RN-180).
 */
final readonly class OutrosDoEnvio
{
    public const ERRO = 'Diga qual, em até 150 caracteres.';

    /** @param array<string, RespostaOutro> $respostas pelo campo, só os que escolheram "Outro" */
    private function __construct(private array $respostas)
    {
    }

    /**
     * @param array<string, mixed> $campos como vieram do formulário
     * @param array<string, Lista> $listas a lista de cada campo que termina com "Outro"
     */
    public static function ler(array $campos, array $listas): self
    {
        $respostas = [];
        foreach ($listas as $campo => $lista) {
            $valor = $campos[$campo] ?? null;
            $escolheu = is_array($valor)
                ? in_array(RespostaOutro::VALOR, $valor, true)
                : $valor === RespostaOutro::VALOR;
            if ($escolheu) {
                $texto = $campos[$campo . '_outro'] ?? '';
                $respostas[$campo] = RespostaOutro::doTexto(
                    $lista,
                    $campo,
                    is_string($texto) ? $texto : '',
                    $lista->deVarias()
                );
            }
        }

        return new self($respostas);
    }

    public function escolheu(string $campo): bool
    {
        return isset($this->respostas[$campo]);
    }

    /** O texto do "Outro" do campo, vazio quando não houve. */
    public function texto(string $campo): string
    {
        return isset($this->respostas[$campo]) ? $this->respostas[$campo]->texto() : '';
    }

    /** @param array<string, string> $erros recebe "<campo>_outro" quando o "Outro" veio sem texto ou longo */
    public function conferir(array &$erros): void
    {
        foreach ($this->respostas as $campo => $resposta) {
            if ($resposta->vazia() || !$resposta->cabe()) {
                $erros[$campo . '_outro'] = self::ERRO;
            }
        }
    }

    /** @return list<RespostaOutro> */
    public function respostas(): array
    {
        return array_values($this->respostas);
    }
}
