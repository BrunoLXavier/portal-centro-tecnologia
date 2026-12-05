<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitantes;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;
use Firjan\Component\Centro\Administrator\Dominio\Pessoas\Cpf;

/**
 * A lista da recepção de um dia (RN-102): visitantes dos pedidos aprovados que ocupam o dia e os avulsos, em ordem
 * de horário. Recepção e Administração veem o CPF inteiro (RF-58); sem a chave, só os dois últimos dígitos.
 */
final class ConsultarVisitantesDoDia
{
    public function __construct(
        private readonly RepositorioDeVisitantes $repositorio,
        private readonly Cifra $cifra,
    ) {
    }

    /** @return list<VisitanteDoDia> */
    public function executar(DateTimeImmutable $dia, string $busca): array
    {
        return array_map($this->comCpf(...), $this->repositorio->doDia($dia, $busca));
    }

    private function comCpf(VisitanteDoDia $visitante): VisitanteDoDia
    {
        if ($visitante->cpfCifrado === null) {
            return $visitante->comCpf('');
        }
        $digitos = $this->cifra->disponivel() ? $this->cifra->decifrar($visitante->cpfCifrado) : null;
        $cpf = $digitos === null ? null : Cpf::deTexto($digitos);
        $mascara = Cpf::mascaraDosFinais((string) $visitante->cpfFinais);

        return $visitante->comCpf($cpf === null ? $mascara : $cpf->formatado());
    }
}
