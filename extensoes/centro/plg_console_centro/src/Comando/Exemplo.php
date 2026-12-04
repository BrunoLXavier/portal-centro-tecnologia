<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\Console\Command\AbstractCommand;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use RuntimeException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

\defined('_JEXEC') or die;

/**
 * Apaga e recria só o conteúdo fictício: artigos com a nota "exemplo", usuários "exemplo-…" e visitas com
 * e-mail em exemplo.invalid.
 * Cada tarefa do plano acrescenta aqui a criação do seu conteúdo.
 */
final class Exemplo extends AbstractCommand
{
    use ComAcessosDeExemplo;
    use ComAdministrativosDeExemplo;
    use ComAchadosDeExemplo;
    use ComCoordenadoresDeExemplo;
    use ComFormulariosDeExemplo;
    use ComModelosDoJoomla;
    use ComListasDeOpcoes;
    use ComManutencaoDeExemplo;
    use ComNoticiasDeExemplo;
    use ComVisitantesDeExemplo;
    use ComVisitasDeExemplo;

    public const NOTA_DOS_ARTIGOS = 'exemplo';
    public const PREFIXO_DOS_USUARIOS = 'exemplo-';

    /** Listas que o centro:configurar não preenche (especificação, 6.0). */
    private const OPCOES_FICTICIAS = [
        // A definição de cada tipo aparece no pedido do site (chamado 20).
        'TiposSolicitacao' => [
            ['Visita técnica', 'Grupo de fora que vem conhecer a infraestrutura e as competências.'],
            ['Reunião', 'Encontro de trabalho com uma equipe da casa.'],
            ['Evento', 'Atividade com público, como workshop ou palestra.'],
        ],
        'OrganizacoesVisitantes' => [
            ['Empresa do setor têxtil', null],
            ['Empresa do setor de energia', null],
            ['Secretaria estadual de ciência', null],
            ['Laboratório universitário parceiro', null],
        ],
        'Cargos' => [['Pesquisador', null], ['Analista', null], ['Coordenador', null], ['Gerente', null]],
        'MotivosRecusaCancelamento' => [
            ['Sala indisponível no horário', null],
            ['Fora do horário de funcionamento', null],
            ['Pedido duplicado', null],
            ['Cancelado pelo solicitante', null],
        ],
        'MotivosNaoPublicacao' => [
            ['Fora da linha editorial', null],
            ['Informação a confirmar', null],
            ['Foto sem autorização de uso', null],
        ],
    ];

    /** @var string */
    protected static $defaultName = 'centro:exemplo';

    public function __construct(private readonly DatabaseInterface $banco)
    {
        parent::__construct();
    }

    private function banco(): DatabaseInterface
    {
        return $this->banco;
    }

    protected function configure(): void
    {
        $this->setDescription('Apaga e recria o conteúdo fictício (artigos, usuários e visitas de exemplo).');
    }

    protected function doExecute(InputInterface $input, OutputInterface $output): int
    {
        $this->entrarComoSuperusuario();
        $artigos = $this->apagarArtigosDeExemplo();
        $achados = $this->apagarAchadosDeExemplo();
        $usuarios = $this->apagarUsuariosDeExemplo();
        // Opção usada não se exclui (RN-02): as fictícias são garantidas, nunca apagadas.
        $this->garantirOpcoes(self::OPCOES_FICTICIAS);
        $this->apagarFormulariosDeExemplo();
        $this->apagarManutencoesDeExemplo();
        $this->apagarAcessosDeExemplo();
        $this->apagarAdministrativosDeExemplo();
        $this->apagarVisitantesDeExemplo();
        $apagadas = $this->apagarVisitasDeExemplo();
        $visitas = $this->criarVisitasDeExemplo() + $this->criarFormulariosDeExemplo();
        $visitantes = $this->criarVisitantesDeExemplo();
        $noticias = $this->criarNoticiasDeExemplo();
        $achados = $this->criarAchadosDeExemplo();
        $coordenadores = $this->criarCoordenadoresDeExemplo();
        $manutencoes = $this->criarManutencoesDeExemplo();
        $acessos = $this->criarAcessosDeExemplo();
        $administrativos = $this->criarAdministrativosDeExemplo();
        (new SymfonyStyle($input, $output))->success(
            "Conteúdo fictício apagado: {$artigos} artigo(s), {$usuarios} usuário(s) e {$apagadas} visita(s). "
            . "Listas fictícias garantidas, {$visitas} pedidos criados na semana corrente, uma atividade externa, "
            . "{$noticias} notícias publicadas, duas edições da Conecta News, {$achados} achados, "
            . "{$coordenadores} coordenadores, {$manutencoes} pedidos de manutenção, {$acessos} pedidos de acesso, "
            . "{$visitantes} visitantes e {$administrativos} pedidos administrativos, com as contas das equipes."
        );

        return 0;
    }

    private function apagarArtigosDeExemplo(): int
    {
        $ids = $this->ids('#__content', 'note = :valor', self::NOTA_DOS_ARTIGOS);
        if ($ids === []) {
            return 0;
        }
        $artigos = $this->modelo('com_content', 'Article');
        // Com o fluxo de trabalho ligado, o plugin de publicação só deixa mudar o estado dos IDs que a
        // aplicação marca como liberados, que é o que uma transição faz. Só artigo na lixeira pode ser apagado.
        $this->aplicacao()->set('plgWorkflowPublishing.com_content.article', $ids);
        $lixeira = $ids;
        $this->conferir($artigos, $artigos->publish($lixeira, -2));
        $this->conferir($artigos, $artigos->delete($ids));

        return count($ids);
    }

    private function apagarUsuariosDeExemplo(): int
    {
        $ids = $this->ids('#__users', 'username LIKE :valor', self::PREFIXO_DOS_USUARIOS . '%');
        if ($ids === []) {
            return 0;
        }
        $usuarios = $this->modelo('com_users', 'User');
        $this->conferir($usuarios, $usuarios->delete($ids));

        return count($ids);
    }

    /** @return list<int> */
    private function ids(string $tabela, string $condicao, string $valor): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select($this->banco->quoteName('id'))
            ->from($this->banco->quoteName($tabela))
            ->where($condicao)
            ->bind(':valor', $valor, ParameterType::STRING);

        return array_map('intval', $this->banco->setQuery($consulta)->loadColumn());
    }

    private function conferir(AdminModel $modelo, bool $resultado): void
    {
        if (!$resultado) {
            throw new RuntimeException("Falha ao apagar em {$modelo->getName()}: " . $modelo->getError());
        }
    }
}
