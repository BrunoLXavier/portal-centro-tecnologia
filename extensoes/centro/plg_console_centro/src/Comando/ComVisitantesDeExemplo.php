<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Cifra\CifraSodium;
use Firjan\Component\Centro\Administrator\Infra\Visitantes\RepositorioDeVisitantesJoomla;
use Joomla\CMS\Factory;

\defined('_JEXEC') or die;

/**
 * Formulários, fase 4: dois visitantes fictícios na primeira visita aprovada de exemplo, um com o CPF de teste
 * cifrado quando há chave, e um avulso hoje às 10h, para a lista da recepção (RN-102, RN-103). Todos com e-mail em
 * exemplo.invalid, que é por onde se apagam.
 */
trait ComVisitantesDeExemplo
{
    private function apagarVisitantesDeExemplo(): void
    {
        $banco = $this->banco();
        $banco->setQuery(
            'DELETE FROM ' . $banco->quoteName(RepositorioDeVisitantesJoomla::TABELA)
            . ' WHERE email LIKE ' . $banco->quote('%' . self::DOMINIO_DOS_EMAILS)
        )->execute();
    }

    /** @return int os visitantes criados */
    private function criarVisitantesDeExemplo(): int
    {
        $banco = $this->banco();
        $visita = (int) $banco->setQuery(
            'SELECT id FROM ' . $banco->quoteName('#__centro_visitas') . ' WHERE estado = ' . $banco->quote('aprovada')
            . ' AND email LIKE ' . $banco->quote('%' . self::DOMINIO_DOS_EMAILS) . ' ORDER BY inicio_em LIMIT 1'
        )->loadResult();
        $cifra = new CifraSodium();
        $agora = Factory::getDate()->toSql();
        $comuns = ['criado_em' => $agora, 'empresa' => 'Empresa Exemplo'];
        $visitantes = [
            ['nome' => 'Visitante Exemplo A', 'email' => 'visitante.a' . self::DOMINIO_DOS_EMAILS, 'ordem' => 0,
                'cpf_cifrado' => $cifra->disponivel() ? $cifra->cifrar(self::$cpfDeTeste) : null,
                'cpf_finais' => $cifra->disponivel() ? substr(self::$cpfDeTeste, -2) : null, 'primeira_vez' => 1],
            ['nome' => 'Visitante Exemplo B', 'email' => 'visitante.b' . self::DOMINIO_DOS_EMAILS, 'ordem' => 1],
        ];
        foreach ($visita > 0 ? $visitantes : [] as $visitante) {
            $this->inserir(RepositorioDeVisitantesJoomla::TABELA, $comuns + $visitante + ['visita_id' => $visita]);
        }
        // O dia do avulso é o do prédio (seção 15 do AGENTS.md).
        $hoje = CentroComponent::instancia()->relogio()->agora()->format('Y-m-d');
        $this->inserir(RepositorioDeVisitantesJoomla::TABELA, $comuns + [
            'nome' => 'Visitante Avulso Exemplo', 'email' => 'avulso' . self::DOMINIO_DOS_EMAILS,
            'avulso_em' => "{$hoje} 10:00:00", 'avulso_ponto_focal' => 'Recepção', 'primeira_vez' => 0,
        ]);

        return ($visita > 0 ? 2 : 0) + 1;
    }
}
