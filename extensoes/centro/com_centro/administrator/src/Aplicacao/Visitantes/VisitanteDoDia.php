<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitantes;

use DateTimeImmutable;

/**
 * Uma linha da lista da recepção (RN-102): visitante de pedido aprovado ou avulso (RN-103, sem pedido). O CPF chega
 * cifrado do banco; o caso de uso devolve a linha com o CPF formatado em $cpf.
 */
final readonly class VisitanteDoDia
{
    public function __construct(
        public DateTimeImmutable $inicio,
        public string $nome,
        public string $email,
        public string $empresa,
        public ?int $pedido,
        public string $natureza,
        public string $sala,
        public string $pontoFocal,
        public ?bool $primeiraVez,
        public ?string $cpfCifrado = null,
        public ?string $cpfFinais = null,
        public string $cpf = '',
    ) {
    }

    public function comCpf(string $cpf): self
    {
        return new self(
            $this->inicio,
            $this->nome,
            $this->email,
            $this->empresa,
            $this->pedido,
            $this->natureza,
            $this->sala,
            $this->pontoFocal,
            $this->primeiraVez,
            null,
            null,
            $cpf,
        );
    }
}
