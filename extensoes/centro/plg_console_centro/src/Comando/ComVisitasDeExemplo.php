<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DadosDaVisita;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RepositorioDeVisitasJoomla;
use Joomla\Database\DatabaseInterface;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Doze visitas fictícias na semana corrente, com dois conflitos: entre aprovadas (quinta, Sala Conecta) e entre
 * aprovada e solicitada (quinta, Sala do Conselho). O e-mail no domínio exemplo.invalid marca as fictícias.
 */
trait ComVisitasDeExemplo
{
    private const DOMINIO_DOS_EMAILS = '@exemplo.invalid';

    /**
     * Dia da semana (0 = segunda), início, fim, organização, sala, estado, origem, pessoa, cargo, motivo e se já
     * foi aberta pela administração.
     */
    private const VISITAS = [
        [
            0, '08:00', '12:00',
            'Laboratório universitário parceiro', 'Sala do Conselho', 'aprovada', 'administracao',
            'A', 'Pesquisador', null, true,
        ],
        [
            0, '14:00', '16:00',
            'Empresa do setor de energia', 'Sala Conecta', 'aprovada', 'site',
            'B', 'Analista', null, true,
        ],
        [
            1, '09:00', '10:30',
            'Secretaria estadual de ciência', 'Sala GRT', 'solicitada', 'site',
            'C', 'Coordenador', null, false,
        ],
        [
            1, '15:00', '17:00',
            'Empresa do setor têxtil', 'Sala do Conselho', 'cancelada', 'administracao',
            'A', 'Pesquisador', 'Cancelado pelo solicitante', true,
        ],
        [
            2, '10:00', '11:30',
            'Empresa do setor têxtil', 'Sala Conecta', 'aprovada', 'administracao',
            'D', 'Gerente', null, true,
        ],
        [
            2, '10:00', '12:00',
            'Secretaria estadual de ciência', 'Sala GRT', 'aprovada', 'administracao',
            'B', 'Analista', null, true,
        ],
        [
            3, '14:30', '17:00',
            'Empresa do setor de energia', 'Sala Conecta', 'aprovada', 'site',
            'C', 'Coordenador', null, true,
        ],
        [
            3, '16:00', '17:30',
            'Laboratório universitário parceiro', 'Sala Conecta', 'aprovada', 'administracao',
            'D', 'Gerente', null, true,
        ],
        [
            3, '09:00', '11:00',
            'Secretaria estadual de ciência', 'Sala do Conselho', 'aprovada', 'administracao',
            'E', 'Pesquisador', null, true,
        ],
        [
            3, '09:30', '10:30',
            'Empresa do setor têxtil', 'Sala do Conselho', 'solicitada', 'site',
            'F', 'Coordenador', null, false,
        ],
        [
            4, '09:00', '11:00',
            'Laboratório universitário parceiro', 'Inovateca', 'recusada', 'site',
            'E', 'Pesquisador', 'Sala indisponível no horário', true,
        ],
        [
            4, '13:00', '14:00',
            'Empresa do setor de energia', null, 'solicitada', 'site',
            'B', 'Analista', null, false,
        ],
    ];

    abstract private function banco(): DatabaseInterface;

    private function apagarVisitasDeExemplo(): int
    {
        $banco = $this->banco();
        $padrao = '%' . self::DOMINIO_DOS_EMAILS;
        $consulta = $banco->getQuery(true)
            ->delete($banco->quoteName(RepositorioDeVisitasJoomla::TABELA))
            ->where('email LIKE :padrao')
            ->bind(':padrao', $padrao);
        $banco->setQuery($consulta)->execute();

        return $banco->getAffectedRows();
    }

    private function criarVisitasDeExemplo(): int
    {
        $componente = CentroComponent::instancia();
        $segunda = $componente->relogio()->agora()->modify('monday this week');
        $repositorio = $componente->repositorioDeVisitas();
        foreach (self::VISITAS as $visita) {
            [$dia, $inicio, $fim, $organizacao, $sala, $estado, $origem, $pessoa, $cargo, $motivo, $aberta] = $visita;
            $id = $repositorio->registrar(new DadosDaVisita([
                'inicio_em' => $segunda->modify("+{$dia} days")->format('Y-m-d') . " {$inicio}",
                'fim_em' => $segunda->modify("+{$dia} days")->format('Y-m-d') . " {$fim}",
                'estado' => $estado,
                'sala_id' => $sala === null ? null : $this->idDaOpcao(Lista::Salas, $sala),
                'organizacoes' => [$this->idDaOpcao(Lista::OrganizacoesVisitantes, $organizacao)],
                'objetivo_id' => $this->idDaOpcao(Lista::ObjetivosVisita, 'Reunião de projeto'),
                'tipo_solicitacao_id' => $this->idDaOpcao(Lista::TiposSolicitacao, 'Visita técnica'),
                'unidade_id' => $this->primeiraUnidade(),
                'motivo_id' => $motivo === null ? null : $this->idDaOpcao(Lista::MotivosRecusaCancelamento, $motivo),
                'demandante' => "Pessoa Exemplo {$pessoa}",
                'cargo_id' => $this->idDaOpcao(Lista::Cargos, $cargo),
                'email' => 'pessoa.' . strtolower($pessoa) . self::DOMINIO_DOS_EMAILS,
            ]), OrigemVisita::from($origem));
            if ($aberta && $origem === 'site') {
                $this->marcarAberta($id);
            }
        }

        return count(self::VISITAS);
    }

    private function idDaOpcao(Lista $lista, string $nome): int
    {
        foreach (CentroComponent::instancia()->repositorioDeOpcoes()->todas($lista) as $opcao) {
            if ($opcao->nome === $nome) {
                return (int) $opcao->id;
            }
        }
        throw new RuntimeException("A opção \"{$nome}\" não existe na lista {$lista->value}. Rode centro:configurar.");
    }

    /** A unidade solicitante vem de "Quem está no prédio" (chamado 59); o centro:configurar cria as iniciais. */
    private function primeiraUnidade(): int
    {
        $banco = $this->banco();
        $consulta = $banco->getQuery(true)
            ->select('id')
            ->from($banco->quoteName(RepositorioDoPredioJoomla::UNIDADES))
            ->order(['ordem ASC', 'id ASC']);
        $id = (int) $banco->setQuery($consulta, 0, 1)->loadResult();
        if ($id === 0) {
            throw new RuntimeException('Não há unidades em "Quem está no prédio". Rode centro:configurar.');
        }

        return $id;
    }

    private function marcarAberta(int $id): void
    {
        $linha = (object) ['id' => $id, 'aberta_em' => gmdate('Y-m-d H:i:s')];
        $this->banco()->updateObject(RepositorioDeVisitasJoomla::TABELA, $linha, 'id');
    }
}
