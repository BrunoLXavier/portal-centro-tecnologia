<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LimitadorDeEnvios;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PassosDoEnvio;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class PassosDoEnvioTest extends TestCase
{
    private const SALA = 2;

    private RepositorioDeVisitasEmMemoria $repositorio;
    private RegistroDeEnviosEmMemoria $envios;
    private PassosDoEnvio $passos;
    private DateTimeImmutable $agora;

    protected function setUp(): void
    {
        $this->repositorio = new RepositorioDeVisitasEmMemoria();
        $this->envios = new RegistroDeEnviosEmMemoria();
        $this->passos = new PassosDoEnvio($this->repositorio, new LimitadorDeEnvios($this->envios, 1, 10));
        $this->agora = new DateTimeImmutable('2026-12-07 10:00');
    }

    #[TestDox('RN-23: a armadilha encerra como enviado; o limite vale só sem login')]
    public function testBarrar(): void
    {
        $armadilha = $this->passos->barrar(true, null, 'a', $this->agora);
        self::assertTrue($armadilha?->foiEnviado());
        self::assertNull($armadilha->id);
        self::assertNull($this->passos->barrar(false, null, 'a', $this->agora));
        $this->passos->registrarEnvio(null, 'a', $this->agora);
        self::assertTrue($this->passos->barrar(false, null, 'a', $this->agora)?->foiBloqueado());
        self::assertNull($this->passos->barrar(false, new Conta(7), 'a', $this->agora));
    }

    #[TestDox('RN-23: só o envio sem login conta no limite')]
    public function testRegistrarEnvio(): void
    {
        $this->passos->registrarEnvio(new Conta(7), 'a', $this->agora);
        self::assertSame([], $this->envios->envios);
        $this->passos->registrarEnvio(null, 'a', $this->agora);
        self::assertCount(1, $this->envios->envios);
    }

    #[TestDox('RN-15, RN-18: só aprovadas da mesma sala conflitam, marcadas como conflito')]
    public function testConflitosComAprovadas(): void
    {
        $this->guardar(1, EstadoVisita::Aprovada, self::SALA);
        $this->guardar(2, EstadoVisita::Solicitada, self::SALA);
        $this->guardar(3, EstadoVisita::Aprovada, 9);
        $conflitos = $this->passos->conflitosComAprovadas($this->intervalo(), self::SALA);
        self::assertCount(1, $conflitos);
        self::assertTrue($conflitos[0]->conflito);
        self::assertSame([], $this->passos->conflitosComAprovadas($this->intervalo(), null));
    }

    #[TestDox('RN-15, chamado 22: sala ocupada recusa quem não é gerente; o gerente confirma ou segue')]
    public function testPararPelaSala(): void
    {
        $this->guardar(1, EstadoVisita::Aprovada, self::SALA);
        $conflitos = $this->passos->conflitosComAprovadas($this->intervalo(), self::SALA);
        $gerente = new Conta(5, 'Gerente');
        self::assertSame(['sala_id'], array_keys($this->passos->pararPelaSala($conflitos, null, true)->erros ?? []));
        self::assertTrue($this->passos->pararPelaSala($conflitos, $gerente, false)?->esperaConfirmacao());
        self::assertNull($this->passos->pararPelaSala($conflitos, $gerente, true));
        self::assertNull($this->passos->pararPelaSala([], null, false));
    }

    #[TestDox('RN-48: a ciência é guardada em UTC')]
    public function testCienteEm(): void
    {
        $agora = new DateTimeImmutable('2026-12-07 10:00', new \DateTimeZone('America/Sao_Paulo'));
        self::assertSame('2026-12-07 13:00:00', $this->passos->cienteEm($agora));
    }

    private function guardar(int $id, EstadoVisita $estado, int $sala): void
    {
        $this->repositorio->guardar(new Visita($id, $this->intervalo(), $sala, $estado));
    }

    private function intervalo(): Intervalo
    {
        return new Intervalo(new DateTimeImmutable('2026-12-10 09:00'), new DateTimeImmutable('2026-12-10 11:00'));
    }
}
