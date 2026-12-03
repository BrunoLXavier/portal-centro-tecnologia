<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Dominio;

/** RN-ACH-04: o que vai junto com o achado, visto pela pessoa antes de enviar. */
final class DadosTecnicos
{
    public const MAXIMO_DE_ERROS = 20;
    public const TAMANHO_DO_ERRO = 400;

    /** @var list<string> */
    public readonly array $erros;

    /**
     * @param list<string> $perfis
     * @param list<string> $erros
     */
    public function __construct(
        public readonly string $versao,
        public readonly array $perfis,
        public readonly string $navegador,
        public readonly string $tamanhoDaTela,
        array $erros
    ) {
        $this->erros = self::erros($erros);
    }

    /**
     * Até 20 erros, cada um cortado em 400 caracteres.
     *
     * @param list<string> $erros
     * @return list<string>
     */
    public static function erros(array $erros): array
    {
        return array_map(
            static fn (string $erro): string => mb_substr($erro, 0, self::TAMANHO_DO_ERRO),
            array_slice($erros, 0, self::MAXIMO_DE_ERROS)
        );
    }

    /** @return array{versao: string, perfis: list<string>, navegador: string, tela: string, erros: list<string>} */
    public function paraArray(): array
    {
        return [
            'versao' => $this->versao,
            'perfis' => $this->perfis,
            'navegador' => $this->navegador,
            'tela' => $this->tamanhoDaTela,
            'erros' => $this->erros,
        ];
    }
}
