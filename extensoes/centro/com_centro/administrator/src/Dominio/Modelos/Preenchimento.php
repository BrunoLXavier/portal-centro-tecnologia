<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Modelos;

/** Os valores que a pessoa deu aos marcadores de um modelo (RN-154, RN-156). */
final readonly class Preenchimento
{
    /** @var array<string,string> */
    public array $valores;

    /**
     * @param array<string,string> $valores por chave; chaves que o modelo não tem são descartadas
     */
    public function __construct(private ModeloDeDocumento $modelo, array $valores)
    {
        $limpos = [];
        foreach ($modelo->marcadores as $marcador) {
            $limpos[$marcador->chave] = trim((string) ($valores[$marcador->chave] ?? ''));
        }
        $this->valores = $limpos;
    }

    /** @return array<string,string> mensagem por chave: obrigatório vazio ou valor fora do tipo */
    public function erros(): array
    {
        $erros = [];
        foreach ($this->modelo->marcadores as $marcador) {
            $valor = $this->valores[$marcador->chave];
            if ($valor === '') {
                if ($marcador->obrigatorio) {
                    $erros[$marcador->chave] = 'Preencha este campo.';
                }
                continue;
            }
            $erro = $marcador->tipo->conferir($valor);
            if ($erro !== null) {
                $erros[$marcador->chave] = $erro;
            }
        }

        return $erros;
    }

    /** @return array<string,string> os valores no formato do documento (RN-154) */
    public function paraODocumento(): array
    {
        $saida = [];
        foreach ($this->modelo->marcadores as $marcador) {
            $saida[$marcador->chave] = $marcador->tipo->formatar($this->valores[$marcador->chave]);
        }

        return $saida;
    }

    /** @return array{0: array<string,string>, 1: array<string,string>} os valores comuns e os sensíveis (RN-157) */
    public function separados(): array
    {
        $comuns = [];
        $sensiveis = [];
        foreach ($this->modelo->marcadores as $marcador) {
            if ($marcador->sensivel) {
                $sensiveis[$marcador->chave] = $this->valores[$marcador->chave];
                continue;
            }
            $comuns[$marcador->chave] = $this->valores[$marcador->chave];
        }

        return [$comuns, $sensiveis];
    }
}
