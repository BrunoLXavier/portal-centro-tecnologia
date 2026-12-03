<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Listas;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RepositorioDeOpcoes;
use Firjan\Component\Centro\Administrator\Dominio\Listas\AcaoSugestao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Sugestao;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

final class RepositorioDeOpcoesJoomla implements RepositorioDeOpcoes
{
    private const OPCOES = '#__centro_opcoes';
    private const SUGESTOES = '#__centro_sugestoes';

    /** Coluna da visita que guarda a opção de cada lista que aceita "Não está na lista" (tarefa 4). */
    private const COLUNA_DA_VISITA = [
        Lista::OrganizacoesVisitantes->value => 'organizacao_id',
        Lista::ObjetivosVisita->value => 'objetivo_id',
    ];

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function ativas(Lista $lista): array
    {
        return $this->opcoesDe($lista, true);
    }

    public function todas(Lista $lista): array
    {
        return $this->opcoesDe($lista, false);
    }

    public function opcao(int $id): ?Opcao
    {
        $consulta = $this->selecionarOpcoes()->where('id = :id')->bind(':id', $id, ParameterType::INTEGER);
        $linha = $this->banco->setQuery($consulta)->loadObject();

        return $linha === null ? null : $this->paraOpcao($linha);
    }

    /** Campos personalizados do tipo listacentro guardam o ID da opção como texto. */
    public function usos(int $opcaoId): int
    {
        $valor = (string) $opcaoId;
        $consulta = $this->banco->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->banco->quoteName('#__fields_values', 'v'))
            ->join('INNER', $this->banco->quoteName('#__fields', 'f'), 'f.id = v.field_id')
            ->where("f.type = 'listacentro'")
            ->where('v.value = :valor')
            ->bind(':valor', $valor);

        return (int) $this->banco->setQuery($consulta)->loadResult();
    }

    public function salvar(Opcao $opcao): int
    {
        $linha = (object) [
            'id' => $opcao->id,
            'lista' => $opcao->lista->value,
            'nome' => trim($opcao->nome),
            'complemento' => $opcao->complemento === null || trim($opcao->complemento) === ''
                ? null : trim($opcao->complemento),
            'ordem' => $opcao->id === null ? $this->proximaOrdem($opcao->lista) : $opcao->ordem,
            'ativa' => (int) $opcao->ativa,
        ];
        if ($opcao->id === null) {
            $this->banco->insertObject(self::OPCOES, $linha, 'id');

            return (int) $linha->id;
        }
        $this->banco->updateObject(self::OPCOES, $linha, 'id', true);

        return $opcao->id;
    }

    public function excluir(int $opcaoId): void
    {
        $consulta = $this->banco->getQuery(true)
            ->delete($this->banco->quoteName(self::OPCOES))
            ->where('id = :id')
            ->bind(':id', $opcaoId, ParameterType::INTEGER);
        $this->banco->setQuery($consulta)->execute();
    }

    public function sugestoesPendentes(): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['id', 'lista', 'texto', 'visita_id', 'recebida_em'])
            ->from($this->banco->quoteName(self::SUGESTOES))
            ->where("situacao = 'pendente'")
            ->order(['recebida_em', 'id']);

        return array_map($this->paraSugestao(...), $this->banco->setQuery($consulta)->loadObjectList());
    }

    public function resolverSugestao(Sugestao $sugestao, AcaoSugestao $acao, ?int $opcaoId): void
    {
        $this->banco->transactionStart();
        try {
            $decisao = (object) ['id' => $sugestao->id, 'situacao' => $acao->value, 'opcao_id' => $opcaoId];
            $this->banco->updateObject(self::SUGESTOES, $decisao, 'id', true);
            if ($opcaoId !== null) {
                $this->apontarVisita($sugestao, $opcaoId);
            }
            $this->banco->transactionCommit();
        } catch (\Throwable $erro) {
            $this->banco->transactionRollback();
            throw $erro;
        }
    }

    private function apontarVisita(Sugestao $sugestao, int $opcaoId): void
    {
        $coluna = self::COLUNA_DA_VISITA[$sugestao->lista->value]
            ?? throw new \DomainException('Esta lista não recebe sugestões.');
        $visita = $sugestao->visitaId;
        $consulta = $this->banco->getQuery(true)
            ->update($this->banco->quoteName('#__centro_visitas'))
            ->set($this->banco->quoteName($coluna) . ' = :opcao')
            ->where('id = :visita')
            ->bind(':opcao', $opcaoId, ParameterType::INTEGER)
            ->bind(':visita', $visita, ParameterType::INTEGER);
        $this->banco->setQuery($consulta)->execute();
    }

    /** @return list<Opcao> */
    private function opcoesDe(Lista $lista, bool $soAtivas): array
    {
        $valor = $lista->value;
        $consulta = $this->selecionarOpcoes()->where('lista = :lista')->bind(':lista', $valor)->order(['ordem', 'id']);
        if ($soAtivas) {
            $consulta->where('ativa = 1');
        }

        return array_map($this->paraOpcao(...), $this->banco->setQuery($consulta)->loadObjectList());
    }

    private function selecionarOpcoes(): QueryInterface
    {
        return $this->banco->getQuery(true)
            ->select(['id', 'lista', 'nome', 'complemento', 'ordem', 'ativa'])
            ->from($this->banco->quoteName(self::OPCOES));
    }

    private function proximaOrdem(Lista $lista): int
    {
        $valor = $lista->value;
        $consulta = $this->banco->getQuery(true)
            ->select('COALESCE(MAX(ordem), 0) + 1')
            ->from($this->banco->quoteName(self::OPCOES))
            ->where('lista = :lista')
            ->bind(':lista', $valor);

        return (int) $this->banco->setQuery($consulta)->loadResult();
    }

    private function paraOpcao(object $linha): Opcao
    {
        return new Opcao(
            (int) $linha->id,
            Lista::from((string) $linha->lista),
            (string) $linha->nome,
            $linha->complemento === null ? null : (string) $linha->complemento,
            (int) $linha->ordem,
            (bool) $linha->ativa,
        );
    }

    /** O banco grava em UTC (AGENTS.md, 15). */
    private function paraSugestao(object $linha): Sugestao
    {
        return new Sugestao(
            (int) $linha->id,
            Lista::from((string) $linha->lista),
            (string) $linha->texto,
            (int) $linha->visita_id,
            new DateTimeImmutable((string) $linha->recebida_em, new DateTimeZone('UTC')),
        );
    }
}
