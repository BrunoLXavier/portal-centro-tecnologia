<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Visitas;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RegistroDeEnvios;
use Joomla\Database\DatabaseInterface;

/** Tabela #__centro_envios: só a chave já embaralhada e o instante, em UTC. */
final class RegistroDeEnviosJoomla implements RegistroDeEnvios
{
    private const TABELA = '#__centro_envios';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function contar(string $chave, DateTimeImmutable $desde): int
    {
        $inicio = self::utc($desde);
        $consulta = $this->banco->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->banco->quoteName(self::TABELA))
            ->where('chave = :chave')
            ->where('criado_em >= :inicio')
            ->bind(':chave', $chave)
            ->bind(':inicio', $inicio);

        return (int) $this->banco->setQuery($consulta)->loadResult();
    }

    public function registrar(string $chave, DateTimeImmutable $quando): void
    {
        $envio = (object) ['chave' => $chave, 'criado_em' => self::utc($quando)];
        $this->banco->insertObject(self::TABELA, $envio);
    }

    public function apagarAntesDe(DateTimeImmutable $instante): void
    {
        $limite = self::utc($instante);
        $consulta = $this->banco->getQuery(true)
            ->delete($this->banco->quoteName(self::TABELA))
            ->where('criado_em < :limite')
            ->bind(':limite', $limite);
        $this->banco->setQuery($consulta)->execute();
    }

    private static function utc(DateTimeImmutable $instante): string
    {
        return $instante->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
