<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Infra\Manutencao\RepositorioDeManutencaoJoomla;
use Joomla\CMS\Factory;
use Joomla\CMS\User\UserHelper;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Formulários, fase 2: dois pedidos de manutenção fictícios (um urgente predial e um de laboratório não atendido,
 * com motivo) e uma conta fictícia do grupo Manutenção, sem senha conhecida: a administração define uma para testar.
 */
trait ComManutencaoDeExemplo
{
    private function apagarManutencoesDeExemplo(): void
    {
        $banco = $this->banco();
        $banco->setQuery(
            'DELETE FROM ' . $banco->quoteName(RepositorioDeManutencaoJoomla::TABELA)
            . ' WHERE email LIKE ' . $banco->quote('%' . self::DOMINIO_DOS_EMAILS)
        )->execute();
    }

    /** @return int os pedidos criados */
    private function criarManutencoesDeExemplo(): int
    {
        $conta = $this->criarContaDaManutencao();
        $agora = Factory::getDate()->toSql();
        $comuns = ['unidade_id' => $this->primeiraUnidade(), 'cargo_id' => $this->idDaOpcao(Lista::Cargos, 'Gerente'),
            'criado_em' => $agora];
        $this->inserir(RepositorioDeManutencaoJoomla::TABELA, $comuns + [
            'nome' => 'Pessoa Exemplo M', 'email' => 'pessoa.m' . self::DOMINIO_DOS_EMAILS, 'tipo' => 'predial',
            'descricao' => 'Ar-condicionado da sala fictícia pingando sobre a bancada.', 'prioridade' => 'urgente',
            'justificativa' => 'Risco de dano ao equipamento.', 'estado' => 'recebido',
        ]);
        $this->inserir(RepositorioDeManutencaoJoomla::TABELA, $comuns + [
            'nome' => 'Pessoa Exemplo N', 'email' => 'pessoa.n' . self::DOMINIO_DOS_EMAILS, 'tipo' => 'laboratorio',
            'descricao' => 'Ponto de rede na sala fictícia sem sinal.', 'prioridade' => 'media',
            'estado' => 'nao_atendido', 'motivo' => 'Cabeamento é com o Service Desk. Abra um chamado lá.',
            'conta_id' => $conta, 'estado_em' => $agora,
        ]);

        return 2;
    }

    /** RF-15: a conta entra no grupo Manutenção; o apagarUsuariosDeExemplo a remove pelo prefixo. */
    private function criarContaDaManutencao(): int
    {
        $grupo = (int) $this->banco()->setQuery(
            $this->banco()->getQuery(true)->select('id')->from('#__usergroups')
                ->where('title = ' . $this->banco()->quote('Manutenção'))
        )->loadResult();
        if ($grupo === 0) {
            throw new RuntimeException('Rode o centro:configurar antes: falta o grupo Manutenção.');
        }
        $senha = UserHelper::genRandomPassword(24);
        $usuarios = $this->modelo('com_users', 'User');
        $dados = ['name' => 'Equipe Exemplo da Manutenção', 'username' => self::PREFIXO_DOS_USUARIOS . 'manutencao',
            'email' => 'manutencao' . self::DOMINIO_DOS_EMAILS, 'password' => $senha, 'password2' => $senha,
            'block' => 0, 'groups' => [$grupo]];
        if (!$usuarios->save($dados)) {
            throw new RuntimeException('Falha ao criar a conta fictícia da manutenção: ' . $usuarios->getError());
        }

        return (int) $usuarios->getState('user.id');
    }
}
