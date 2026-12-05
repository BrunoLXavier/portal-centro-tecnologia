<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Acesso;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\AcessoResumido;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\CpfGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\PedidoDeAcesso;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\RepositorioDeAcessos;
use Firjan\Component\Centro\Administrator\Dominio\Acesso\EstadoAcesso;
use Firjan\Component\Centro\Administrator\Dominio\Acesso\MudancaDeEstadoDoAcesso;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Pedidos de acesso em #__centro_acessos; o CPF já vem cifrado e os instantes ficam em UTC. */
final class RepositorioDeAcessosJoomla implements RepositorioDeAcessos
{
    public const TABELA = '#__centro_acessos';
    public const ESCOLHAS = '#__centro_acessos_escolhas';
    public const ARQUIVOS = '#__centro_acessos_arquivos';

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function gravar(PedidoDeAcesso $pedido, CpfGuardado $cpf, ?int $contaId, DateTimeImmutable $quando): int
    {
        $linha = (object) ($pedido->solicitante->paraColunas() + [
            'para_mim' => (int) $pedido->paraMim,
            'recebe_nome' => $pedido->recebeNome,
            'recebe_telefone' => $pedido->recebeTelefone,
            'cpf_cifrado' => $cpf->cifrado,
            'cpf_resumo' => $cpf->resumo,
            'cpf_finais' => $cpf->finais,
            'cracha' => $pedido->cracha,
            'contratacao_id' => $pedido->contratacaoId,
            'area_restrita_id' => $pedido->areaRestritaId,
            'treinamento_em' => $pedido->treinamento === '' ? null : $pedido->treinamento,
            'estado' => EstadoAcesso::Recebido->value,
            'conta_id' => $contaId,
            'criado_em' => self::utc($quando),
        ]);
        $this->banco->insertObject(self::TABELA, $linha, 'id');
        $numero = (int) $linha->id;
        foreach ([...$pedido->hub, ...$pedido->comuns] as $opcao) {
            $escolha = (object) ['acesso_id' => $numero, 'opcao_id' => $opcao];
            $this->banco->insertObject(self::ESCOLHAS, $escolha);
        }

        return $numero;
    }

    public function mudarEstado(int $numero, MudancaDeEstadoDoAcesso $mudanca, DateTimeImmutable $quando): void
    {
        $linha = (object) [
            'id' => $numero,
            'estado' => $mudanca->estado->value,
            'motivo' => $mudanca->motivo,
            'estado_em' => self::utc($quando),
        ];
        $this->banco->updateObject(self::TABELA, $linha, 'id', true);
    }

    public function daConta(int $contaId): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['id', 'recebe_nome', 'area_restrita_id', 'estado', 'motivo', 'criado_em'])
            ->from($this->banco->quoteName(self::TABELA))
            ->where('conta_id = :conta')
            ->bind(':conta', $contaId, ParameterType::INTEGER)
            ->order(['criado_em DESC', 'id DESC']);
        $linhas = $this->banco->setQuery($consulta)->loadObjectList();

        return array_map(
            fn (object $linha): AcessoResumido => new AcessoResumido(
                (int) $linha->id,
                (string) $linha->recebe_nome,
                $this->nomesPedidos((int) $linha->id, (int) $linha->area_restrita_id),
                EstadoAcesso::from((string) $linha->estado),
                $linha->motivo === null ? null : (string) $linha->motivo,
                (string) $linha->criado_em,
            ),
            $linhas
        );
    }

    public function vencidos(DateTimeImmutable $limite): array
    {
        $encerrados = [EstadoAcesso::Liberado->value, EstadoAcesso::NaoAtendido->value];
        $quando = self::utc($limite);
        $consulta = $this->banco->getQuery(true)
            ->select('id')
            ->from($this->banco->quoteName(self::TABELA))
            ->whereIn($this->banco->quoteName('estado'), $encerrados, ParameterType::STRING)
            ->where('estado_em < :limite AND dados_apagados_em IS NULL')
            ->bind(':limite', $quando);

        return array_map('intval', $this->banco->setQuery($consulta)->loadColumn());
    }

    /** @return list<string> */
    public function apagarDados(int $numero, DateTimeImmutable $quando): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select('arquivo')
            ->from($this->banco->quoteName(self::ARQUIVOS))
            ->where('acesso_id = :id')
            ->bind(':id', $numero, ParameterType::INTEGER);
        $arquivos = array_map('strval', $this->banco->setQuery($consulta)->loadColumn());
        $apagar = $this->banco->getQuery(true)
            ->delete($this->banco->quoteName(self::ARQUIVOS))
            ->where('acesso_id = :id')
            ->bind(':id', $numero, ParameterType::INTEGER);
        $this->banco->setQuery($apagar)->execute();
        $linha = (object) [
            'id' => $numero,
            'cpf_cifrado' => null,
            'cpf_resumo' => null,
            'cpf_finais' => null,
            'dados_apagados_em' => self::utc($quando),
        ];
        $this->banco->updateObject(self::TABELA, $linha, 'id', true);

        return $arquivos;
    }

    /** @return list<string> as opções de Hub+ e de áreas comuns, e a área restrita, na ordem das listas */
    private function nomesPedidos(int $numero, int $areaRestrita): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select('o.nome')
            ->from($this->banco->quoteName('#__centro_opcoes', 'o'))
            ->join('LEFT', $this->banco->quoteName(self::ESCOLHAS, 'e'), 'e.opcao_id = o.id AND e.acesso_id = :id')
            ->where('(e.acesso_id IS NOT NULL OR o.id = :area)')
            ->bind(':id', $numero, ParameterType::INTEGER)
            ->bind(':area', $areaRestrita, ParameterType::INTEGER)
            ->order(['o.lista', 'o.ordem']);

        return array_map('strval', $this->banco->setQuery($consulta)->loadColumn());
    }

    private static function utc(DateTimeImmutable $quando): string
    {
        return $quando->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
