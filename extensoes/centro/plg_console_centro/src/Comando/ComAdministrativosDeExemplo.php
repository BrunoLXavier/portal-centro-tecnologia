<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Infra\Administrativo\RepositorioDeAdministrativosJoomla;
use Joomla\CMS\Factory;

\defined('_JEXEC') or die;

/**
 * Formulários, fase 5: dois pedidos administrativos fictícios, um de Correios recebido e um de Malote aguardando
 * correção, sem anexos e sem dados sensíveis. Os dois têm e-mail em exemplo.invalid, que é por onde se apagam.
 */
trait ComAdministrativosDeExemplo
{
    private function apagarAdministrativosDeExemplo(): void
    {
        $banco = $this->banco();
        $ids = $banco->setQuery(
            'SELECT id FROM ' . $banco->quoteName(RepositorioDeAdministrativosJoomla::TABELA)
            . ' WHERE email LIKE ' . $banco->quote('%' . self::DOMINIO_DOS_EMAILS)
        )->loadColumn();
        if ($ids === []) {
            return;
        }
        $lista = implode(',', array_map('intval', $ids));
        $filhas = [RepositorioDeAdministrativosJoomla::ANEXOS, RepositorioDeAdministrativosJoomla::CORRECOES];
        foreach ($filhas as $tabela) {
            $banco->setQuery('DELETE FROM ' . $banco->quoteName($tabela) . " WHERE administrativo_id IN ({$lista})")
                ->execute();
        }
        $tabela = $banco->quoteName(RepositorioDeAdministrativosJoomla::TABELA);
        $banco->setQuery("DELETE FROM {$tabela} WHERE id IN ({$lista})")->execute();
    }

    /** @return int os pedidos criados */
    private function criarAdministrativosDeExemplo(): int
    {
        $plataformas = $this->banco()->setQuery(
            'SELECT id FROM ' . $this->banco()->quoteName('#__centro_opcoes') . ' WHERE lista = '
            . $this->banco()->quote(Lista::Plataformas->value) . ' AND ativa = 1 ORDER BY ordem LIMIT 1'
        )->loadResult();
        $comuns = ['unidade_id' => $this->primeiraUnidade(), 'cargo_id' => $this->idDaOpcao(Lista::Cargos, 'Gerente'),
            'plataforma_id' => $plataformas === null ? null : (int) $plataformas,
            'criado_em' => Factory::getDate()->toSql()];
        $respostas = static fn (array $valores): string
            => (string) json_encode(['valores' => $valores, 'cifrados' => []], JSON_UNESCAPED_UNICODE);
        $this->inserir(RepositorioDeAdministrativosJoomla::TABELA, $comuns + [
            'nome' => 'Pessoa Exemplo A', 'email' => 'pessoa.a' . self::DOMINIO_DOS_EMAILS, 'tipo' => 'correios',
            'respostas' => $respostas(['forma_envio' => 'sedex', 'com_ar' => '0', 'seguro' => '0',
                'remetente' => 'Remetente fictício', 'destinatario' => 'Destinatário fictício',
                'descricao_item' => 'Amostras fictícias']),
            'estado' => 'recebido',
        ]);
        $this->inserir(RepositorioDeAdministrativosJoomla::TABELA, $comuns + [
            'nome' => 'Pessoa Exemplo B', 'email' => 'pessoa.b' . self::DOMINIO_DOS_EMAILS, 'tipo' => 'malote',
            'respostas' => $respostas(['remetente' => 'Unidade fictícia', 'destinatario' => 'Outra unidade fictícia',
                'descricao_item' => 'Documentos fictícios']),
            'estado' => 'aguardando_correcao', 'texto_financeiro' => 'Falta a lista dos documentos.',
        ]);

        return 2;
    }
}
