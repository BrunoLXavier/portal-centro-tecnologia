<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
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
        // RN-146 (chamado 103): as opções nascem com uma descrição sucinta onde ela diz algo além do nome.
        'Alimentacao' => [
            ['Coffee break', 'Pede os dados contábeis.'], ['Café e água', 'Só as bebidas.'],
            ['Café, água e biscoito', 'As bebidas e um lanche simples.'],
        ],
        'PublicosEvento' => [
            ['Colaboradores Firjan', 'De outras unidades da Firjan.'], ['Clientes', 'Empresas atendidas pela unidade.'],
            ['Agentes públicos', 'Governo e órgãos públicos.'], ['Parceiros externos', 'Instituições parceiras.'],
            ['Colaboradores internos', 'Quem trabalha no prédio.'], ['Outro', 'Conte na descrição do evento.'],
        ],
        'NecessidadesEvento' => [
            ['Transmissão', 'Ao vivo pela internet.'], ['Peça de divulgação', 'Convite, cartaz ou post.'],
            ['Tradução simultânea', null], ['Cobertura jornalística', 'Fotos e texto para notícia.'],
            ['Papelaria', null], ['Microfone', 'Para falas ao público.'],
            ['Outra', 'Conte na descrição do evento.'],
        ],
        'FormatosEventoExterno' => [
            ['Feiras e exibições', null], ['Rodadas de negócios', null], ['Seminário técnico', null],
            ['Outro', null],
        ],
        'Participacoes' => [
            ['Expositor', 'Com estande ou mesa.'], ['Organizador', 'A unidade fez o evento.'],
            ['Palestrante', 'Alguém da unidade falou.'], ['Visitante', 'A unidade assistiu.'], ['Outra', null],
        ],
        // Formulários, fase 3 (RN-88): as listas do acesso, com as opções do Forms.
        'TiposContratacao' => [
            ['CLT', 'Empregado da Firjan.'], ['Bolsista', 'Com bolsa de pesquisa.'], ['Estagiário', null],
            ['Bombeiro', null], ['Terceirizado', 'Empregado de empresa contratada.'],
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
            ['Biotecnologia', null], ['Depósito de reagentes', null],
            ['Os dois', 'Biotecnologia e Depósito de reagentes.'], ['Acesso de bombeiro', null],
            [self::NENHUMA_AREA, 'Só as áreas comuns.'],
        ],
        // Formulários, fase 5 (RN-108): as listas do administrativo. Centros de custo nascem vazios: o Forms não
        // mostra os nomes e o financeiro os cadastra.
        'Plataformas' => [
            ['CBT - Coord. de Biotecnologia', null], ['CIF - Coord. Inovação em Fibras', null],
            ['CPQ - Plataforma de Processos Químicos', null], ['CIN - Plataforma de Inteligência de Negócios', null],
            ['ISI - Química Verde', null], ['ISI II - Inspeção e Integridade', null],
            ['ISI - Sistema Virtual de Produção', null], ['CIS - Centro de Inovação SESI de Saúde Ocupacional', null],
            ['GPD - Gestão', null], ['COS - Coord. Operações de Sustentabilidade', null],
        ],
        'Rubricas' => [
            ['Consumíveis', 'Material que se gasta no uso.'], ['Serviços tecnológicos/terceiros', 'Feitos por fora.'],
            ['Equipamento/material permanente (investimento)', 'Bem durável, que entra no patrimônio.'],
            ['Atividades de PD&I', 'Pesquisa, desenvolvimento e inovação.'],
        ],
        'LocaisEntrega' => [
            ['Rua Morais e Silva, 53, Maracanã', null],
            ['Rua Fernando de Souza Barros, 120, Cidade Universitária', null],
        ],
    ];

    /** @var array<string, string> o texto breve de cada tipo do administrativo (RN-106) */
    private static array $textosDosTipos = [
        'abertura_sc' => 'Compra de material ou serviço do projeto pelo setor de compras.',
        'cadastro_produto' => 'Item que ainda não existe no Protheus.',
        'viagens' => 'Passagens, hotel, seguro e locação de carro.',
        'pagamentos' => 'Notas fiscais, reembolsos, taxas e boletos.',
        'prestacao_contas' => 'Comprovantes de um adiantamento ou de despesas.',
        'armazem' => 'Retirada de item que já está no almoxarifado.',
        'compra_direta' => 'Compras de até R$ 920, com orçamento e de acordo.',
        'correios' => 'Envio por SEDEX, PAC ou carta, e devoluções.',
        'malote' => 'Documentos entre unidades da Firjan.',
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
        $this->garantirTextosDosTipos();
    }

    /** RN-106: o texto breve com que cada tipo nasce (tela 2 do mockup da fase 5); texto já gravado fica. */
    private function garantirTextosDosTipos(): void
    {
        $textos = CentroComponent::instancia()->administrativo()->textos();
        $gravados = $textos->todos();
        foreach (self::$textosDosTipos as $valor => $texto) {
            if (!isset($gravados[$valor])) {
                $textos->gravar(TipoAdministrativo::from($valor), $texto);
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
