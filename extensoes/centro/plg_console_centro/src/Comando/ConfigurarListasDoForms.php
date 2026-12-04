<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Listas\DetalhesDaAlimentacao;
use Firjan\Component\Centro\Administrator\Infra\Listas\DetalhesDoAcesso;

\defined('_JEXEC') or die;

/**
 * Parte do centro:configurar dos formulários, fase 1 (RN-29): as listas novas nascem com as opções do Microsoft
 * Forms só quando estão vazias; depois, quem manda é a administração. "Vaga no estacionamento" não entra nas
 * necessidades do evento, porque o apoio do prédio já pergunta (RN-28).
 */
trait ConfigurarListasDoForms
{
    /** Opção de alimentação que nasce pedindo dados contábeis (RN-28). */
    private static string $alimentacaoComContabeis = 'Coffee break';

    /** @var array<string, list<array{string, ?string}>> nome e complemento de cada opção */
    private static array $listasDoForms = [
        'AreasInteresse' => [
            ['Químico', null], ['Agroindustrial', null], ['Automóveis', null], ['Biotecnologia', null],
            ['Comércio varejista', null], ['Confecção, têxtil e fibras', null], ['Educação', null],
            ['Fabricação de material medicinal e odontológico', null], ['Óleo e gás', null],
            ['Papel e celulose', null], ['Perfumaria e cosméticos', null], ['Saúde', null], ['Materiais', null],
            ['Outra', null],
        ],
        'Laboratorios' => [
            ['Inspeção e Integridade', 'Térreo'], ['Sistemas Virtuais', 'Térreo'],
            ['Novos Materiais e Fibras', '2º andar'], ['Processos Químicos', '3º andar'],
            ['Biotecnologia', '4º andar'],
        ],
        'Alimentacao' => [['Coffee break', null], ['Café e água', null], ['Café, água e biscoito', null]],
        'PublicosEvento' => [
            ['Colaboradores Firjan', null], ['Clientes', null], ['Agentes públicos', null],
            ['Parceiros externos', null], ['Colaboradores internos', null], ['Outro', null],
        ],
        'NecessidadesEvento' => [
            ['Transmissão', null], ['Peça de divulgação', null], ['Tradução simultânea', null],
            ['Cobertura jornalística', null], ['Papelaria', null], ['Microfone', null], ['Outra', null],
        ],
        'FormatosEventoExterno' => [
            ['Feiras e exibições', null], ['Rodadas de negócios', null], ['Seminário técnico', null],
            ['Outro', null],
        ],
        'Participacoes' => [
            ['Expositor', null], ['Organizador', null], ['Palestrante', null], ['Visitante', null], ['Outra', null],
        ],
        // Formulários, fase 3 (RN-88): as listas do acesso, com as opções do Forms.
        'TiposContratacao' => [
            ['CLT', null], ['Bolsista', null], ['Estagiário', null], ['Bombeiro', null], ['Terceirizado', null],
        ],
        'AcessosHub' => [
            ['Portão Conecta Hub+', null],
            ['Biometria do prédio Hub+', 'Aguarde o aviso da segurança para registrar a face'],
            [self::JA_TENHO_ACESSO, null],
        ],
        'AcessosComuns' => [
            ['Portão de entrada principal', null], ['Cancela do estacionamento', null], [self::JA_TENHO_ACESSO, null],
        ],
        'AreasRestritas' => [
            ['Biotecnologia', null], ['Depósito de reagentes', null], ['Os dois', null],
            ['Acesso de bombeiro', null], [self::NENHUMA_AREA, null],
        ],
    ];

    /** RN-88: opção que nasce marcada "já tem acesso" no Hub+ e nas áreas comuns. */
    private const JA_TENHO_ACESSO = 'Já tenho acesso';

    /** RN-88: a única área restrita que nasce sem pedir biossegurança (resposta 7D). */
    private const NENHUMA_AREA = 'Nenhum';

    private function configurarListasDoForms(): void
    {
        $repositorio = CentroComponent::instancia()->repositorioDeOpcoes();
        // RN-25: evento tem página própria; a opção sai do tipo da visita sem apagar os registros antigos.
        foreach ($repositorio->todas(Lista::TiposSolicitacao) as $tipo) {
            if ($tipo->nome === 'Evento' && $tipo->ativa) {
                $inativa = new Opcao($tipo->id, $tipo->lista, $tipo->nome, $tipo->complemento, $tipo->ordem, false);
                $repositorio->salvar($inativa);
            }
        }
        foreach (self::$listasDoForms as $valorDaLista => $opcoes) {
            $lista = Lista::from($valorDaLista);
            if ($repositorio->todas($lista) !== []) {
                continue;
            }
            foreach ($opcoes as $ordem => [$nome, $complemento]) {
                $id = $repositorio->salvar(new Opcao(null, $lista, $nome, $complemento, $ordem + 1, true));
                if ($lista === Lista::Alimentacao && $nome === self::$alimentacaoComContabeis) {
                    (new DetalhesDaAlimentacao($this->banco))->gravar($id, true);
                }
                $this->marcarOpcaoDoAcesso($lista, $id, $nome);
            }
        }
    }

    /** RN-88: as marcas com que as opções do acesso nascem; depois, quem manda é a administração. */
    private function marcarOpcaoDoAcesso(Lista $lista, int $id, string $nome): void
    {
        $detalhes = new DetalhesDoAcesso($this->banco);
        if ($lista === Lista::AreasRestritas) {
            $detalhes->gravar($id, $nome !== self::NENHUMA_AREA, false);
        } elseif (DetalhesDoAcesso::temDetalhes($lista->value) && $nome === self::JA_TENHO_ACESSO) {
            $detalhes->gravar($id, false, true);
        }
    }
}
