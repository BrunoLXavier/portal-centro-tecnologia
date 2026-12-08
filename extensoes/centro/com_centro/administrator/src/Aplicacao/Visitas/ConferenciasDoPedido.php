<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\AjusteDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante;
use Firjan\Component\Centro\Administrator\Dominio\Formatos\Placa;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Limites;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use InvalidArgumentException;

/**
 * As conferências que a visita e o evento dividem (RN-13, RN-24, RN-28, RN-48): período, solicitante (RN-55), apoio do
 * prédio e ciência dos prazos. Cada uma junta as mensagens por nome de campo.
 */
final class ConferenciasDoPedido
{
    private const PESSOAS_MAXIMO = 65535;
    private const PROJETO_MAXIMO = 255;
    private const INICIATIVAS = ['interna', 'cliente'];
    private const CONTABIL_MAXIMO = 100;
    /** Os dados contábeis e as mensagens de cada um: sem o texto e sem a escolha. */
    private const CONTABEIS = [
        'centro_custo' => ['Informe o centro de custo', 'Escolha o centro de custo.'],
        'item_contabil' => ['Informe o item contábil', 'Escolha o item contábil.'],
        'classe_valor' => ['Informe a classe de valor', 'Escolha a classe de valor.'],
    ];

    public function __construct(private readonly OpcoesDoPedido $opcoes)
    {
    }

    /**
     * RN-13: as duas pontas no horário de funcionamento; o início a partir de hoje; pode atravessar dias.
     *
     * @param array<string, string> $erros
     */
    public function periodo(string $inicioEm, string $fimEm, DateTimeImmutable $agora, array &$erros): ?Intervalo
    {
        $instantes = (new DadosDaVisita(['inicio_em' => $inicioEm, 'fim_em' => $fimEm]))->instantes();
        if ($instantes === null) {
            $erros['inicio_em'] = 'Escolha a data e a hora do início e do fim.';

            return null;
        }
        try {
            $intervalo = new Intervalo(...$instantes);
        } catch (InvalidArgumentException) {
            $erros['fim_em'] = 'O fim precisa vir depois do início.';

            return null;
        }
        if ($intervalo->inicio->format('Y-m-d') < $agora->format('Y-m-d')) {
            $erros['inicio_em'] = 'Escolha um início a partir de hoje.';
        } elseif (($mensagem = $this->opcoes->grade->confere($intervalo)) !== null) {
            $erros[str_starts_with($mensagem, 'O fim') ? 'fim_em' : 'inicio_em'] = $mensagem;
        }

        return $intervalo;
    }

    /** @param array<string, string> $erros */
    public function quemPede(Solicitante $quem, array &$erros): void
    {
        $erros = $quem->erros() + $erros;
    }

    /**
     * RN-28: pessoas previstas sempre; placas só com estacionamento, cada linha começando por uma (RN-136); dados
     * contábeis só com a alimentação que pede (RN-137).
     *
     * @param ?int $unidadeId a unidade de quem pede, para os centros de custo ligados a ela (RN-135)
     * @param array<string, string> $erros
     */
    public function apoio(ApoioDoPredio $apoio, ?int $unidadeId, array &$erros): void
    {
        $pessoas = filter_var($apoio->pessoas, FILTER_VALIDATE_INT);
        if ($pessoas === false || $pessoas < 1 || $pessoas > self::PESSOAS_MAXIMO) {
            $erros['pessoas'] = 'Informe quantas pessoas, em número inteiro.';
        }
        if ($apoio->estacionamento === true && $apoio->placas === '') {
            $erros['placas'] = 'Informe a placa e o modelo de cada carro, um por linha.';
        } elseif ($apoio->estacionamento === true && Placa::linhas($apoio->placas) === null) {
            $erros['placas'] = Placa::MENSAGEM;
        }
        if ($this->pedeContabeis($apoio)) {
            $this->contabeis($apoio, $unidadeId, $erros);
        }
    }

