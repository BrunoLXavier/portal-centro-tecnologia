<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Infra\Acesso\RepositorioDeAcessosJoomla;
use Firjan\Component\Centro\Administrator\Infra\Cifra\CifraSodium;
use Joomla\CMS\Factory;
use Joomla\CMS\User\UserHelper;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Formulários, fase 3: dois pedidos de acesso fictícios (um "É para mim" sem área restrita e outro por um colega,
 * para a Biotecnologia, com o CPF de teste cifrado quando há chave) e uma conta fictícia do grupo Segurança, sem
 * senha conhecida. Sem arquivos: o de acordo se testa pelo envio no site.
 */
trait ComAcessosDeExemplo
{
    /** CPF de teste, com dígitos verificadores válidos; não pertence a ninguém conhecido. */
    private static string $cpfDeTeste = '12345678909';

    private function apagarAcessosDeExemplo(): void
    {
        $banco = $this->banco();
        $ids = $banco->setQuery(
            'SELECT id FROM ' . $banco->quoteName(RepositorioDeAcessosJoomla::TABELA)
            . ' WHERE email LIKE ' . $banco->quote('%' . self::DOMINIO_DOS_EMAILS)
        )->loadColumn();
        if ($ids === []) {
            return;
        }
        $lista = implode(',', array_map('intval', $ids));
        foreach ([RepositorioDeAcessosJoomla::ESCOLHAS, RepositorioDeAcessosJoomla::ARQUIVOS] as $tabela) {
            $banco->setQuery('DELETE FROM ' . $banco->quoteName($tabela) . " WHERE acesso_id IN ({$lista})")->execute();
        }
        $tabela = $banco->quoteName(RepositorioDeAcessosJoomla::TABELA);
        $banco->setQuery("DELETE FROM {$tabela} WHERE id IN ({$lista})")->execute();
    }

    /** @return int os pedidos criados */
    private function criarAcessosDeExemplo(): int
    {
        $this->criarContaDaSeguranca();
        $cifra = new CifraSodium();
        $agora = Factory::getDate()->toSql();
        $comuns = ['unidade_id' => $this->primeiraUnidade(), 'cargo_id' => $this->idDaOpcao(Lista::Cargos, 'Gerente'),
            'contratacao_id' => $this->idDaOpcao(Lista::TiposContratacao, 'Bolsista'), 'criado_em' => $agora];
        $primeiro = $this->inserir(RepositorioDeAcessosJoomla::TABELA, $comuns + [
            'nome' => 'Pessoa Exemplo A', 'email' => 'pessoa.a' . self::DOMINIO_DOS_EMAILS,
            'telefone' => '(21) 0000-0000',
            'para_mim' => 1, 'recebe_nome' => 'Pessoa Exemplo A', 'recebe_telefone' => '(21) 0000-0000',
            'cracha' => '000111', 'area_restrita_id' => $this->idDaOpcao(Lista::AreasRestritas, 'Nenhum'),
            'estado' => 'recebido',
        ]);
        $this->escolherAcesso($primeiro, Lista::AcessosComuns, 'Cancela do estacionamento');
        $segundo = $this->inserir(RepositorioDeAcessosJoomla::TABELA, $comuns + [
            'nome' => 'Pessoa Exemplo B', 'email' => 'pessoa.b' . self::DOMINIO_DOS_EMAILS, 'para_mim' => 0,
            'recebe_nome' => 'Colega Exemplo', 'recebe_telefone' => '(21) 0000-0001', 'cracha' => '000123',
            'cpf_cifrado' => $cifra->disponivel() ? $cifra->cifrar(self::$cpfDeTeste) : null,
            'cpf_resumo' => $cifra->disponivel() ? $cifra->resumo(self::$cpfDeTeste) : null,
            'cpf_finais' => $cifra->disponivel() ? substr(self::$cpfDeTeste, -2) : null,
            'area_restrita_id' => $this->idDaOpcao(Lista::AreasRestritas, 'Biotecnologia'),
            'treinamento_em' => date('Y-m-d', strtotime('-20 days')), 'estado' => 'em_andamento',
        ]);
        $this->escolherAcesso($segundo, Lista::AcessosHub, 'Portão Conecta Hub+');
        $this->escolherAcesso($segundo, Lista::AcessosComuns, 'Portão de entrada principal');

        return 2;
    }

    private function escolherAcesso(int $acesso, Lista $lista, string $opcao): void
    {
        $linha = (object) ['acesso_id' => $acesso, 'opcao_id' => $this->idDaOpcao($lista, $opcao)];
        $this->banco()->insertObject(RepositorioDeAcessosJoomla::ESCOLHAS, $linha);
    }

    /** RF-56: a conta entra no grupo Segurança; o apagarUsuariosDeExemplo a remove pelo prefixo. */
    private function criarContaDaSeguranca(): void
    {
        $grupo = (int) $this->banco()->setQuery(
            $this->banco()->getQuery(true)->select('id')->from('#__usergroups')
                ->where('title = ' . $this->banco()->quote('Segurança'))
        )->loadResult();
        if ($grupo === 0) {
            throw new RuntimeException('Rode o centro:configurar antes: falta o grupo Segurança.');
        }
        $senha = UserHelper::genRandomPassword(24);
        $usuarios = $this->modelo('com_users', 'User');
        $dados = ['name' => 'Equipe Exemplo da Segurança', 'username' => self::PREFIXO_DOS_USUARIOS . 'seguranca',
            'email' => 'seguranca' . self::DOMINIO_DOS_EMAILS, 'password' => $senha, 'password2' => $senha,
            'block' => 0, 'groups' => [$grupo]];
        if (!$usuarios->save($dados)) {
            throw new RuntimeException('Falha ao criar a conta fictícia da segurança: ' . $usuarios->getError());
        }
    }
}
