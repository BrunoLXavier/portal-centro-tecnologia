<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

use DateTimeImmutable;

/**
 * RN-199: cada dia tem data, começa e termina; o fim vem depois do começo, na mesma data, dentro da grade (RN-13),
 * e duas linhas não têm a mesma data. No site, nenhum dia antes de hoje. Cada problema leva o número do dia.
 */
final readonly class ConferenciaDosDias
{
    public function __construct(private GradeDeHorarios $grade)
    {
    }

    /**
     * @param list<array{0: string, 1: string}> $dias início e fim de cada dia, AAAA-MM-DD HH:MM
     * @param ?DateTimeImmutable $hoje nulo no painel, que registra também o que já passou
     * @return array{0: list<Intervalo>, 1: list<string>} os dias lidos e os problemas
     */
    public function conferir(array $dias, ?DateTimeImmutable $hoje): array
    {
        $intervalos = [];
        $problemas = [];
        $datas = [];
        foreach ($dias as $i => [$inicio, $fim]) {
            [$intervalo, $problema] = $this->dia($inicio, $fim, $hoje, $datas);
            if ($problema !== null) {
                $problemas[] = 'Dia ' . ($i + 1) . ': ' . $problema;
            } elseif ($intervalo !== null) {
                $intervalos[] = $intervalo;
                $datas[] = $intervalo->inicio->format('Y-m-d');
            }
        }

        return [$intervalos, $problemas];
    }

    /**
     * @param list<string> $datas as datas dos dias anteriores
     * @return array{0: ?Intervalo, 1: ?string}
     */
    private function dia(string $inicio, string $fim, ?DateTimeImmutable $hoje, array $datas): array
    {
        [$de, $ate] = [self::instante($inicio), self::instante($fim)];
        if ($de === null || $ate === null) {
            return [null, 'escolha a data, a hora do começo e a do fim.'];
        }
        if ($ate <= $de) {
            return [null, 'o fim precisa ser depois do começo.'];
        }
        $data = $de->format('Y-m-d');
        $problema = match (true) {
            $ate->format('Y-m-d') !== $data => 'o dia começa e termina na mesma data.',
            in_array($data, $datas, true) => 'essa data já está em outro dia.',
            $hoje !== null && $data < $hoje->format('Y-m-d') => 'escolha uma data a partir de hoje.',
            default => $this->grade->confere(new Intervalo($de, $ate)),
        };

        return $problema === null
            ? [new Intervalo($de, $ate), null]
            : [null, mb_strtolower(mb_substr($problema, 0, 1)) . mb_substr($problema, 1)];
    }

    private static function instante(string $texto): ?DateTimeImmutable
    {
        $instante = DateTimeImmutable::createFromFormat('!Y-m-d H:i', substr(trim($texto), 0, 16));

        return $instante === false ? null : $instante;
    }
}
