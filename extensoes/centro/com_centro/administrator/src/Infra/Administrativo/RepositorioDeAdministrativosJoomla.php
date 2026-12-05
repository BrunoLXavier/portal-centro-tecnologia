<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Administrativo;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\AdministrativoResumido;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\PedidoGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\RepositorioDeAdministrativos;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\EstadoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\MudancaDeEstadoDoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * Pedidos administrativos em #__centro_administrativos; as respostas em JSON, {"valores": {...}, "cifrados": [...]},
 * com os sensíveis já cifrados. Instantes em UTC.
 */
final class RepositorioDeAdministrativosJoomla implements RepositorioDeAdministrativos
{
    public const TABELA = '#__centro_administrativos';
    public const ANEXOS = '#__centro_administrativos_anexos';
    public const CORRECOES = '#__centro_administrativos_correcoes';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function registrar(PedidoGuardado $pedido, ?int $contaId, DateTimeImmutable $quando): int
    {
        $solicitante = $pedido->solicitante;
        $linha = (object) [
            'nome' => $solicitante->nome,
            'unidade_id' => $solicitante->unidadeId,
            'unidade_nome' => $solicitante->unidadeNome,
            'cargo_id' => $solicitante->cargoId,
            'email' => $solicitante->email,
            'telefone' => $solicitante->telefone === '' ? null : $solicitante->telefone,
            'coordenacao' => $pedido->coordenacao,
            'coordenacao_id' => $pedido->coordenacaoId,
            'tipo' => $pedido->tipo->value,
            'respostas' => json_encode(
                ['valores' => $pedido->respostas, 'cifrados' => $pedido->cifrados],
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ),
            'estado' => 'recebido',
            'conta_id' => $contaId,
            'criado_em' => self::utc($quando),
        ];
        $this->banco->insertObject(self::TABELA, $linha, 'id');

        return (int) $linha->id;
    }

    public function mudarEstado(int $numero, MudancaDeEstadoDoAdministrativo $mudanca, DateTimeImmutable $quando): void
    {
        $linha = (object) [
            'id' => $numero,
            'estado' => $mudanca->estado->value,
            'texto_financeiro' => $mudanca->texto,
            'estado_em' => self::utc($quando),
        ];
        $this->banco->updateObject(self::TABELA, $linha, 'id', true);
    }

    public function daConta(int $contaId): array
    {
        return array_map(self::resumido(...), $this->linhasDaConta($contaId, null));
    }

    public function daContaPorNumero(int $numero, int $contaId): ?AdministrativoResumido
    {
        $linhas = $this->linhasDaConta($contaId, $numero);

        return $linhas === [] ? null : self::resumido($linhas[0]);
    }

    public function respostasDe(int $numero): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select('respostas')
            ->from($this->banco->quoteName(self::TABELA))
            ->where('id = :id')
            ->bind(':id', $numero, ParameterType::INTEGER);
        $respostas = json_decode((string) $this->banco->setQuery($consulta)->loadResult(), true);
        $valores = is_array($respostas) ? ($respostas['valores'] ?? []) : [];

        return is_array($valores) ? $valores : [];
    }

    public function registrarCorrecao(int $numero, string $comentario, DateTimeImmutable $quando): int
    {
        $consulta = $this->banco->getQuery(true)
            ->select('COALESCE(MAX(rodada), 0) + 1')
            ->from($this->banco->quoteName(self::CORRECOES))
            ->where('administrativo_id = :id')
            ->bind(':id', $numero, ParameterType::INTEGER);
        $rodada = (int) $this->banco->setQuery($consulta)->loadResult();
        $correcao = (object) [
            'administrativo_id' => $numero,
            'rodada' => $rodada,
            'comentario' => $comentario === '' ? null : $comentario,
            'criado_em' => self::utc($quando),
        ];
        $this->banco->insertObject(self::CORRECOES, $correcao);
        // RN-110: volta a recebido e em destaque, como novo; o texto do financeiro fica para o histórico.
        $pedido = (object) ['id' => $numero, 'estado' => 'recebido', 'aberto_em' => null];
        $pedido->estado_em = self::utc($quando);
        $this->banco->updateObject(self::TABELA, $pedido, 'id', true);

        return $rodada;
    }

    public function apagarSensiveis(DateTimeImmutable $limite, DateTimeImmutable $quando): int
    {
        $antesDe = self::utc($limite);
        $consulta = $this->banco->getQuery(true)
            ->select(['id', 'respostas'])
            ->from($this->banco->quoteName(self::TABELA))
            ->whereIn('estado', ['concluido', 'nao_atendido'], ParameterType::STRING)
            ->where('estado_em < :limite AND dados_apagados_em IS NULL')
            ->bind(':limite', $antesDe);
        $quantos = 0;
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $linha) {
            $respostas = json_decode((string) $linha->respostas, true);
            $cifrados = is_array($respostas['cifrados'] ?? null) ? $respostas['cifrados'] : [];
            $valores = is_array($respostas['valores'] ?? null) ? $respostas['valores'] : [];
            foreach ($cifrados as $campo) {
                unset($valores[$campo]);
            }
            $novo = ['valores' => $valores, 'cifrados' => [], 'apagados' => $cifrados];
            $mudanca = (object) [
                'id' => (int) $linha->id,
                'respostas' => json_encode($novo, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'dados_apagados_em' => self::utc($quando),
            ];
            $this->banco->updateObject(self::TABELA, $mudanca, 'id');
            $quantos += $cifrados === [] ? 0 : 1;
        }

        return $quantos;
    }

    /** @return list<object> */
    private function linhasDaConta(int $contaId, ?int $numero): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['id', 'tipo', 'criado_em', 'estado', 'texto_financeiro'])
            ->from($this->banco->quoteName(self::TABELA))
            ->where('conta_id = :conta')
            ->bind(':conta', $contaId, ParameterType::INTEGER)
            ->order(['criado_em DESC', 'id DESC']);
        if ($numero !== null) {
            $consulta->where('id = :id')->bind(':id', $numero, ParameterType::INTEGER);
        }

        return array_values($this->banco->setQuery($consulta)->loadObjectList());
    }

    private static function resumido(object $linha): AdministrativoResumido
    {
        return new AdministrativoResumido(
            (int) $linha->id,
            TipoAdministrativo::from((string) $linha->tipo),
            new DateTimeImmutable((string) $linha->criado_em, new DateTimeZone('UTC')),
            EstadoAdministrativo::from((string) $linha->estado),
            $linha->texto_financeiro === null ? null : (string) $linha->texto_financeiro,
        );
    }

    private static function utc(DateTimeImmutable $quando): string
    {
        return $quando->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
