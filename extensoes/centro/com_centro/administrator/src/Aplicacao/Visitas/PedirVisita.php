<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\DetectorDeConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EscopoDoConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use InvalidArgumentException;

/**
 * Tela 4: qualquer pessoa pede uma visita pelo site. O aviso de conflito considera só visitas aprovadas,
 * para não revelar pedidos pendentes (RN-15, RN-18); sala ocupada, só para o gerente (chamado 22); sem login, valem
 * a armadilha e o limite (RN-23).
 */
final class PedirVisita
{
    private const TAMANHO_MAXIMO = 150;

    private readonly DetectorDeConflito $detector;

    public function __construct(
        private readonly RepositorioDeVisitas $repositorio,
        private readonly LimitadorDeEnvios $limitador,
        private readonly Relogio $relogio,
        private readonly OpcoesDoPedido $opcoes,
    ) {
        $this->detector = new DetectorDeConflito();
    }

    public function executar(
        PedidoDeVisita $pedido,
        ?Conta $conta,
        bool $enviarMesmoComConflito,
        string $chaveDoEnvio
    ): ResultadoDoPedido {
        // O robô recebe a mesma confirmação de quem enviou, para não aprender a desviar (RN-23).
        if ($pedido->caiuNaArmadilha) {
            return ResultadoDoPedido::enviado(null, []);
        }
        $agora = $this->relogio->agora();
        if ($conta === null && !$this->limitador->permite($chaveDoEnvio, $agora)) {
            return ResultadoDoPedido::bloqueado();
        }
        $erros = [];
        $intervalo = $this->intervalo($pedido, $agora, $erros);
        $this->conferirCampos($pedido, $erros);
        if ($erros !== [] || $intervalo === null) {
            return ResultadoDoPedido::invalido($erros);
        }
        $conflitos = $this->conflitosComAprovadas($intervalo, $pedido->salaId);
        // Chamado 22: sala ocupada por visita aprovada só o gerente pede; a administração decide.
        if ($conflitos !== [] && $conta?->ehGerente !== true) {
            return ResultadoDoPedido::invalido(['sala_id' => 'Esta sala está ocupada nesse horário. '
                . 'Escolha outra sala ou outro horário.']);
        }
        if ($conflitos !== [] && !$enviarMesmoComConflito) {
            return ResultadoDoPedido::conflito($conflitos);
        }
        $id = $this->repositorio->registrar(
            $pedido->paraDados($pedido->tipoId, $conta),
            OrigemVisita::Site
        );
        if ($conta === null) {
            $this->limitador->registrar($chaveDoEnvio, $agora);
        }

        return ResultadoDoPedido::enviado($id, $conflitos);
    }

    /** @return list<VisitaPublica> */
    private function conflitosComAprovadas(Intervalo $intervalo, ?int $salaId): array
    {
        $alvo = new Visita(null, $intervalo, $salaId, EstadoVisita::Solicitada);
        $conflitos = $this->detector->conflitos(
            $alvo,
            $this->repositorio->doDia($intervalo->inicio),
            EscopoDoConflito::SoAprovadas
        );
        if ($conflitos === []) {
            return [];
        }
        $ids = array_map(static fn (Visita $visita): int => (int) $visita->id, $conflitos);

        return array_values(array_map(
            static fn (VisitaPublica $visita): VisitaPublica => $visita->comConflito(),
            $this->repositorio->publicas($ids)
        ));
    }

    /** @param array<string, string> $erros */
    private function intervalo(PedidoDeVisita $pedido, DateTimeImmutable $agora, array &$erros): ?Intervalo
    {
        $instantes = $pedido->paraDados(null, null)->instantes();
        if ($instantes === null) {
            $erros['data'] = 'Escolha a data, o início e o fim.';

            return null;
        }
        [$inicio, $fim] = $instantes;
        try {
            $intervalo = new Intervalo($inicio, $fim);
        } catch (InvalidArgumentException) {
            $erros['fim'] = 'O fim precisa vir depois do início.';

            return null;
        }
        if ($pedido->data < $agora->format('Y-m-d')) {
            $erros['data'] = 'Escolha uma data a partir de hoje.';
        } elseif (!$this->opcoes->grade->aceitaODia($inicio)) {
            $erros['data'] = 'Não há visitas neste dia da semana.';
        } elseif (!$this->opcoes->grade->aceita($intervalo)) {
            $erros['inicio'] = 'Escolha horários dentro do horário de funcionamento.';
        }

        return $intervalo;
    }

    /** @param array<string, string> $erros */
    private function conferirCampos(PedidoDeVisita $pedido, array &$erros): void
    {
        $this->conferirOrganizacoes($pedido, $erros);
        $this->conferirLista($pedido->objetivoId, $pedido->objetivoTexto, 'objetivo', $erros);
        $obrigatorios = [
            'tipo_id' => $pedido->tipoId === null,
            'unidade_id' => $pedido->unidadeId === null,
            'cargo_id' => $pedido->cargoId === null,
            'demandante' => $pedido->demandante === '',
        ];
        foreach (array_keys(array_filter($obrigatorios)) as $campo) {
            $erros[$campo] = 'Preencha este campo.';
        }
        if (mb_strlen($pedido->demandante) > self::TAMANHO_MAXIMO) {
            $erros['demandante'] = 'Use até 150 caracteres.';
        }
        // RN-24: a administração responde por este e-mail.
        if (
            mb_strlen($pedido->email) > self::TAMANHO_MAXIMO
            || filter_var($pedido->email, FILTER_VALIDATE_EMAIL) === false
        ) {
            $erros['email'] = 'Informe um e-mail válido, como nome@exemplo.invalid.';
        }
    }

    /**
     * RN-05: ao menos uma organização, da lista ou digitada; cada nome digitado com até 150 caracteres.
     *
     * @param array<string, string> $erros
     */
    private function conferirOrganizacoes(PedidoDeVisita $pedido, array &$erros): void
    {
        if ($pedido->organizacoes === [] && $pedido->organizacoesTexto === []) {
            $erros['organizacoes'] = 'Inclua ao menos uma organização, da lista ou digitada.';
        }
        foreach ($pedido->organizacoesTexto as $texto) {
            if (mb_strlen($texto) > self::TAMANHO_MAXIMO) {
                $erros['organizacoes_texto'] = 'Use até 150 caracteres em cada organização.';
            }
        }
    }

    /** @param array<string, string> $erros */
    private function conferirLista(int $id, string $texto, string $campo, array &$erros): void
    {
        if ($id === PedidoDeVisita::NAO_ESTA_NA_LISTA) {
            if ($texto === '' || mb_strlen($texto) > self::TAMANHO_MAXIMO) {
                $erros["{$campo}_texto"] = 'Digite o nome, com até 150 caracteres.';
            }
        } elseif ($id <= 0) {
            $erros["{$campo}_id"] = 'Escolha uma opção da lista.';
        }
    }
}
