<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Listas;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RepositorioDeOpcoes;
use Firjan\Component\Centro\Administrator\Dominio\Listas\AcaoSugestao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\OrigemDaSugestao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Sugestao;
use Firjan\Component\Centro\Administrator\Infra\Visitas\OrganizacoesDaVisita;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

final class RepositorioDeOpcoesJoomla implements RepositorioDeOpcoes
{
    private const OPCOES = '#__centro_opcoes';
    private const SUGESTOES = '#__centro_sugestoes';

    /**
     * Coluna da visita que guarda a opção de cada lista que recebe sugestões: "Não está na lista" (organizações: à
     * parte) e o "Outro" dos dados contábeis (RN-148).
     */
    private const COLUNA_DA_VISITA = [
        Lista::ObjetivosVisita->value => 'objetivo_id',
        Lista::CentrosCusto->value => 'centro_custo_id',
        Lista::ItensContabeis->value => 'item_contabil_id',
        Lista::ClassesValor->value => 'classe_valor_id',
    ];

    /** Colunas da visita que guardam IDs de opção; os IDs são únicos entre as listas. */
    private const COLUNAS_DE_OPCAO_DA_VISITA = [
        'sala_id', 'objetivo_id', 'tipo_solicitacao_id', 'motivo_id', 'cargo_id', 'area_interesse_id', 'alimentacao_id',
        'centro_custo_id', 'item_contabil_id', 'classe_valor_id',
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

    /** Soma as visitas que apontam para a opção e os campos personalizados listacentro, que guardam o ID como texto. */
    public function usos(int $opcaoId): int
    {
        $valor = (string) $opcaoId;
        $campos = $this->banco->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->banco->quoteName('#__fields_values', 'v'))
            ->join('INNER', $this->banco->quoteName('#__fields', 'f'), 'f.id = v.field_id')
            ->where("f.type = 'listacentro'")
            ->where('v.value = :valor')
            ->bind(':valor', $valor);
        $colunas = implode(', ', array_map($this->banco->quoteName(...), self::COLUNAS_DE_OPCAO_DA_VISITA));
        $visitas = $this->banco->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->banco->quoteName('#__centro_visitas'))
            ->where(":opcao IN ({$colunas})")
            ->bind(':opcao', $opcaoId, ParameterType::INTEGER);

        $escolhas = $this->banco->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->banco->quoteName('#__centro_visitas_escolhas'))
            ->where('opcao_id = :escolha')
            ->bind(':escolha', $opcaoId, ParameterType::INTEGER);

        $organizacoes = $this->banco->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->banco->quoteName(OrganizacoesDaVisita::TABELA))
            ->where('organizacao_id = :organizacao')
            ->bind(':organizacao', $opcaoId, ParameterType::INTEGER);

        return (int) $this->banco->setQuery($campos)->loadResult()
            + (int) $this->banco->setQuery($visitas)->loadResult()
            + (int) $this->banco->setQuery($organizacoes)->loadResult()
            + (int) $this->banco->setQuery($escolhas)->loadResult();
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
            ->select(['id', 'lista', 'texto', 'visita_id', 'administrativo_id', 'formulario', 'pedido_id'])
            ->select('recebida_em')
            ->from($this->banco->quoteName(self::SUGESTOES))
            ->where("situacao = 'pendente'")
            ->order(['recebida_em', 'id']);

        return array_map($this->paraSugestao(...), $this->banco->setQuery($consulta)->loadObjectList());
    }

    public function sugerirDoAdministrativo(
        Lista $lista,
        string $texto,
        int $administrativoId,
        DateTimeImmutable $quando
    ): void {
        $sugestao = (object) [
            'lista' => $lista->value,
            'texto' => $texto,
            'administrativo_id' => $administrativoId,
            'formulario' => 'administrativo',
            'pedido_id' => $administrativoId,
            'recebida_em' => $quando->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
        ];
        $this->banco->insertObject(self::SUGESTOES, $sugestao);
    }

    public function resolverSugestao(Sugestao $sugestao, AcaoSugestao $acao, ?int $opcaoId): void
    {
        $this->banco->transactionStart();
        try {
            $decisao = (object) ['id' => $sugestao->id, 'situacao' => $acao->value, 'opcao_id' => $opcaoId];
            $this->banco->updateObject(self::SUGESTOES, $decisao, 'id', true);
            // RN-148: do Pedido administrativo, só a decisão: as respostas dele ficam como vieram.
            if ($opcaoId !== null && $sugestao->visitaId !== null) {
                $this->apontarVisita($sugestao, $sugestao->visitaId, $opcaoId);
            }
            $this->banco->transactionCommit();
        } catch (\Throwable $erro) {
            $this->banco->transactionRollback();
            throw $erro;
        }
    }

    private function apontarVisita(Sugestao $sugestao, int $visita, int $opcaoId): void
    {
        if ($sugestao->lista === Lista::OrganizacoesVisitantes) {
            $this->apontarOrganizacao($sugestao, $visita, $opcaoId);

            return;
        }
        $coluna = self::COLUNA_DA_VISITA[$sugestao->lista->value]
            ?? throw new \DomainException('Esta lista não recebe sugestões.');
        $consulta = $this->banco->getQuery(true)
            ->update($this->banco->quoteName('#__centro_visitas'))
            ->set($this->banco->quoteName($coluna) . ' = :opcao')
            ->where('id = :visita')
            ->bind(':opcao', $opcaoId, ParameterType::INTEGER)
            ->bind(':visita', $visita, ParameterType::INTEGER);
        $this->banco->setQuery($consulta)->execute();
    }

    /** RN-05: a linha da organização digitada passa a apontar para a opção; o texto fica no registro. */
    private function apontarOrganizacao(Sugestao $sugestao, int $visita, int $opcaoId): void
    {
        $texto = $sugestao->texto;
        $consulta = $this->banco->getQuery(true)
            ->update($this->banco->quoteName(OrganizacoesDaVisita::TABELA))
            ->set('organizacao_id = :opcao')
            ->where('visita_id = :visita')
            ->where('organizacao_id IS NULL')
            ->where('texto = :texto')
            ->bind(':opcao', $opcaoId, ParameterType::INTEGER)
            ->bind(':visita', $visita, ParameterType::INTEGER)
            ->bind(':texto', $texto);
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
            $linha->visita_id === null ? null : (int) $linha->visita_id,
            new DateTimeImmutable((string) $linha->recebida_em, new DateTimeZone('UTC')),
            $linha->administrativo_id === null ? null : (int) $linha->administrativo_id,
            $linha->formulario === null || $linha->pedido_id === null
                ? null : new OrigemDaSugestao((string) $linha->formulario, (int) $linha->pedido_id),
        );
    }
}
