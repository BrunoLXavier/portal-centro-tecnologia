<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Modelos;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Formatos\Telefone;
use Firjan\Component\Centro\Administrator\Dominio\Formatos\ValorEmReais;
use Firjan\Component\Centro\Administrator\Dominio\Pessoas\Cpf;

/** O tipo de um marcador do modelo (RN-153): confere como os formulários (RN-136) e formata para o documento (RN-154). */
enum TipoDeMarcador: string
{
    case Texto = 'texto';
    case TextoLongo = 'texto_longo';
    case Data = 'data';
    case Numero = 'numero';
    case Reais = 'reais';
    case Cpf = 'cpf';
    case Email = 'email';
    case Telefone = 'telefone';

    public const MAXIMO_TEXTO = 255;
    public const MAXIMO_TEXTO_LONGO = 4000;

    /** A mensagem do valor preenchido que não serve; null quando serve. O vazio se confere fora (obrigatório). */
    public function conferir(string $valor): ?string
    {
        $valor = trim($valor);

        return match ($this) {
            self::Texto, self::TextoLongo => $this->conferirTamanho($valor),
            self::Data, self::Numero, self::Reais => $this->conferirNumeros($valor),
            default => $this->conferirPessoal($valor),
        };
    }

    /** RN-154: dd/mm/aaaa, "R$ 1.234,56", CPF e telefone de RN-136; o resto como digitado. Vazio fica vazio. */
    public function formatar(string $valor): string
    {
        $valor = trim($valor);
        if ($this->conferir($valor) !== null) {
            return $valor;
        }

        return match ($this) {
            self::Data => (string) self::data($valor)?->format('d/m/Y'),
            self::Reais => 'R$ ' . number_format((int) ValorEmReais::deTexto($valor)?->centavos / 100, 2, ',', '.'),
            self::Cpf, self::Telefone => $this->formatarPessoal($valor),
            default => $valor,
        };
    }

    private function formatarPessoal(string $valor): string
    {
        $formato = $this === self::Cpf ? Cpf::deTexto($valor) : Telefone::deTexto($valor);

        return (string) $formato?->formatado();
    }

    /** O valor de exemplo do "Testar" do painel (RF-74), fictício. */
    public function exemplo(): string
    {
        return match ($this) {
            self::Texto => 'Texto de exemplo',
            self::TextoLongo => "Primeira linha de exemplo.\nSegunda linha de exemplo.",
            self::Data => '2026-12-31',
            self::Numero => '42',
            self::Reais => '1.234,56',
            self::Cpf => '123.456.789-09',
            self::Email => 'pessoa@exemplo.invalid',
            self::Telefone => '(21) 99999-0000',
        };
    }

    private function conferirTamanho(string $valor): ?string
    {
        $maximo = $this === self::Texto ? self::MAXIMO_TEXTO : self::MAXIMO_TEXTO_LONGO;

        return mb_strlen($valor) > $maximo ? "Use até {$maximo} caracteres." : null;
    }

    private function conferirNumeros(string $valor): ?string
    {
        return match ($this) {
            self::Data => self::data($valor) === null ? 'Informe uma data válida.' : null,
            self::Numero => preg_match('/^-?\d[\d.]*(,\d+)?$/', $valor) === 1 ? null : 'Informe um número.',
            default => ValorEmReais::deTexto($valor) === null ? ValorEmReais::MENSAGEM : null,
        };
    }

    private function conferirPessoal(string $valor): ?string
    {
        return match ($this) {
            self::Cpf => Cpf::deTexto($valor) === null ? 'Confira o CPF: os dígitos não batem.' : null,
            self::Email => filter_var($valor, FILTER_VALIDATE_EMAIL) === false
                ? 'Informe um e-mail válido, como nome@exemplo.invalid.' : null,
            default => Telefone::deTexto($valor) === null ? Telefone::MENSAGEM : null,
        };
    }

    /** Aceita aaaa-mm-dd (campo de data) e dd/mm/aaaa (digitado). */
    private static function data(string $valor): ?DateTimeImmutable
    {
        foreach (['!Y-m-d', '!d/m/Y'] as $formato) {
            $data = DateTimeImmutable::createFromFormat($formato, $valor);
            if ($data !== false && $data->format(substr($formato, 1)) === $valor) {
                return $data;
            }
        }

        return null;
    }
}
