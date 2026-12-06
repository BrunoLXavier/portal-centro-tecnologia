<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

/** O resultado de salvar: o id gravado ou os erros; e o aviso quando o modelo ficou sem publicar (RN-153). */
final readonly class ResultadoDoModelo
{
    /**
     * @param array<string, string> $erros mensagem por campo da ficha
     * @param list<string> $aConfigurar as chaves que impediram publicar
     */
    public function __construct(
        public int $id = 0,
        public array $erros = [],
        public array $aConfigurar = [],
        public int $achados = 0,
    ) {
    }
}
