<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Administrativo;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\RepositorioDeDadosDeViagem;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Os "Dados para viagem" em #__centro_dados_viagem, uma linha por conta, cifrados (RN-113). */
final class DadosDeViagemJoomla implements RepositorioDeDadosDeViagem
{
    public const TABELA = '#__centro_dados_viagem';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function cifradosDaConta(int $contaId): ?string
    {
        $consulta = $this->banco->getQuery(true)
            ->select('dados_cifrados')
            ->from($this->banco->quoteName(self::TABELA))
            ->where('conta_id = :conta')
            ->bind(':conta', $contaId, ParameterType::INTEGER);
        $cifrados = $this->banco->setQuery($consulta)->loadResult();

        return $cifrados === null ? null : (string) $cifrados;
    }

    public function gravar(int $contaId, string $cifrados, DateTimeImmutable $quando): void
    {
        $linha = (object) [
            'conta_id' => $contaId,
            'dados_cifrados' => $cifrados,
            'atualizado_em' => $quando->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
        ];
        if ($this->cifradosDaConta($contaId) === null) {
            $this->banco->insertObject(self::TABELA, $linha);

            return;
        }
        $this->banco->updateObject(self::TABELA, $linha, 'conta_id');
    }

    public function apagar(int $contaId): void
    {
        $consulta = $this->banco->getQuery(true)
            ->delete($this->banco->quoteName(self::TABELA))
            ->where('conta_id = :conta')
            ->bind(':conta', $contaId, ParameterType::INTEGER);
        $this->banco->setQuery($consulta)->execute();
    }
}
