<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\AtividadeExterna;
use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\NoticiaEnviada;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DadosDaVisita;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Noticias\AtividadesExternas;
use Firjan\Component\Centro\Administrator\Infra\Noticias\RepositorioDeNoticiasEnviadasJoomla;
use Firjan\Component\Centro\Administrator\Infra\Visitas\EscolhasDaVisita;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RepositorioDeVisitasJoomla;

\defined('_JEXEC') or die;

/**
 * Formulários, fase 1: um evento de dois dias, uma visita com estacionamento e uma atividade externa, todos
 * fictícios, reconhecidos pelo e-mail em exemplo.invalid.
 */
trait ComFormulariosDeExemplo
{
    private function apagarFormulariosDeExemplo(): void
    {
        $banco = $this->banco();
        $padrao = '%' . self::DOMINIO_DOS_EMAILS;
        foreach (
            [
                [EscolhasDaVisita::TABELA, 'visita_id', RepositorioDeVisitasJoomla::TABELA],
                [AtividadesExternas::TABELA, 'noticia_id', RepositorioDeNoticiasEnviadasJoomla::TABELA],
            ] as [$tabela, $chave, $dona]
        ) {
            $banco->setQuery(
                'DELETE FROM ' . $banco->quoteName($tabela) . ' WHERE ' . $banco->quoteName($chave)
                . ' IN (SELECT id FROM ' . $banco->quoteName($dona)
                . ' WHERE email LIKE ' . $banco->quote($padrao) . ')'
            )->execute();
        }
        $banco->setQuery(
            'DELETE FROM ' . $banco->quoteName(RepositorioDeNoticiasEnviadasJoomla::TABELA)
            . ' WHERE email LIKE ' . $banco->quote($padrao)
        )->execute();
    }

    /** @return int os pedidos criados */
    private function criarFormulariosDeExemplo(): int
    {
        $componente = CentroComponent::instancia();
        $quinta = $componente->relogio()->agora()->modify('monday this week')->modify('+3 days')->format('Y-m-d');
        $sexta = $componente->relogio()->agora()->modify('monday this week')->modify('+4 days')->format('Y-m-d');
        $comuns = [
            'estado' => 'aprovada', 'unidade_id' => $this->primeiraUnidade(), 'iniciativa' => 'interna',
            'cargo_id' => $this->idDaOpcao(Lista::Cargos, 'Gerente'),
        ];
        $repositorio = $componente->repositorioDeVisitas();
        $repositorio->registrar(new DadosDaVisita($comuns + [
            // RN-199: dois dias, cada um com o seu horário.
            'natureza' => 'evento',
            'dias' => [["{$quinta} 09:00", "{$quinta} 17:00"], ["{$sexta} 09:00", "{$sexta} 12:00"]],
            'sala_id' => $this->idDaOpcao(Lista::Salas, 'Inovateca'),
            'evento_nome' => 'Encontro fictício de inovação',
            'evento_descricao' => 'Formato fictício.', 'evento_cronograma' => "9h abertura\n10h apresentação",
            'publicos' => [$this->idDaOpcao(Lista::PublicosEvento, 'Clientes')], 'pessoas' => 40,
            'demandante' => 'Pessoa Exemplo G', 'email' => 'pessoa.g' . self::DOMINIO_DOS_EMAILS,
        ]), OrigemVisita::Administracao);
        $repositorio->registrar(new DadosDaVisita($comuns + [
            'inicio_em' => "{$sexta} 14:00", 'fim_em' => "{$sexta} 16:00",
            'sala_id' => $this->idDaOpcao(Lista::Salas, 'Sala GRT'),
            // RN-201: uma organização nacional e uma internacional; a visita conta como internacional.
            'linhas_organizacoes' => [
                ['id' => $this->idDaOpcao(Lista::OrganizacoesVisitantes, 'Empresa do setor de energia'),
                    'procedencia' => 'nacional'],
                ['id' => $this->idDaOpcao(Lista::OrganizacoesVisitantes, 'Empresa do setor têxtil'),
                    'procedencia' => 'internacional'],
            ],
            'area_interesse_id' => $this->idDaOpcao(Lista::AreasInteresse, 'Óleo e gás'),
            'laboratorios' => [$this->idDaOpcao(Lista::Laboratorios, 'Processos Químicos')], 'pessoas' => 6,
            'placas' => 'ABC1D23, carro fictício', 'demandante' => 'Pessoa Exemplo H',
            'email' => 'pessoa.h' . self::DOMINIO_DOS_EMAILS,
        ]), OrigemVisita::Administracao);
        $this->criarAtividadeDeExemplo($quinta);

        return 2;
    }

    private function criarAtividadeDeExemplo(string $data): void
    {
        $campos = [
            'titulo' => 'Notícia fictícia de feira', 'texto' => 'Texto fictício.', 'nome' => 'Pessoa Exemplo I',
            'email' => 'pessoa.i' . self::DOMINIO_DOS_EMAILS, 'sobre' => NoticiaEnviada::SOBRE_ATIVIDADE,
            'atividade_tipo' => AtividadeExterna::EVENTO, 'atividade_data' => $data,
            'atividade_nome' => 'Feira fictícia de química', 'atividade_contatos' => '14',
            'atividade_formato_id' => (string) $this->idDaOpcao(Lista::FormatosEventoExterno, 'Feiras e exibições'),
            'atividade_participacao_id' => (string) $this->idDaOpcao(Lista::Participacoes, 'Expositor'),
        ];
        (new RepositorioDeNoticiasEnviadasJoomla($this->banco()))
            ->registrar(new NoticiaEnviada($campos), [], null, CentroComponent::instancia()->relogio()->agora());
    }
}
