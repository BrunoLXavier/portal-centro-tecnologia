<?php

declare(strict_types=1);

namespace Testes\Centro\Infra\Visitas;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RelogioDoSite;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class RelogioDoSiteTest extends TestCase
{
    #[TestDox('Relogio: 17:30 UTC é 14:30 em America/Sao_Paulo')]
    public function testFuso(): void
    {
        $relogio = new RelogioDoSite(
            'America/Sao_Paulo',
            static fn (): DateTimeImmutable => new DateTimeImmutable('2026-12-03 17:30', new DateTimeZone('UTC'))
        );
        self::assertSame('2026-12-03 14:30', $relogio->agora()->format('Y-m-d H:i'));
        self::assertSame('America/Sao_Paulo', $relogio->agora()->getTimezone()->getName());
    }
}
