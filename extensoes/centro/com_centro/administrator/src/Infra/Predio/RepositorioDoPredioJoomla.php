<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Predio;

use Firjan\Component\Centro\Administrator\Aplicacao\Predio\RepositorioDoPredio;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Predio\CentrosDeCusto;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenador;
use Firjan\Component\Centro\Administrator\Dominio\Predio\LigacaoDeCentroDeCusto;
use Firjan\Component\Centro\Administrator\Dominio\Predio\TipoDeUnidade;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Unidade;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * Unidades e coordenadores nas tabelas #__centro_unidades e #__centro_coordenadores; os centros de custo de cada um em
 * #__centro_centros_custo_ligacoes, com a opção da lista Centros de custo.
 */
final class RepositorioDoPredioJoomla implements RepositorioDoPredio
{
    public const UNIDADES = '#__centro_unidades';
    public const COORDENADORES = '#__centro_coordenadores';
    public const LIGACOES = '#__centro_centros_custo_ligacoes';
    private const COLUNA_DO_DONO = [self::UNIDADE => 'unidade_id', self::GESTOR => 'coordenador_id'];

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
            ->select(['unidade_id', 'nome', 'email', 'ramal', 'celular', 'whatsapp'])
            ->from($this->banco->quoteName(self::COORDENADORES))
            ->order(['ordem ASC', 'nome ASC']);

        return array_values(array_map(
            static fn (object $linha): Coordenador => new Coordenador(
                (int) $linha->unidade_id,
                (string) $linha->nome,
                (string) $linha->email,
                (string) $linha->ramal,
                (string) $linha->celular,
                (string) $linha->whatsapp
            ),
            $this->banco->setQuery($consulta)->loadObjectList()
        ));
    }

    /** @return array<int, list<string>> */
    public function coordenacoesPorUnidade(): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['unidade_id', 'coordenacao'])
            ->from($this->banco->quoteName(self::COORDENADORES))
            ->where("coordenacao <> ''")
            ->order(['ordem ASC', 'nome ASC']);
        $porUnidade = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $linha) {
            $unidade = (int) $linha->unidade_id;
            $porUnidade[$unidade] ??= [];
            if (!in_array((string) $linha->coordenacao, $porUnidade[$unidade], true)) {
                $porUnidade[$unidade][] = (string) $linha->coordenacao;
            }
        }

        return $porUnidade;
    }

    public function centrosDeCusto(): CentrosDeCusto
    {
        $banco = $this->banco;
        $lista = Lista::CentrosCusto->value;
        $consulta = $banco->getQuery(true)
            ->select(['l.opcao_id', 'COALESCE(l.unidade_id, c.unidade_id) AS unidade_id', 'l.coordenador_id'])
            ->select('COALESCE(c.coordenacao, ' . $banco->quote('') . ') AS coordenacao')
            ->from($banco->quoteName(self::LIGACOES, 'l'))
            ->join('INNER', $banco->quoteName('#__centro_opcoes', 'o'), 'o.id = l.opcao_id')
            ->join('LEFT', $banco->quoteName(self::COORDENADORES, 'c'), 'c.id = l.coordenador_id')
            ->where('o.lista = :lista')
            ->where('o.ativa = 1')
            ->bind(':lista', $lista)
            ->order(['o.ordem ASC', 'o.nome ASC', 'l.id ASC']);

        return new CentrosDeCusto(array_values(array_map(
            static fn (object $linha): LigacaoDeCentroDeCusto => new LigacaoDeCentroDeCusto(
                (int) $linha->opcao_id,
                (int) $linha->unidade_id,
                $linha->coordenador_id !== null,
                (string) $linha->coordenacao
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
