<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitantes;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\CpfGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;

/** A recepção cadastra quem chega sem pedido (RN-103); o CPF vai cifrado (RN-101) e só com a chave. */
final class CadastrarAvulso
{
    public function __construct(
        private readonly RepositorioDeVisitantes $repositorio,
        private readonly Cifra $cifra,
    ) {
    }

    /** @return array<string, string> os erros por campo; vazio quando gravou */
    public function executar(VisitanteAvulso $visitante, DateTimeImmutable $agora): array
    {
        $erros = $visitante->erros();
        if ($visitante->cpfDigitado !== '' && !$this->cifra->disponivel()) {
            $erros['cpf'] = 'O CPF não pode ser guardado agora: falta a chave da cifra. Deixe o campo vazio.';
        }
        if ($erros !== []) {
            return $erros;
        }
        $cpf = CpfGuardado::de($visitante->cpf(), $this->cifra);
        $this->repositorio->gravarAvulso($visitante, $cpf, $agora);

        return [];
    }
}
