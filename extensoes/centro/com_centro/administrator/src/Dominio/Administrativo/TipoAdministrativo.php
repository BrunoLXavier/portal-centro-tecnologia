<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo;

/**
 * Os nove tipos do pedido administrativo (RN-106), fixos porque cada um abre um caminho do Forms. A equipe agrupa os
 * tipos que vão para o mesmo endereço de aviso (RN-112).
 */
enum TipoAdministrativo: string
{
    case AberturaSc = 'abertura_sc';
    case CadastroProduto = 'cadastro_produto';
    case Viagens = 'viagens';
    case Pagamentos = 'pagamentos';
    case PrestacaoContas = 'prestacao_contas';
    case Armazem = 'armazem';
    case CompraDireta = 'compra_direta';
    case Correios = 'correios';
    case Malote = 'malote';

    /** @return 'compras'|'pagamentos'|'viagens'|'protocolo' */
    public function equipe(): string
    {
        return match ($this) {
            self::AberturaSc, self::CadastroProduto, self::Armazem, self::CompraDireta => 'compras',
            self::Pagamentos, self::PrestacaoContas => 'pagamentos',
            self::Viagens => 'viagens',
            self::Correios, self::Malote => 'protocolo',
        };
    }
}
