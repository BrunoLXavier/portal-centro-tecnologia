<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LimitadorDeEnvios;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class LimitadorDeEnviosTest extends TestCase
{
    private RegistroDeEnviosEmMemoria $registro;
    private LimitadorDeEnvios $limitador;
    private DateTimeImmutable $agora;

    protected function setUp(): void
    {
        $this->registro = new RegistroDeEnviosEmMemoria();
        $this->limitador = new LimitadorDeEnvios($this->registro, 10, 10);
        $this->agora = new DateTimeImmutable('2026-12-07 10:00:00');
    }

    #[TestDox('RN-23: dez envios em 10 minutos passam e o 11º é bloqueado')]
    public function testOnzeEnvios(): void
    {
        for ($envio = 1; $envio <= 10; $envio++) {
            self::assertTrue($this->limitador->permite('a', $this->agora), "envio {$envio}");
            $this->limitador->registrar('a', $this->agora);
        }
        self::assertFalse($this->limitador->permite('a', $this->agora));
    }

    #[TestDox('RN-23: outra chave no mesmo intervalo passa')]
    public function testOutraChave(): void
    {
        $this->encher('a');
        self::assertTrue($this->limitador->permite('b', $this->agora));
    }

    #[TestDox('RN-23: passado o intervalo, o navegador volta a enviar e os registros vencidos somem')]
    public function testDepoisDoIntervalo(): void
    {
        $this->encher('a');
        self::assertFalse($this->limitador->permite('a', $this->agora->modify('+9 minutes 59 seconds')));
        self::assertTrue($this->limitador->permite('a', $this->agora->modify('+10 minutes 1 second')));
        self::assertSame([], $this->registro->envios);
    }

    #[TestDox('RN-23: limite ou intervalo menor que 1 é recusado')]
    public function testLimiteInvalido(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new LimitadorDeEnvios($this->registro, 0, 10);
    }

    private function encher(string $chave): void
    {
        for ($envio = 1; $envio <= 10; $envio++) {
            $this->limitador->registrar($chave, $this->agora);
        }
    }
}
