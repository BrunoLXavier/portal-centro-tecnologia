<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Visitantes;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\CodigoGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\RepositorioDeVisitantes;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\VisitanteGravado;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Visitantes em #__centro_visitantes e o código de correção nas colunas da visita; instantes em UTC. */
final class RepositorioDeVisitantesJoomla implements RepositorioDeVisitantes
{
    public const TABELA = '#__centro_visitantes';
    private const VISITAS = '#__centro_visitas';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function substituir(int $visitaId, array $visitantes, DateTimeImmutable $quando): void
    {
        $antigos = $this->cpfsGuardados($visitaId);
        $apagar = $this->banco->getQuery(true)
            ->delete($this->banco->quoteName(self::TABELA))
            ->where('visita_id = :visita')
            ->bind(':visita', $visitaId, ParameterType::INTEGER);
        $this->banco->setQuery($apagar)->execute();
        foreach ($visitantes as $ordem => [$visitante, $cpf]) {
            // RN-100: na correção, CPF vazio num visitante que já existia mantém o CPF gravado.
            $manter = $cpf->cifrado === null && $visitante->id !== null ? ($antigos[$visitante->id] ?? null) : null;
            $linha = (object) [
                'visita_id' => $visitaId,
                'nome' => $visitante->nome,
                'email' => $visitante->email,
                'empresa' => $visitante->empresa === '' ? null : $visitante->empresa,
                'cargo' => $visitante->cargo === '' ? null : $visitante->cargo,
                'telefone' => $visitante->telefone === '' ? null : $visitante->telefone,
                'cpf_cifrado' => $manter['cifrado'] ?? $cpf->cifrado,
                'cpf_finais' => $manter['finais'] ?? $cpf->finais,
                'primeira_vez' => $visitante->primeiraVez === null ? null : (int) $visitante->primeiraVez,
                'ordem' => $ordem,
                'criado_em' => self::utc($quando),
            ];
            $this->banco->insertObject(self::TABELA, $linha);
        }
    }

    public function daVisita(int $visitaId): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select('*')
            ->from($this->banco->quoteName(self::TABELA))
            ->where('visita_id = :visita')
            ->bind(':visita', $visitaId, ParameterType::INTEGER)
            ->order('ordem');

        return array_map(
            static fn (object $linha): VisitanteGravado => new VisitanteGravado(
                (int) $linha->id,
                (string) $linha->nome,
                (string) $linha->email,
                (string) $linha->empresa,
                (string) $linha->cargo,
                (string) $linha->telefone,
                $linha->cpf_finais === null ? null : (string) $linha->cpf_finais,
                $linha->primeira_vez === null ? null : (int) $linha->primeira_vez === 1,
            ),
            $this->banco->setQuery($consulta)->loadObjectList()
        );
    }

    public function gravarCodigo(int $visitaId, string $resumo): void
    {
        $linha = (object) ['id' => $visitaId, 'codigo_resumo' => $resumo, 'codigo_tentativas' => 0];
        $this->banco->updateObject(self::VISITAS, $linha, 'id');
    }

    public function codigo(int $visitaId): ?CodigoGuardado
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['codigo_resumo', 'codigo_tentativas', 'codigo_bloqueado_ate', 'fim_em'])
            ->from($this->banco->quoteName(self::VISITAS))
            ->where('id = :id')
            ->bind(':id', $visitaId, ParameterType::INTEGER);
        $linha = $this->banco->setQuery($consulta)->loadObject();
        if (!is_object($linha) || $linha->codigo_resumo === null) {
            return null;
        }
        $utc = new DateTimeZone('UTC');

        return new CodigoGuardado(
            (string) $linha->codigo_resumo,
            (int) $linha->codigo_tentativas,
            $linha->codigo_bloqueado_ate === null ? null : new DateTimeImmutable($linha->codigo_bloqueado_ate, $utc),
            // O fim do pedido é relógio de parede do prédio (seção 15 do AGENTS.md).
            new DateTimeImmutable((string) $linha->fim_em),
        );
    }

    public function registrarTentativa(int $visitaId, int $tentativas, ?DateTimeImmutable $bloqueadoAte): void
    {
        $linha = (object) [
            'id' => $visitaId,
            'codigo_tentativas' => $tentativas,
            'codigo_bloqueado_ate' => $bloqueadoAte === null ? null : self::utc($bloqueadoAte),
        ];
        $this->banco->updateObject(self::VISITAS, $linha, 'id', true);
    }


    public function fimDoPedidoDaConta(int $visitaId, int $contaId): ?DateTimeImmutable
    {
        $consulta = $this->banco->getQuery(true)
            ->select('fim_em')
            ->from($this->banco->quoteName(self::VISITAS))
            ->where('id = :id AND registrado_por = :conta AND origem = ' . $this->banco->quote('site'))
            ->bind(':id', $visitaId, ParameterType::INTEGER)
            ->bind(':conta', $contaId, ParameterType::INTEGER);
        $fim = $this->banco->setQuery($consulta)->loadResult();

        return $fim === null ? null : new DateTimeImmutable((string) $fim);
    }
    /** @return array<int, array{cifrado: ?string, finais: ?string}> */
    private function cpfsGuardados(int $visitaId): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['id', 'cpf_cifrado', 'cpf_finais'])
            ->from($this->banco->quoteName(self::TABELA))
            ->where('visita_id = :visita')
            ->bind(':visita', $visitaId, ParameterType::INTEGER);
        $cpfs = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $linha) {
            $cpfs[(int) $linha->id] = ['cifrado' => $linha->cpf_cifrado, 'finais' => $linha->cpf_finais];
        }

        return $cpfs;
    }

    private static function utc(DateTimeImmutable $quando): string
    {
        return $quando->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
