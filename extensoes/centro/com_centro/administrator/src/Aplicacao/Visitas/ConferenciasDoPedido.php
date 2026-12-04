<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use InvalidArgumentException;

/**
 * As conferências que a visita e o evento dividem (RN-13, RN-24, RN-28, RN-48): período, quem pede, apoio do
 * prédio e ciência dos prazos. Cada uma junta as mensagens por nome de campo.
 */
final class ConferenciasDoPedido
{
    private const TAMANHO_MAXIMO = 150;
    private const TELEFONE_MAXIMO = 30;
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
    public function quemPede(QuemPede $quem, array &$erros): void
    {
        $obrigatorios = [
            'unidade_id' => $quem->unidadeId === null,
            'cargo_id' => $quem->cargoId === null,
            'demandante' => $quem->demandante === '',
        ];
        foreach (array_keys(array_filter($obrigatorios)) as $campo) {
            $erros[$campo] = 'Preencha este campo.';
        }
        if (mb_strlen($quem->demandante) > self::TAMANHO_MAXIMO) {
            $erros['demandante'] = 'Use até 150 caracteres.';
        }
        if (mb_strlen($quem->telefone) > self::TELEFONE_MAXIMO) {
            $erros['telefone'] = 'Use até 30 caracteres.';
        }
        // RN-24: a administração responde por este e-mail.
        $email = $quem->email;
        if (mb_strlen($email) > self::TAMANHO_MAXIMO || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $erros['email'] = 'Informe um e-mail válido, como nome@exemplo.invalid.';
        }
    }

    /**
     * RN-28: pessoas previstas sempre; placas só com estacionamento; dados contábeis só com a alimentação que pede.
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
