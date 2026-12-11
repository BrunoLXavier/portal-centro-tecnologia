<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Avisos;

use Closure;
use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\PedidoDeAcesso;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisoPorEmail;
use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Infra\Administrativo\RepositorioDeAdministrativosJoomla;
use Firjan\Component\Centro\Administrator\Infra\Manutencao\RepositorioDeManutencaoJoomla;
use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Firjan\Component\Centro\Administrator\Infra\Visitas\DiasDaVisita;
use Joomla\CMS\Date\Date;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Mail\Mail;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Throwable;

\defined('_JEXEC') or die;

/**
 * Os avisos pelo correio do Joomla (ADR 0006), no padrão das telas 11 e 12 do mockup da fase 2. Os avisos saem
 * só de pedidos feitos no site, então os textos ficam no idioma do site. Sem nome nem descrição de quem pediu, menos
 * no aviso de acesso à segurança, que leva tudo, CPF inclusive (RN-92, resposta 11C).
 */
final class AvisoPeloJoomla implements AvisoPorEmail
{
    private const SIGLAS = ['administrativo' => 'adm'];

    /** @param Closure(DateTimeImmutable, DateTimeImmutable): string $periodo o período por extenso, como na agenda */
    public function __construct(
        private readonly DatabaseInterface $banco,
        private readonly MailerFactoryInterface $correio,
        private readonly Closure $periodo,
        private readonly TextoDoAviso $texto,
    ) {
    }

    public function pedidoDeManutencao(int $numero, string $para): void
    {
        $pedido = $this->linha(
            $this->banco->getQuery(true)
                ->select(['m.tipo', 'm.prioridade', 'm.criado_em', 'COALESCE(u.nome, m.unidade_nome) AS unidade'])
                ->from($this->banco->quoteName(RepositorioDeManutencaoJoomla::TABELA, 'm'))
                ->join('LEFT', $this->banco->quoteName(RepositorioDoPredioJoomla::UNIDADES, 'u'), 'u.id = m.unidade_id')
                ->where('m.id = :id')
                ->bind(':id', $numero, ParameterType::INTEGER)
        );
        if ($pedido === null) {
            return;
        }
        $prioridade = 'COM_CENTRO_SITE_MANUTENCAO_PRIORIDADE_' . strtoupper((string) $pedido->prioridade);
        $tipo = Text::_('COM_CENTRO_SITE_MANUTENCAO_TIPO_' . strtoupper((string) $pedido->tipo));
        $assunto = Text::sprintf('COM_CENTRO_SITE_AVISO_MANUTENCAO_ASSUNTO', $numero, Text::_($prioridade), $tipo);
        $this->enviar($this->texto->aplicar(new MensagemDoAviso(
            $para,
            $assunto,
            Text::_('COM_CENTRO_SITE_AVISO_MANUTENCAO_CHEGOU'),
            [
                'COM_CENTRO_SITE_MANUTENCAO_PRIORIDADE' => Text::_($prioridade) . ' ('
                    . Text::_('COM_CENTRO_SITE_AVISO_PRAZO_' . strtoupper((string) $pedido->prioridade)) . ')',
                'COM_CENTRO_SITE_MANUTENCAO_TIPO' => $tipo,
                'COM_CENTRO_PEDIDO_UNIDADE' => (string) $pedido->unidade,
                'COM_CENTRO_SITE_AVISO_ENVIADO' => (string) HTMLHelper::_('date', $pedido->criado_em, 'd/m/Y, H:i'),
            ],
            'index.php?option=com_centro&view=manutencao&id=' . $numero
        ), ['manutencao', 'pedido_novo'], [
            'numero' => (string) $numero,
            'prioridade' => Text::_($prioridade),
            'tipo' => $tipo,
            'unidade' => (string) $pedido->unidade,
        ]));
    }

