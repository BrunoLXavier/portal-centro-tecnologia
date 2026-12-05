<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RepositorioDeOpcoes;
use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante;
use Firjan\Component\Centro\Administrator\Aplicacao\Predio\CargoNaConta;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * Os campos "Cargo" (tela 29), "Unidade" (RN-95, achado 90), "Coordenação" (RN-144) e "Telefone" (RN-131) do
 * perfil, que os formulários do site trazem preenchidos (RN-22, RN-37, RN-55). Cargo e coordenação de quem é gestor
 * vêm da ficha dele (RN-145).
 */
final class Perfil
{
    /**
     * O ID da opção da lista Cargos que vale para a conta (RN-145), ou nulo: sem ficha de gestor, o do perfil, se não
     * for Coordenador nem Gerente; com ficha, a opção ativa com o nome do cargo dela.
     */
    public static function cargo(int $usuarioId): ?string
    {
        $daConta = self::cargoNaConta($usuarioId);
        $cargo = $daConta->cargo;
        if (!$daConta->ehGestor) {
            return $cargo === null ? null : (string) (int) self::valor($usuarioId, 'cargo');
        }
        foreach ($cargo === null ? [] : self::opcoes()->ativas(Lista::Cargos) as $opcao) {
            if (mb_strtolower($opcao->nome) === mb_strtolower($cargo)) {
                return (string) $opcao->id;
            }
        }

        return null;
    }

    /** RN-145: o cargo e a coordenação da ficha do gestor com o e-mail da conta ou, sem ficha, o cargo do perfil. */
    public static function cargoNaConta(int $usuarioId): CargoNaConta
    {
        $email = (string) Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($usuarioId)->email;
        $id = (int) self::valor($usuarioId, 'cargo');
        $doPerfil = $id > 0 ? self::opcoes()->opcao($id)?->nome : null;

        return CentroComponent::instancia()->predio()->cargoDaConta()->executar($email, $doPerfil);
    }

    /**
     * RN-144: a coordenação da conta no nome do campo do Pedido administrativo; vazio quando não há.
     *
     * @return array<string, string>
     */
    public static function coordenacao(int $usuarioId): array
    {
        $daConta = self::cargoNaConta($usuarioId);
        $coordenacao = $daConta->ehGestor ? $daConta->coordenacaoId : (int) self::valor($usuarioId, 'coordenacao');

        return (int) $coordenacao > 0 ? ['coordenacao' => (string) $coordenacao] : [];
    }

    /**
     * A unidade do perfil nos nomes do bloco Solicitante: o ID, ou "Outra" com o texto. Vazio quando não há.
     *
     * @return array<string, string>
     */
    public static function unidade(int $usuarioId): array
    {
        $unidade = (string) self::valor($usuarioId, 'unidade');
        if ($unidade === Solicitante::OUTRA) {
            return ['unidade_id' => $unidade, 'unidade_nome' => (string) self::valor($usuarioId, 'unidade-outra')];
        }

        return (int) $unidade > 0 ? ['unidade_id' => $unidade] : [];
    }

    /**
     * RN-131: o telefone do perfil no nome do bloco Solicitante; vazio quando não há.
     *
     * @return array<string, string>
     */
    public static function telefone(int $usuarioId): array
    {
        $telefone = trim((string) self::valor($usuarioId, 'telefone'));

        return $telefone === '' ? [] : ['telefone' => $telefone];
    }

    private static function opcoes(): RepositorioDeOpcoes
    {
        return CentroComponent::instancia()->repositorioDeOpcoes();
    }

    private static function valor(int $usuarioId, string $campo): ?string
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $consulta = $banco->getQuery(true)
            ->select('v.value')
            ->from($banco->quoteName('#__fields_values', 'v'))
            ->join('INNER', $banco->quoteName('#__fields', 'f'), 'f.id = v.field_id')
            ->where("f.context = 'com_users.user'")
            ->where('f.name = :campo')
            ->where('v.item_id = :usuario')
            ->bind(':campo', $campo)
            ->bind(':usuario', $usuarioId, ParameterType::INTEGER);
        $valor = $banco->setQuery($consulta)->loadResult();

        return $valor === null ? null : (string) $valor;
    }
}
