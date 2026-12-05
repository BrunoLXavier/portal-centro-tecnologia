<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

/**
 * Um campo como o código o define (ADR 0008): rótulo e ajuda são chaves de idioma; o padrão é o comportamento de hoje.
 * Com $trava (chave de idioma do motivo), o campo aparece sempre e, se obrigatório no padrão, continua (RN-115).
 * Com $pai, o campo só abre quando o valor do pai está em $abreCom e vai junto com ele (RN-117).
 */
final readonly class CampoDoCatalogo
{
    /** @param list<string> $abreCom */
    public function __construct(
        public string $chave,
        public TipoDeCampo $tipo,
        public string $rotulo,
        public ?string $ajuda = null,
        public bool $obrigatorio = false,
        public Limites $padrao = new Limites(),
        public Limites $teto = new Limites(),
        public ?string $trava = null,
        public ?string $pai = null,
        public array $abreCom = [],
    ) {
    }

    public function travado(): bool
    {
        return $this->trava !== null;
    }

    /** RN-146: a chave da ajuda padrão; sem uma própria, a do rótulo com _AJUDA, quando o idioma a tiver. */
    public function chaveDaAjuda(): string
    {
        return $this->ajuda ?? $this->rotulo . '_AJUDA';
    }

    public function comAjuda(string $ajuda): self
    {
        return $this->com(['ajuda' => $ajuda]);
    }

    public function comTrava(string $motivo): self
    {
        return $this->com(['trava' => $motivo]);
    }

    public function exigido(): self
    {
        return $this->com(['obrigatorio' => true]);
    }

    /** @param list<string> $abreCom os valores do campo de cima que abrem este */
    public function dependenteDe(string $pai, array $abreCom): self
    {
        return $this->com(['pai' => $pai, 'abreCom' => $abreCom]);
    }

    /** @param array<string, mixed> $mudancas */
    private function com(array $mudancas): self
    {
        /** @var array{chave: string, tipo: TipoDeCampo, rotulo: string} $dados */
        $dados = $mudancas + get_object_vars($this);

        return new self(...$dados);
    }
}
