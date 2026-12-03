<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

use DateTimeImmutable;
use InvalidArgumentException;

/** RN-13: horários de 30 em 30 minutos, dentro do funcionamento e dos dias com visitas (opções do site, RF-02). */
final readonly class GradeDeHorarios
{
    private const PASSO_MIN = 30;

    private int $abertura;
    private int $fechamento;

    /**
     * @param string $abertura e $fechamento no formato HH:MM
     * @param list<int> $dias da semana pela ISO 8601: 1 = segunda, 7 = domingo
     */
    public function __construct(string $abertura, string $fechamento, private array $dias)
    {
        $this->abertura = self::minutos($abertura);
        $this->fechamento = self::minutos($fechamento);
        if ($this->fechamento <= $this->abertura) {
            throw new InvalidArgumentException('O fechamento precisa vir depois da abertura.');
        }
    }

    /** @return list<string> os horários escolhíveis, de HH:MM em HH:MM */
    public function opcoes(): array
    {
        $opcoes = [];
        $inicio = intdiv($this->abertura + self::PASSO_MIN - 1, self::PASSO_MIN) * self::PASSO_MIN;
        for ($minuto = $inicio; $minuto <= $this->fechamento; $minuto += self::PASSO_MIN) {
            $opcoes[] = sprintf('%02d:%02d', intdiv($minuto, 60), $minuto % 60);
        }

        return $opcoes;
    }

    public function aceitaODia(DateTimeImmutable $data): bool
    {
        return in_array((int) $data->format('N'), $this->dias, true);
    }

    public function aceita(Intervalo $intervalo): bool
    {
        return $intervalo->inicio->format('Y-m-d') === $intervalo->fim->format('Y-m-d')
            && $this->aceitaODia($intervalo->inicio)
            && $this->aceitaOHorario($intervalo->inicio)
            && $this->aceitaOHorario($intervalo->fim);
    }

    private function aceitaOHorario(DateTimeImmutable $instante): bool
    {
        $minuto = self::minutos($instante->format('H:i'));

        return $instante->format('s') === '00'
            && $minuto % self::PASSO_MIN === 0
            && $minuto >= $this->abertura
            && $minuto <= $this->fechamento;
    }

    private static function minutos(string $horario): int
    {
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)/', $horario, $partes) !== 1) {
            throw new InvalidArgumentException("Horário inválido: {$horario}.");
        }

        return (int) $partes[1] * 60 + (int) $partes[2];
    }
}