    /**
     * RN-137, RN-148: se cada dado contábil vem da lista. Null quando a alimentação não pede dados contábeis: o que
     * veio neles não foi conferido e não se grava.
     *
     * @return ?array<string, bool>
     */
    public function contabeisPelaLista(ApoioDoPredio $apoio): ?array
    {
        return $this->pedeContabeis($apoio) ? $this->opcoes->contabeisPelaLista() : null;
    }

    /** RN-28 e RN-180: a alimentação marcada na lista ou a "Outro". */
    private function pedeContabeis(ApoioDoPredio $apoio): bool
    {
        return $apoio->alimentacaoOutra || $this->opcoes->pedeContabeis($apoio->alimentacaoId);
    }

    /**
     * RN-137, RN-148: os três obrigatórios. Da lista, uma opção aceita (o centro de custo, entre os ligados à unidade)
     * ou o texto do "Outro"; com a lista vazia, o texto digitado.
     *
     * @param array<string, string> $erros
     */
    private function contabeis(ApoioDoPredio $apoio, ?int $unidadeId, array &$erros): void
    {
        $pelaLista = $this->opcoes->contabeisPelaLista();
        foreach (self::CONTABEIS as $campo => [$informe, $escolha]) {
            $valor = $apoio->contabeis[$campo];
            if (!$pelaLista[$campo]) {
                $this->textoContabil($campo, $valor, $informe, $erros);
            } elseif ($valor === ApoioDoPredio::OUTRO) {
                $this->textoContabil($campo . '_outro', $apoio->outros[$campo], $informe, $erros);
            } elseif (!in_array((int) $valor, $this->opcoes->contabeisAceitos($campo, $unidadeId), true)) {
                $erros[$campo] = $escolha;
            }
        }
    }

    /** @param array<string, string> $erros */
    private function textoContabil(string $campo, string $valor, string $pedido, array &$erros): void
    {
        if ($valor === '' || mb_strlen($valor) > self::CONTABIL_MAXIMO) {
            $erros[$campo] = $pedido . ', com até 100 caracteres.';
        }
    }

    /**
     * RN-26, RN-27: "Qual projeto?" só com Sim; a iniciativa é escolha fixa.
     *
     * @param array<string, string> $erros
     */
    public function projetoEIniciativa(?bool $deProjeto, string $projeto, string $iniciativa, array &$erros): void
    {
        if ($deProjeto === true && ($projeto === '' || mb_strlen($projeto) > self::PROJETO_MAXIMO)) {
            $erros['projeto'] = 'Diga qual projeto, com até 255 caracteres.';
        }
        if (!in_array($iniciativa, self::INICIATIVAS, true)) {
            $erros['iniciativa'] = 'Escolha de quem foi a iniciativa.';
        }
    }

    /**
     * RN-120: as mensagens de hoje juntas com a configuração do formulário e do Solicitante. Os dados contábeis se
     * fecham quando a alimentação escolhida não os pede (RN-28, RN-137).
     *
     * @param array<string, mixed> $campos como vêm do site
     * @param array<string, string> $erros
     * @param array<string, list<int>> $arquivos
     */
    public function ajustar(string $formulario, array $campos, array &$erros, array $arquivos = []): void
    {
        $fechados = $this->pedeContabeis(new ApoioDoPredio($campos)) ? [] : array_keys(self::CONTABEIS);
        $erros = $this->ajuste($formulario)->erros($erros, $campos, $arquivos, $fechados);
    }

    /** Os limites do campo pela configuração (RN-118), ou nulo sem ela. */
    public function limites(string $formulario, string $campo): ?Limites
    {
        return $this->ajuste($formulario)->limites($campo);
    }

    public function aparece(string $formulario, string $campo): bool
    {
        return $this->ajuste($formulario)->aparece($campo);
    }

    private function ajuste(string $formulario): AjusteDoEnvio
    {
        return AjusteDoEnvio::de($this->opcoes->configuracao, $formulario, ['nome' => 'demandante']);
    }

    /**
     * RN-48: sem a ciência dos prazos, o pedido não vai.
     *
     * @param array<string, string> $erros
     */
    public function ciencia(bool $ciente, array &$erros): void
    {
        if (!$ciente) {
            $erros['ciente'] = 'Marque que leu os prazos.';
        }
    }
}
