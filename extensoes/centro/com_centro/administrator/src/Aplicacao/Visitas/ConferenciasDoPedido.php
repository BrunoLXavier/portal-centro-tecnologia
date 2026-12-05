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
     * contábeis só com a alimentação que pede.
     *
     * @param array<string, string> $erros
     */
    public function apoio(ApoioDoPredio $apoio, array &$erros): void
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
        if ($this->opcoes->pedeContabeis($apoio->alimentacaoId) && $apoio->dadosContabeis === '') {
            $erros['dados_contabeis'] = 'Informe os dados contábeis para esta alimentação.';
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
     * fecham quando a alimentação escolhida não os pede (RN-28).
     *
     * @param array<string, mixed> $campos como vêm do site
     * @param array<string, string> $erros
     * @param array<string, list<int>> $arquivos
     */
    public function ajustar(string $formulario, array $campos, array &$erros, array $arquivos = []): void
    {
        $fechados = $this->opcoes->pedeContabeis(CamposDoFormulario::id($campos, 'alimentacao_id'))
            ? [] : ['dados_contabeis'];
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
