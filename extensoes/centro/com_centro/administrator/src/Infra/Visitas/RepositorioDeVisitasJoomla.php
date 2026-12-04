<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Visitas;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DadosDaVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RepositorioDeVisitas;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

final class RepositorioDeVisitasJoomla implements RepositorioDeVisitas
{
    public const TABELA = '#__centro_visitas';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function visita(int $id): ?Visita
    {
        $consulta = $this->selecionar()->where('id = :id')->bind(':id', $id, ParameterType::INTEGER);
        $linha = $this->banco->setQuery($consulta)->loadObject();

        return $linha === null ? null : self::paraVisita($linha);
    }

    public function doDia(DateTimeImmutable $data): array
    {
        $dia = $data->format('Y-m-d');
        $consulta = $this->selecionar()->where('data = :data')->bind(':data', $dia);

        return array_map(self::paraVisita(...), $this->banco->setQuery($consulta)->loadObjectList());
    }

    public function registrar(DadosDaVisita $dados, OrigemVisita $origem): int
    {
        $linha = $this->paraLinha($dados);
        if ($dados->id !== null) {
            $linha->id = $dados->id;
            $this->banco->updateObject(self::TABELA, $linha, 'id', true);

            return $dados->id;
        }
        $agora = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $linha->origem = $origem->value;
        $linha->registrado_por = $dados->registradoPor;
        $linha->criada_em = $agora;
        // Só o pedido vindo do site fica em destaque até alguém abri-lo (6.1, Administração).
        $linha->aberta_em = $origem === OrigemVisita::Administracao ? $agora : null;
        $this->banco->insertObject(self::TABELA, $linha, 'id');

        return (int) $linha->id;
    }

    public function gravarEstado(Visita $visita): void
    {
        $linha = (object) [
            'id' => $visita->id,
            'estado' => $visita->estado()->value,
            'motivo_id' => $visita->motivoId(),
        ];
        $this->banco->updateObject(self::TABELA, $linha, 'id', true);
    }

    /** Converte uma linha da tabela, que guarda data e horários locais. */
    public static function paraVisita(object $linha): Visita
    {
        return new Visita(
            (int) $linha->id,
            new Intervalo(
                new DateTimeImmutable("{$linha->data} {$linha->inicio}"),
                new DateTimeImmutable("{$linha->data} {$linha->fim}")
            ),
            $linha->sala_id === null ? null : (int) $linha->sala_id,
            EstadoVisita::from((string) $linha->estado),
        );
    }

    private function paraLinha(DadosDaVisita $dados): object
    {
        return (object) [
            'data' => $dados->data,
            'inicio' => $dados->inicio,
            'fim' => $dados->fim,
            'estado' => $dados->estado->value,
            'sala_id' => $dados->salaId,
            'organizacao_id' => $dados->organizacaoId,
            'organizacao_texto' => $dados->organizacaoTexto,
            'objetivo_id' => $dados->objetivoId,
            'objetivo_texto' => $dados->objetivoTexto,
            'tipo_solicitacao_id' => $dados->tipoSolicitacaoId,
            'unidade_id' => $dados->unidadeId,
            'motivo_id' => $dados->estado->exigeMotivo() ? $dados->motivoId : null,
            'demandante' => $dados->demandante,
            'cargo_id' => $dados->cargoId,
            'email' => $dados->email,
            'observacoes' => $dados->observacoes === '' ? null : $dados->observacoes,
        ];
    }

    private function selecionar(): QueryInterface
    {
        return $this->banco->getQuery(true)
            ->select(['id', 'data', 'inicio', 'fim', 'sala_id', 'estado'])
            ->from($this->banco->quoteName(self::TABELA));
    }
}
