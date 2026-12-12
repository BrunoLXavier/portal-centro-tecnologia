<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Contas;

use Firjan\Component\Centro\Administrator\Aplicacao\Contas\ContaDoSite;
use Firjan\Component\Centro\Administrator\Aplicacao\Contas\ContasDoSite;
use Firjan\Component\Centro\Administrator\Aplicacao\Contas\FalhaNaEntrada;
use Firjan\Component\Centro\Administrator\Dominio\Contas\IdentidadeMicrosoft;
use Joomla\CMS\Factory;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/** As contas do Joomla (`#__users`) e a ligação com o Entra em `#__centro_contas_microsoft` (RN-175, RN-177). */
final class ContasDoSiteJoomla implements ContasDoSite
{
    /** O grupo Registrado da instalação do Joomla. */
    private const REGISTRADO = 2;

    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function porOid(string $oid): ?ContaDoSite
    {
        return $this->uma('l.oid', $oid);
    }

    public function porEmail(string $email): ?ContaDoSite
    {
        return $this->uma('LOWER(u.email)', mb_strtolower(trim($email)));
    }

    public function ligar(int $conta, string $oid): void
    {
        $banco = $this->banco;
        $banco->setQuery(
            $banco->getQuery(true)->delete('#__centro_contas_microsoft')
                ->where('(' . $banco->quoteName('oid') . ' = :oid OR ' . $banco->quoteName('user_id') . ' = :conta)')
                ->bind(':oid', $oid)->bind(':conta', $conta, ParameterType::INTEGER)
        )->execute();
        $linha = (object) ['user_id' => $conta, 'oid' => $oid, 'ligada_em' => Factory::getDate()->toSql()];
        $banco->insertObject('#__centro_contas_microsoft', $linha);
        $this->encerrarSessoes($conta);
    }

    /**
     * RN-202: a conta que passa a ser de quem entrou pela Microsoft não fica aberta em outro navegador, nem pela
     * sessão nem pelo "Permanecer conectado" de quem a usava antes.
     */
    private function encerrarSessoes(int $conta): void
    {
        $banco = $this->banco;
        $banco->setQuery(
            $banco->getQuery(true)->delete('#__session')
                ->where($banco->quoteName('userid') . ' = :conta')->bind(':conta', $conta, ParameterType::INTEGER)
        )->execute();
        $consulta = $banco->getQuery(true)->select($banco->quoteName('username'))->from('#__users')
            ->where($banco->quoteName('id') . ' = :conta')->bind(':conta', $conta, ParameterType::INTEGER);
        $usuario = (string) $banco->setQuery($consulta)->loadResult();
        $banco->setQuery(
            $banco->getQuery(true)->delete('#__user_keys')
                ->where($banco->quoteName('user_id') . ' = :usuario')->bind(':usuario', $usuario)
        )->execute();
    }

    public function criar(IdentidadeMicrosoft $identidade): int
    {
        $usuario = new User();
        $dados = [
            'name' => $identidade->nome,
            'username' => $identidade->email,
            'email' => $identidade->email,
            'groups' => [self::REGISTRADO],
            'block' => 0,
            'requireReset' => 0,
        ];
        if (!$usuario->bind($dados) || !$usuario->save()) {
            throw new FalhaNaEntrada('Não foi possível criar a conta: ' . $usuario->getError());
        }

        return (int) $usuario->id;
    }

    /**
     * Grava direto na tabela: o User::save() de quem ainda não entrou recusa mexer em conta de superusuário, e a
     * conta de superusuário com e-mail @firjan.com.br ficaria sem entrar no site (RN-176).
     */
    public function atualizar(int $conta, IdentidadeMicrosoft $identidade): void
    {
        $banco = $this->banco;
        $email = $identidade->email;
        $outra = $banco->getQuery(true)->select('COUNT(*)')->from('#__users')
            ->where('LOWER(' . $banco->quoteName('email') . ') = :email')
            ->where($banco->quoteName('id') . ' <> :conta')
            ->bind(':email', $email)->bind(':conta', $conta, ParameterType::INTEGER);
        if ((int) $banco->setQuery($outra)->loadResult() > 0) {
            throw new FalhaNaEntrada('O e-mail da Microsoft já é de outra conta do site (conta ' . $conta . ').');
        }
        $linha = (object) ['id' => $conta, 'name' => $identidade->nome, 'email' => $identidade->email];
        $banco->updateObject('#__users', $linha, 'id');
    }

    /** RN-177: a conta entra pela Microsoft, e nome e e-mail vêm de lá. */
    public function ligada(int $conta): bool
    {
        $banco = $this->banco;
        $consulta = $banco->getQuery(true)->select('COUNT(*)')->from('#__centro_contas_microsoft')
            ->where($banco->quoteName('user_id') . ' = :conta')->bind(':conta', $conta, ParameterType::INTEGER);

        return (int) $banco->setQuery($consulta)->loadResult() > 0;
    }

    private function uma(string $coluna, string $valor): ?ContaDoSite
    {
        $banco = $this->banco;
        $consulta = $banco->getQuery(true)
            ->select(['u.id', 'u.block', 'l.oid'])
            ->from($banco->quoteName('#__users', 'u'))
            ->join('LEFT', $banco->quoteName('#__centro_contas_microsoft', 'l'), 'l.user_id = u.id')
            ->where($coluna . ' = :valor')
            ->bind(':valor', $valor)
            ->setLimit(1);
        $linha = $banco->setQuery($consulta)->loadObject();
        if ($linha === null) {
            return null;
        }

        $oid = $linha->oid === null ? null : (string) $linha->oid;

        return new ContaDoSite((int) $linha->id, (int) $linha->block === 1, $oid);
    }
}
