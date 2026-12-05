<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Acesso;

/**
 * As opções ativas das listas do acesso e as marcas delas (RN-88): quais áreas restritas pedem biossegurança e
 * quais opções de Hub+ e de áreas comuns querem dizer "já tenho acesso".
 */
final readonly class OpcoesDoAcesso
{
    /**
     * @param list<int> $contratacoes
     * @param list<int> $hub
     * @param list<int> $comuns
     * @param list<int> $areasRestritas
     * @param list<int> $pedemBiosseguranca
     * @param list<int> $jaTemAcesso
     */
    public function __construct(
        public array $contratacoes,
        public array $hub,
        public array $comuns,
        public array $areasRestritas,
        public array $pedemBiosseguranca,
        public array $jaTemAcesso,
    ) {
    }

    public function pedeBiosseguranca(?int $areaRestritaId): bool
    {
        return $areaRestritaId !== null && in_array($areaRestritaId, $this->pedemBiosseguranca, true);
    }

    public function querDizerJaTemAcesso(int $opcaoId): bool
    {
        return in_array($opcaoId, $this->jaTemAcesso, true);
    }
}