    public function pedidoDeVisita(int $visitaId, int $conflitos, string $para): void
    {
        $visita = $this->linha(
            $this->banco->getQuery(true)
                ->select(['v.natureza', 'v.inicio_em', 'v.fim_em', 's.nome AS sala'])
                ->select('COALESCE(u.nome, v.unidade_nome) AS unidade')
                ->select(DiasDaVisita::emSql($this->banco, 'v') . ' AS dias')
                ->from($this->banco->quoteName('#__centro_visitas', 'v'))
                ->join('LEFT', $this->banco->quoteName(RepositorioDoPredioJoomla::UNIDADES, 'u'), 'u.id = v.unidade_id')
                ->join('LEFT', $this->banco->quoteName('#__centro_opcoes', 's'), 's.id = v.sala_id')
                ->where('v.id = :id')
                ->bind(':id', $visitaId, ParameterType::INTEGER)
        );
        if ($visita === null) {
            return;
        }
        $inicio = new DateTimeImmutable((string) $visita->inicio_em);
        $fim = new DateTimeImmutable((string) $visita->fim_em);
        $natureza = strtoupper((string) $visita->natureza);
        $quando = $inicio->format('d/m') === $fim->format('d/m') ? $inicio->format('d/m')
            : $inicio->format('d/m') . ' a ' . $fim->format('d/m');
        $sala = (string) ($visita->sala ?? '');
        $this->enviar(new MensagemDoAviso(
            $para,
            Text::sprintf('COM_CENTRO_SITE_AVISO_PEDIDO_' . $natureza, $sala === '' ? $quando : "{$quando}, {$sala}"),
            Text::_('COM_CENTRO_SITE_AVISO_CHEGOU_' . $natureza),
            [
                'COM_CENTRO_SITE_AVISO_PERIODO' => $this->periodoDosDias($inicio, $fim, (string) $visita->dias),
                'COM_CENTRO_SITE_AVISO_SALA' => $sala === '' ? Text::_('COM_CENTRO_SEM_PREFERENCIA') : $sala,
                'COM_CENTRO_PEDIDO_UNIDADE' => (string) $visita->unidade,
                'COM_CENTRO_SITE_AVISO_CONFLITO' => $conflitos === 0 ? Text::_('COM_CENTRO_SITE_AVISO_NENHUM')
                    : Text::plural('COM_CENTRO_SITE_AVISO_CONFLITOS', $conflitos),
            ],
            'index.php?option=com_centro&task=visita.edit&id=' . $visitaId
        ));
    }

    /** RN-200: com dias próprios, o horário de cada dia. */
    private function periodoDosDias(DateTimeImmutable $inicio, DateTimeImmutable $fim, string $dias): string
    {
        $lidos = DiasDaVisita::ler($dias);
        if (count($lidos) < 2) {
            return ($this->periodo)($inicio, $fim);
        }

        $periodo = fn (Intervalo $dia): string => ($this->periodo)($dia->inicio, $dia->fim);

        return implode('; ', array_map($periodo, $lidos));
    }

    public function pedidoDeAcesso(int $numero, PedidoDeAcesso $pedido, string $para): void
    {
        $juntar = $this->nomesDoAcesso($pedido);
        $area = $juntar('area_restrita_id', [(int) $pedido->areaRestritaId]);
        $dataDoTreinamento = $pedido->treinamento === '' ? ''
            : (new DateTimeImmutable($pedido->treinamento))->format('d/m/Y');
        $treinamento = $dataDoTreinamento === ''
            ? ''
            : ' (' . Text::sprintf('COM_CENTRO_SITE_AVISO_ACESSO_TREINADO', $dataDoTreinamento) . ')';
        $solicitante = $pedido->solicitante;
        $this->enviar($this->texto->aplicar(new MensagemDoAviso(
            $para,
            Text::sprintf('COM_CENTRO_SITE_AVISO_ACESSO_ASSUNTO', $numero, $pedido->recebeNome, $area),
            Text::_('COM_CENTRO_SITE_AVISO_ACESSO_CHEGOU'),
            [
                'COM_CENTRO_SITE_AVISO_ACESSO_QUEM_RECEBE' => "{$pedido->recebeNome} · {$pedido->recebeTelefone}",
                'COM_CENTRO_SITE_ACESSO_CPF' => $pedido->cpf?->formatado()
                    ?? Text::_('COM_CENTRO_SITE_AVISO_ACESSO_SEM_CPF'),
                'COM_CENTRO_SITE_ACESSO_CRACHA' => $pedido->cracha,
                'COM_CENTRO_SITE_ACESSO_CONTRATACAO' => $juntar('contratacao_id', [(int) $pedido->contratacaoId]),
                'COM_CENTRO_SITE_ACESSO_HUB' => $juntar('hub', $pedido->hub),
                'COM_CENTRO_SITE_ACESSO_COMUNS' => $juntar('comuns', $pedido->comuns),
                'COM_CENTRO_SITE_AVISO_ACESSO_AREA' => $area . $treinamento,
                'COM_CENTRO_SITE_SOLICITANTE' => $solicitante->nome . ', ' . $this->unidade($solicitante),
                'COM_CENTRO_SITE_AVISO_ENVIADO' => (string) HTMLHelper::_('date', 'now', 'd/m/Y, H:i'),
            ],
            'index.php?option=com_centro&view=acesso&id=' . $numero
        ), ['acesso', 'pedido_novo'], [
            'numero' => (string) $numero,
            'quem_recebe' => $pedido->recebeNome,
            'area' => $area,
        ]));
    }

