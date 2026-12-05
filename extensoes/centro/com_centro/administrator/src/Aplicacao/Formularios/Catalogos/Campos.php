<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Limites;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TipoDeCampo;

/** Atalhos para declarar os campos dos catálogos numa linha; ajuda, trava e campo de cima vêm do CampoDoCatalogo. */
final class Campos
{
    /** Tamanho de uma coluna TEXT: o teto dos textos longos (RN-118). */
    public const TEXTO_LONGO = 65535;

    public static function texto(
        string $chave,
        string $rotulo,
        int $tamanho,
        bool $obrigatorio = false
    ): CampoDoCatalogo {
        $limites = new Limites($tamanho);

        return new CampoDoCatalogo($chave, TipoDeCampo::Texto, $rotulo, null, $obrigatorio, $limites, $limites);
    }

    /** Sem limite padrão (como hoje), até o tamanho da coluna. */
    public static function textoLongo(string $chave, string $rotulo, bool $obrigatorio = false): CampoDoCatalogo
    {
        $teto = new Limites(self::TEXTO_LONGO);

        return new CampoDoCatalogo($chave, TipoDeCampo::TextoLongo, $rotulo, null, $obrigatorio, new Limites(), $teto);
    }

    /** Texto longo com o limite de hoje como padrão e teto: a regra do formulário não aceita mais. */
    public static function area(string $chave, string $rotulo, int $tamanho, bool $obrigatorio = true): CampoDoCatalogo
    {
        $limites = new Limites($tamanho);

        return new CampoDoCatalogo($chave, TipoDeCampo::TextoLongo, $rotulo, null, $obrigatorio, $limites, $limites);
    }

    /** Texto longo com limite padrão, até o tamanho da coluna. */
    public static function areaAte(string $chave, string $rotulo, int $tamanho, bool $obrigatorio): CampoDoCatalogo
    {
        return new CampoDoCatalogo(
            $chave,
            TipoDeCampo::TextoLongo,
            $rotulo,
            null,
            $obrigatorio,
            new Limites($tamanho),
            new Limites(self::TEXTO_LONGO)
        );
    }

    public static function escolha(string $chave, string $rotulo, bool $obrigatorio = false): CampoDoCatalogo
    {
        return new CampoDoCatalogo($chave, TipoDeCampo::Escolha, $rotulo, null, $obrigatorio);
    }

    public static function simNao(string $chave, string $rotulo, bool $obrigatorio = false): CampoDoCatalogo
    {
        return new CampoDoCatalogo($chave, TipoDeCampo::SimNao, $rotulo, null, $obrigatorio);
    }

    public static function data(string $chave, string $rotulo, bool $obrigatorio = true): CampoDoCatalogo
    {
        return new CampoDoCatalogo($chave, TipoDeCampo::Data, $rotulo, null, $obrigatorio);
    }

    public static function marcar(string $chave, string $rotulo, bool $obrigatorio = true): CampoDoCatalogo
    {
        return new CampoDoCatalogo($chave, TipoDeCampo::Marcar, $rotulo, null, $obrigatorio);
    }

    /** Padrão e teto iguais: o mínimo e o máximo que a coluna e a regra aceitam. */
    public static function numero(string $chave, string $rotulo, Limites $limites, bool $obrigatorio): CampoDoCatalogo
    {
        return new CampoDoCatalogo($chave, TipoDeCampo::Numero, $rotulo, null, $obrigatorio, $limites, $limites);
    }

    /** Teto de 20 arquivos de até 100 MB no catálogo; o teto real é o do servidor (RN-118). */
    public static function anexo(
        string $chave,
        string $rotulo,
        Limites $padrao,
        bool $obrigatorio = false
    ): CampoDoCatalogo {
        $teto = new Limites(arquivos: 20, megabytes: 100);

        return new CampoDoCatalogo($chave, TipoDeCampo::Anexo, $rotulo, null, $obrigatorio, $padrao, $teto);
    }
}
