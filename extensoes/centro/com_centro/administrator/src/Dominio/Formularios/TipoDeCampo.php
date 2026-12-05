<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

/** O tipo de um campo de formulário diz quais limites a administração pode mudar nele (RN-114). */
enum TipoDeCampo: string
{
    case Texto = 'texto';
    case TextoLongo = 'texto_longo';
    case Numero = 'numero';
    case Escolha = 'escolha';
    case SimNao = 'sim_nao';
    case Data = 'data';
    case Marcar = 'marcar';
    case Anexo = 'anexo';

    /** @return list<string> as chaves de Limites que o tipo aceita */
    public function limitesQueTem(): array
    {
        return match ($this) {
            self::Texto, self::TextoLongo => ['caracteres'],
            self::Numero => ['minimo', 'maximo'],
            self::Anexo => ['arquivos', 'megabytes'],
            default => [],
        };
    }
}