    /**
     * Os nomes das opções escolhidas num campo do acesso, com o texto do "Outro" junto, para a Segurança avaliar
     * (RF-78).
     *
     * @return \Closure(string, list<int>): string
     */
    private function nomesDoAcesso(PedidoDeAcesso $pedido): \Closure
    {
        $nomes = $this->nomesDasOpcoes([
            ...$pedido->hub,
            ...$pedido->comuns,
            (int) $pedido->contratacaoId,
            (int) $pedido->areaRestritaId,
        ]);

        return static fn (string $campo, array $ids): string => implode(', ', array_filter(
            [
                ...array_map(static fn (int $id): string => $nomes[$id] ?? '', $ids),
                $pedido->outros->texto($campo) === ''
                    ? '' : Text::sprintf('COM_CENTRO_SITE_AVISO_OUTRO', $pedido->outros->texto($campo)),
            ],
            static fn (string $nome): bool => $nome !== ''
        ));
    }

    /**
     * @param list<int> $ids
     * @return array<int, string> nome de cada opção pelo ID
     */
    private function nomesDasOpcoes(array $ids): array
    {
        $consulta = $this->banco->getQuery(true)
            ->select(['id', 'nome'])
            ->from($this->banco->quoteName('#__centro_opcoes'))
            ->whereIn($this->banco->quoteName('id'), $ids === [] ? [0] : $ids);
        $nomes = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $linha) {
            $nomes[(int) $linha->id] = (string) $linha->nome;
        }

