<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

use DateTimeImmutable;
use InvalidArgumentException;

/** RN-13: horários no intervalo das opções do site (padrão 30 minutos), dentro do funcionamento e dos dias com visitas (RF-02). */
final readonly class GradeDeHorarios
{
    public const PASSO_PADRAO = 30;

    private int $abertura;
    private int $fechamento;

    /**
     * @param string $abertura e $fechamento no formato HH:MM
     * @param list<int> $dias da semana pela ISO 8601: 1 = segunda, 7 = domingo
     * @param int $passo minutos entre um horário e o seguinte
     */
    public function __construct(
        string $abertura,
        string $fechamento,
        private array $dias,
        private int $passo = self::PASSO_PADRAO
    ) {
        if ($passo <= 0) {
            throw new InvalidArgumentException('O intervalo dos horários precisa ser positivo.');
        }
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
        $inicio = intdiv($this->abertura + $this->passo - 1, $this->passo) * $this->passo;
        for ($minuto = $inicio; $minuto <= $this->fechamento; $minuto += $this->passo) {
            $opcoes[] = self::horario($minuto);
        }

        return $opcoes;
    }

    public function aceitaODia(DateTimeImmutable $data): bool
    {
        return in_array((int) $data->format('N'), $this->dias, true);
    }

    /**
     * RN-13 vale para as duas pontas, não para o intervalo inteiro: um pedido pode atravessar noites e dias sem
     * visitas.
     *
     * @return ?string a mensagem da primeira ponta que viola a regra; nulo quando as duas passam
     */
    public function confere(Intervalo $intervalo): ?string
    {
        foreach (['O início' => $intervalo->inicio, 'O fim' => $intervalo->fim] as $ponta => $instante) {
            if (!$this->aceitaODia($instante)) {
                return "{$ponta} cai num dia da semana sem visitas.";
            }
            if (!$this->aceitaOHorario($instante)) {
                return sprintf(
                    '%s precisa ficar entre %s e %s, de %d em %d minutos.',
                    $ponta,
                    self::horario($this->abertura),
                    self::horario($this->fechamento),
                    $this->passo,
                    $this->passo
                );
            }
        }

        return null;
    }

    private static function horario(int $minutos): string
    {
        return sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
    }

    private function aceitaOHorario(DateTimeImmutable $instante): bool
    {
        $minuto = self::minutos($instante->format('H:i'));

        return $instante->format('s') === '00'
            && $minuto % $this->passo === 0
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
