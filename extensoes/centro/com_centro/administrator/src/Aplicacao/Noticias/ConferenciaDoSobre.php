<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Noticias;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;

/**
 * RN-53: "Sobre o quê?" no Enviar notícia. O pedido no prédio é só de quem entrou, e só entre os próprios pedidos
 * realizados; a atividade fora do prédio pede tipo, data, nome, contatos e, no evento, formato e participação.
 */
final class ConferenciaDoSobre
{
    private const SOBRE = [NoticiaEnviada::SOBRE_PEDIDO, NoticiaEnviada::SOBRE_ATIVIDADE, NoticiaEnviada::SOBRE_OUTRO];
    private const NOME_MAXIMO = 255;
    private const CONTATOS_MAXIMO = 100000;

    public function __construct(private readonly RepositorioDeNoticiasEnviadas $repositorio)
    {
    }

    /** @return array<string, string> mensagem por nome de campo */
    public function erros(NoticiaEnviada $noticia, ?Conta $conta): array
    {
        if (!in_array($noticia->sobre, self::SOBRE, true)) {
            return ['sobre' => 'Diga sobre o que é a notícia.'];
        }
        if ($noticia->sobre === NoticiaEnviada::SOBRE_PEDIDO) {
            return $this->pedido($noticia->visitaId, $conta);
        }

        return $noticia->atividade === null ? [] : $this->atividade($noticia->atividade);
    }

    /** @return array<string, string> */
    private function pedido(?int $visitaId, ?Conta $conta): array
    {
        if ($conta === null) {
            return ['sobre' => 'Entre na sua conta para contar sobre um pedido seu.'];
        }
        $realizados = $this->repositorio->pedidosRealizadosDaConta($conta->id);
        if ($visitaId === null || !in_array($visitaId, $realizados, true)) {
            return ['visita_id' => 'Escolha um dos seus pedidos realizados.'];
        }

        return [];
    }

    /** @return array<string, string> */
    private function atividade(AtividadeExterna $atividade): array
    {
        $erros = [];
        if (!in_array($atividade->tipo, [AtividadeExterna::VISITA, AtividadeExterna::EVENTO], true)) {
            $erros['atividade_tipo'] = 'Escolha visita a outra instituição ou participação em evento.';
        }
        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $atividade->data);
        if ($data === false || $data->format('Y-m-d') !== $atividade->data) {
            $erros['atividade_data'] = 'Informe a data da atividade.';
        }
        if ($atividade->nome === '' || mb_strlen($atividade->nome) > self::NOME_MAXIMO) {
            $erros['atividade_nome'] = 'Diga o nome, com até 255 caracteres.';
        }
        $contatos = filter_var($atividade->contatos, FILTER_VALIDATE_INT);
        if ($contatos === false || $contatos < 0 || $contatos > self::CONTATOS_MAXIMO) {
            $erros['atividade_contatos'] = 'Informe o número de contatos com empresas (0 se nenhum).';
        }

        return $erros + ($atividade->tipo === AtividadeExterna::EVENTO ? $this->doEvento($atividade) : []);
    }

    /** @return array<string, string> */
    private function doEvento(AtividadeExterna $atividade): array
    {
        $erros = [];
        $outros = $atividade->outros;
        $formatos = $this->repositorio->opcoesAceitas(Lista::FormatosEventoExterno);
        if (!$outros->escolheu('atividade_formato_id') && !in_array($atividade->formatoId, $formatos, true)) {
            $erros['atividade_formato_id'] = 'Escolha o formato do evento.';
        }
        $participacoes = $this->repositorio->opcoesAceitas(Lista::Participacoes);
        $participacao = $atividade->participacaoId;
        if (!$outros->escolheu('atividade_participacao_id') && !in_array($participacao, $participacoes, true)) {
            $erros['atividade_participacao_id'] = 'Escolha a participação.';
        }
        // RN-179: escolhido o "Outro", o texto dele.
        $outros->conferir($erros);

        return $erros;
    }
}
