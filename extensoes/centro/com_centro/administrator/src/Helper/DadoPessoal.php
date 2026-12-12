<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

\defined('_JEXEC') or die;

/**
 * PEN-004 (RN-ACH-05): o trecho que a captura dos achados cobre com a faixa "dado pessoal". Vale para nome, e-mail,
 * telefone, CPF, documento e dado bancário que a regra automática do captura.js não reconhece, como texto solto
 * numa ficha ou numa célula de tabela.
 */
final class DadoPessoal
{
    public const ATRIBUTO = 'data-captura="ocultar"';

    /** Campos dos caminhos do Pedido administrativo que identificam uma pessoa, cifrados ou não. */
    public const DO_ADMINISTRATIVO = ['cpf', 'rg', 'cnh', 'nascimento', 'passaporte', 'passaporte_validade', 'endereco',
        'banco', 'agencia', 'conta', 'telefone_contato', 'remetente', 'destinatario', 'numero_documento', 'cep'];

    /** Envolve o HTML já escapado; vazio continua vazio. */
    public static function marcar(string $html): string
    {
        return $html === '' ? '' : '<span ' . self::ATRIBUTO . '>' . $html . '</span>';
    }

    /** "Nome, unidade, cargo": só o nome coberto, o resto (já escapado) à vista. */
    public static function comResto(string $nome, string $resto): string
    {
        return implode(', ', array_filter([self::marcar($nome), $resto], static fn (string $x): bool => $x !== ''));
    }
}
