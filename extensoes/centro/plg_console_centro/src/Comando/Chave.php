<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Firjan\Component\Centro\Administrator\Infra\Cifra\CifraSodium;
use Joomla\Console\Command\AbstractCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

\defined('_JEXEC') or die;

/**
 * Gera a chave da cifra dos dados sensíveis (ADR 0007). Não grava em lugar nenhum: quem instala põe no .env.
 * Recusa quando o ambiente já tem uma chave, porque trocá-la torna ilegível o que já foi gravado.
 */
final class Chave extends AbstractCommand
{
    /** @var string */
    protected static $defaultName = 'centro:chave';

    protected function configure(): void
    {
        $this->setDescription('Gera a chave da cifra dos dados sensíveis (CENTRO_CHAVE_CIFRA)');
    }

    protected function doExecute(InputInterface $input, OutputInterface $output): int
    {
        $saida = new SymfonyStyle($input, $output);
        if ((new CifraSodium())->disponivel()) {
            $saida->warning('O site já tem uma chave. Trocar a chave torna ilegíveis os dados já gravados.');

            return 1;
        }
        $saida->writeln(CifraSodium::chaveNova());
        $saida->note('Ponha a linha ' . CifraSodium::VARIAVEL . '=<chave acima> no .env, recrie o contêiner joomla '
            . 'e guarde a chave na cópia de segurança, separada da cópia do banco.');

        return 0;
    }
}
