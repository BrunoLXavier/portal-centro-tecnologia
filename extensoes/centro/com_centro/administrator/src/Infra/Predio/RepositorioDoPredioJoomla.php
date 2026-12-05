<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Predio;

use Firjan\Component\Centro\Administrator\Aplicacao\Predio\RepositorioDoPredio;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Predio\CargoDeGestor;
use Firjan\Component\Centro\Administrator\Dominio\Predio\CentrosDeCusto;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenacao;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenador;
use Firjan\Component\Centro\Administrator\Dominio\Predio\LigacaoDeCentroDeCusto;
use Firjan\Component\Centro\Administrator\Dominio\Predio\TipoDeUnidade;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Unidade;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * Unidades, gestores e coordenações nas tabelas #__centro_unidades, #__centro_coordenadores e #__centro_coordenacoes
 * (com os gestores em #__centro_coordenacoes_gestores); os centros de custo das unidades e das coordenações em
 * #__centro_centros_custo_ligacoes, com a opção da lista Centros de custo.
 */
final class RepositorioDoPredioJoomla implements RepositorioDoPredio
{
    public const UNIDADES = '#__centro_unidades';
    public const COORDENADORES = '#__centro_coordenadores';
    public const COORDENACOES = '#__centro_coordenacoes';
    public const GESTORES_DAS_COORDENACOES = '#__centro_coordenacoes_gestores';
    public const LIGACOES = '#__centro_centros_custo_ligacoes';
    private const COLUNA_DO_DONO = [self::UNIDADE => 'unidade_id', self::COORDENACAO => 'coordenacao_id'];

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    /** @return list<Unidade> */
    public function unidadesPublicadas(): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['id', 'nome', 'tipo', 'competencias'])
            ->from($this->banco->quoteName(self::UNIDADES))
            ->where('publicada = 1')
            ->order(['ordem ASC', 'id ASC']);
        $unidades = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $linha) {
            $tipo = TipoDeUnidade::tryFrom((string) $linha->tipo);
            if ($tipo !== null) {
                $competencias = (string) $linha->competencias;
                $unidades[] = new Unidade((int) $linha->id, (string) $linha->nome, $tipo, $competencias);
            }
        }

        return $unidades;
    }

    /** @return list<Coordenador> */
    public function coordenadores(): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['id', 'unidade_id', 'nome', 'email', 'ramal', 'celular', 'whatsapp', 'destaque', 'cargo'])
            ->from($this->banco->quoteName(self::COORDENADORES))
            ->order(['ordem ASC', 'nome ASC']);

        return array_values(array_map(
            static fn (object $linha): Coordenador => new Coordenador(
                (int) $linha->unidade_id,
                (string) $linha->nome,
                (string) $linha->email,
                (string) $linha->ramal,
                (string) $linha->celular,
                (string) $linha->whatsapp,
                (int) $linha->id,
                (bool) $linha->destaque,
                CargoDeGestor::tryFrom((string) $linha->cargo) ?? CargoDeGestor::Coordenador
            ),
            $this->banco->setQuery($consulta)->loadObjectList()
        ));
    }

    /** @return list<Coordenacao> */
    public function coordenacoes(): array
    {
        $banco = $this->banco;
        $consulta = $banco->getQuery(true)
            ->select(['c.id', 'c.unidade_id', 'c.nome'])
            ->select('GROUP_CONCAT(g.coordenador_id ORDER BY d.ordem, d.nome) AS gestores')
            ->from($banco->quoteName(self::COORDENACOES, 'c'))
            ->join('LEFT', $banco->quoteName(self::GESTORES_DAS_COORDENACOES, 'g'), 'g.coordenacao_id = c.id')
            ->join('LEFT', $banco->quoteName(self::COORDENADORES, 'd'), 'd.id = g.coordenador_id')
            ->group(['c.id', 'c.unidade_id', 'c.nome', 'c.ordem'])
            ->order(['c.ordem ASC', 'c.nome ASC']);

        return array_values(array_map(
            static fn (object $linha): Coordenacao => new Coordenacao(
                (int) $linha->id,
                $linha->unidade_id === null ? null : (int) $linha->unidade_id,
                (string) $linha->nome,
                $linha->gestores === null ? [] : array_map('intval', explode(',', (string) $linha->gestores))
            ),
            $banco->setQuery($consulta)->loadObjectList()
        ));
    }

    /** @return array<int, array<int, string>> */
    public function coordenacoesPorUnidade(): array
    {
        $porUnidade = [];
        foreach ($this->coordenacoes() as $coordenacao) {
            if ($coordenacao->unidadeId !== null) {
                $porUnidade[$coordenacao->unidadeId][$coordenacao->id] = $coordenacao->nome;
            }
        }

        return $porUnidade;
    }

    public function centrosDeCusto(): CentrosDeCusto
    {
        $banco = $this->banco;
        $lista = Lista::CentrosCusto->value;
        $consulta = $banco->getQuery(true)
            ->select(['l.opcao_id', 'COALESCE(l.unidade_id, c.unidade_id) AS unidade_id', 'l.coordenacao_id'])
            ->from($banco->quoteName(self::LIGACOES, 'l'))
            ->join('INNER', $banco->quoteName('#__centro_opcoes', 'o'), 'o.id = l.opcao_id')
            ->join('LEFT', $banco->quoteName(self::COORDENACOES, 'c'), 'c.id = l.coordenacao_id')
            ->where('o.lista = :lista')
            ->where('o.ativa = 1')
            ->bind(':lista', $lista)
            ->order(['o.ordem ASC', 'o.nome ASC', 'l.id ASC']);

        return new CentrosDeCusto(array_values(array_map(
            static fn (object $linha): LigacaoDeCentroDeCusto => new LigacaoDeCentroDeCusto(
                (int) $linha->opcao_id,
                $linha->unidade_id === null ? null : (int) $linha->unidade_id,
                $linha->coordenacao_id === null ? null : (int) $linha->coordenacao_id
            ),
            $banco->setQuery($consulta)->loadObjectList()
        )));
    }

    /** @return list<int> */
    public function centrosDeCustoLigados(string $dono, int $id): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select('opcao_id')
            ->from($this->banco->quoteName(self::LIGACOES))
            ->where($this->banco->quoteName(self::COLUNA_DO_DONO[$dono]) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER)
            ->order('id ASC');

        return array_values(array_map('intval', $this->banco->setQuery($consulta)->loadColumn()));
    }

    /** @param list<int> $opcoes */
    public function salvarCentrosDeCusto(string $dono, int $id, array $opcoes): void
    {
        $coluna = self::COLUNA_DO_DONO[$dono];
        $apagar = $this->banco->getQuery(true)
            ->delete($this->banco->quoteName(self::LIGACOES))
            ->where($this->banco->quoteName($coluna) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->banco->setQuery($apagar)->execute();
        foreach (array_unique($opcoes) as $opcao) {
            $linha = (object) ['opcao_id' => $opcao, $coluna => $id];
            $this->banco->insertObject(self::LIGACOES, $linha);
        }
    }
}
