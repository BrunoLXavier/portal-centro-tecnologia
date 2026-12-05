<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\TextoDoCatalogo;

/** Atalhos para declarar os textos de cada catálogo (RN-121); os marcadores seguem a ordem dos %d e %s do padrão. */
final class Textos
{
    private const NOME = 'COM_CENTRO_FORMULARIOS_TEXTO_';

    /**
     * Título e introdução da página, título e texto da confirmação e a descrição no cartão da página Pedidos
     * (RN-126), que todo formulário do site tem.
     *
     * @param array{0: string, 1: ?string, 2: string} $pagina título, introdução (nula: a página não tinha) e a
     *     descrição no cartão
     * @param array{0: string, 1: string, 2?: list<string>} $confirmacao título, texto e marcadores do texto
     * @return list<TextoDoCatalogo>
     */
    public static function daPagina(array $pagina, array $confirmacao): array
    {
        return [
            new TextoDoCatalogo('titulo', self::NOME . 'TITULO', $pagina[0]),
            new TextoDoCatalogo('descricao_cartao', self::NOME . 'DESCRICAO_CARTAO', $pagina[2]),
            new TextoDoCatalogo('introducao', self::NOME . 'INTRODUCAO', $pagina[1], [], false, true),
            new TextoDoCatalogo('confirmacao_titulo', self::NOME . 'CONFIRMACAO_TITULO', $confirmacao[0]),
            new TextoDoCatalogo(
                'confirmacao_texto',
                self::NOME . 'CONFIRMACAO_TEXTO',
                $confirmacao[1],
                $confirmacao[2] ?? [],
                false,
                true
            ),
        ];
    }

    /**
     * As faixas de prazo de Pedir visita e Pedir evento (RN-48).
     *
     * @return list<TextoDoCatalogo>
     */
    public static function faixasDoPrazo(string $prazo): array
    {
        return [
            new TextoDoCatalogo('faixa_prazo', self::NOME . 'FAIXA_PRAZO', $prazo, ['prazo_dias'], false, true),
            new TextoDoCatalogo(
                'faixa_prazo_perto',
                self::NOME . 'FAIXA_PRAZO_PERTO',
                'COM_CENTRO_PEDIDO_PRAZO_PERTO',
                ['dias_ate_inicio', 'prazo_dias'],
                false,
                true
            ),
        ];
    }

    /**
     * Assunto e texto de um e-mail de aviso (ADR 0006); o texto precisa de {link} (RN-124).
     *
     * @param array{0: string, 1: list<string>} $assunto chave de idioma e marcadores
     * @param array{0: string, 1: list<string>} $texto chave de idioma e marcadores, com "link"
     * @return list<TextoDoCatalogo>
     */
    public static function doEmail(string $email, array $assunto, array $texto): array
    {
        return [
            new TextoDoCatalogo(
                $email . '_assunto',
                self::NOME . 'ASSUNTO',
                $assunto[0],
                $assunto[1],
                false,
                false,
                $email
            ),
            new TextoDoCatalogo($email . '_texto', self::NOME . 'CORPO', $texto[0], $texto[1], true, true, $email),
        ];
    }
}