        return $nomes;
    }

    /** O nome da unidade da lista, ou o texto de "Outra" (RN-56). */
    private function unidade(Solicitante $solicitante): string
    {
        $id = $solicitante->unidadeId;
        if ($id === null) {
            return (string) $solicitante->unidadeNome;
        }
        $consulta = $this->banco->getQuery(true)
            ->select('nome')
            ->from($this->banco->quoteName(RepositorioDoPredioJoomla::UNIDADES))
            ->where('id = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return (string) $this->banco->setQuery($consulta)->loadResult();
    }

    public function resumoDaRecepcao(DateTimeImmutable $dia, int $visitantes, int $pedidos, string $para): void
    {
        $data = new Date($dia->format('Y-m-d') . ' 12:00:00', 'UTC');
        $porExtenso = mb_strtolower($data->format('l', false, true)) . ', ' . $data->format('j', false, false)
            . ' de ' . mb_strtolower($data->format('F', false, true));
        $quantos = Text::plural('COM_CENTRO_SITE_AVISO_RECEPCAO_VISITANTES', $visitantes);
        $frase = $pedidos === 0 ? Text::plural('COM_CENTRO_SITE_AVISO_RECEPCAO_SO_AVULSOS', $visitantes)
            : Text::sprintf('COM_CENTRO_SITE_AVISO_RECEPCAO_FRASE', $quantos, Text::plural(
                'COM_CENTRO_SITE_AVISO_RECEPCAO_PEDIDOS',
                $pedidos
            ));
        $this->enviar($this->texto->aplicar(new MensagemDoAviso(
            $para,
            Text::sprintf('COM_CENTRO_SITE_AVISO_RECEPCAO_ASSUNTO', $porExtenso, $visitantes),
            $frase,
            [],
            'index.php?option=com_centro&view=visitantesdodia&dia=' . $dia->format('Y-m-d'),
            'COM_CENTRO_SITE_AVISO_RECEPCAO_ABRIR'
        ), ['visitantes', 'resumo_do_dia'], [
            'dia' => $porExtenso,
            'visitantes' => (string) $visitantes,
            'pedidos' => (string) $pedidos,
        ]));
    }

    public function pedidoAdministrativo(int $numero, TipoAdministrativo $tipo, bool $corrigido, string $para): void
    {
        // RN-134: a coordenação do envio; nos pedidos de antes, a plataforma.
        $coordenacao = (string) $this->banco->setQuery(
            $this->banco->getQuery(true)
                ->select("COALESCE(NULLIF(a.coordenacao, ''), p.nome)")
                ->from($this->banco->quoteName(RepositorioDeAdministrativosJoomla::TABELA, 'a'))
                ->join('LEFT', $this->banco->quoteName('#__centro_opcoes', 'p'), 'p.id = a.plataforma_id')
                ->where('a.id = :id')
                ->bind(':id', $numero, ParameterType::INTEGER)
        )->loadResult();
        $nomeDoTipo = Text::_('COM_CENTRO_ADM_TIPO_' . strtoupper($tipo->value));
        $chave = $corrigido ? 'COM_CENTRO_SITE_AVISO_ADM_CORRIGIDO' : 'COM_CENTRO_SITE_AVISO_ADM_NOVO';
        $this->enviar($this->texto->aplicar(new MensagemDoAviso(
            $para,
            Text::sprintf($chave . '_ASSUNTO', $numero, $nomeDoTipo),
            Text::_($chave),
            ['COM_CENTRO_SITE_ADM_TIPO' => $nomeDoTipo, 'COM_CENTRO_SITE_ADM_COORDENACAO' => $coordenacao],
            'index.php?option=com_centro&view=administrativo&id=' . $numero
        ), ['administrativo', $corrigido ? 'o_que_falta' : 'pedido_novo'], [
            'numero' => (string) $numero,
            'tipo' => $nomeDoTipo,
            'coordenacao' => $coordenacao,
        ]));
    }

    public function documentoCorrigido(string $formulario, int $numero, string $para): void
    {
        $prefixo = 'COM_CENTRO_SITE_AVISO_' . strtoupper(self::SIGLAS[$formulario] ?? $formulario) . '_CORRIGIDO_DOC';
        $ficha = [
            'administrativo' => 'index.php?option=com_centro&view=administrativo&id=',
            'acesso' => 'index.php?option=com_centro&view=acesso&id=',
            'evento' => 'index.php?option=com_centro&task=visita.edit&id=',
        ][$formulario] ?? null;
        if ($ficha === null) {
            return;
        }
        $this->enviar($this->texto->aplicar(new MensagemDoAviso(
            $para,
            Text::sprintf($prefixo . '_ASSUNTO', $numero),
            Text::sprintf($prefixo, $numero),
            [],
            $ficha . $numero
        ), [$formulario, 'documento_corrigido'], ['numero' => (string) $numero]));
    }

    /** Falha no envio não impede o pedido: vai para o registro do Joomla (ADR 0006). */
    private function enviar(MensagemDoAviso $mensagem): void
    {
        try {
            $email = $this->correio->createMailer();
            $email->addRecipient($mensagem->para);
            $email->setSubject($mensagem->assunto);
            // A interface do Joomla não tem o formato; o Mail nativo (PHPMailer) tem.
            if ($email instanceof Mail) {
                $email->isHtml(true);
            }
            $email->setBody($mensagem->html($mensagem->link()));
            $email->send();
        } catch (Throwable $falha) {
            Log::add('Aviso por e-mail não enviado: ' . $falha->getMessage(), Log::ERROR, 'com_centro');
        }
    }

    private function linha(\Joomla\Database\QueryInterface $consulta): ?object
    {
        $linha = $this->banco->setQuery($consulta)->loadObject();

        return is_object($linha) ? $linha : null;
    }
}
