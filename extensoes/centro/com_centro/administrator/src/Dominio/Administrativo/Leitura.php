<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo;

use Firjan\Component\Centro\Administrator\Dominio\Formatos\Cep;
use Firjan\Component\Centro\Administrator\Dominio\Formatos\Telefone;
use Firjan\Component\Centro\Administrator\Dominio\Formatos\ValorEmReais;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoEfetivo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConfiguracaoEfetiva;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Limites;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Pessoas\Cpf;

/**
 * Lê as respostas de um caminho do formulário (RN-107): cada chamada confere um campo, guarda o valor limpo ou o
 * erro, e marca os sensíveis (RN-111). As opções das listas editáveis chegam prontas, para o domínio não ir ao banco.
 * Com a configuração do formulário (RN-114, RN-118), o campo desligado não se lê, nem forjado, e obrigatório e
 * limites ajustados valem no lugar dos de hoje; o bloco é o do tipo, ou "Entrega e dados contábeis".
 */
final class Leitura
{
    /** Valor da escolha "Outro" nas listas que aceitam texto (rubrica, local de entrega). */
    public const OUTRO = 'outro';

    private const OBRIGATORIO = 'Preencha este campo.';

    /** @var array<string, string> */
    private array $valores = [];

    /** @var array<string, string> */
    private array $erros = [];

    /** @var list<string> */
    private array $sensiveis = [];

    /** @var list<CampoDeAnexo> */
    private array $anexos = [];

    /** @var list<?string> os sensíveis que o caminho perguntou, com resposta ou não: não voltam pela sessão */
    private array $naoVoltam = [];

    private string $bloco = '';

    /**
     * @param array<string, mixed> $entrada os campos do formulário
     * @param array<string, list<int>> $opcoes os ids ativos por lista (valor de Lista)
     */
    public function __construct(
        private readonly array $entrada,
        private readonly array $opcoes = [],
        private readonly ?ConfiguracaoEfetiva $configuracao = null,
    ) {
    }

    /** Passa a ler os campos do bloco; devolve o bloco de antes, para voltar a ele. */
    public function noBloco(string $bloco): string
    {
        $anterior = $this->bloco;
        $this->bloco = $bloco;

        return $anterior;
    }

    public function texto(string $nome, bool $obrigatorio = true, int $maximo = 255, bool $sensivel = false): string
    {
        if (!$this->aparece($nome)) {
            return '';
        }
        $maximo = $this->limites($nome)->caracteres ?? $maximo;
        $obrigatorio = $this->obrigatorio($nome, $obrigatorio);
        $this->naoVoltam[] = $sensivel ? $nome : null;
        $valor = $this->bruto($nome);
        if (mb_strlen($valor) > $maximo) {
            return $this->erro($nome, "Use até {$maximo} caracteres.");
        }

        return $this->guardar($nome, $valor, $obrigatorio, $sensivel);
    }

    /** CPF obrigatório e sensível, com os dígitos verificadores conferidos (RN-86, RN-111). */
    public function cpf(string $nome): string
    {
        if (!$this->aparece($nome)) {
            return '';
        }
        $this->naoVoltam[] = $nome;
        $valor = $this->bruto($nome);
        if ($valor !== '' && Cpf::deTexto($valor) === null) {
            return $this->erro($nome, 'Confira o CPF: os dígitos não batem.');
        }

        return $this->guardar($nome, $valor, $this->obrigatorio($nome, true), true);
    }

    public function data(string $nome, bool $obrigatorio = true, bool $sensivel = false): string
    {
        if (!$this->aparece($nome)) {
            return '';
        }
        $obrigatorio = $this->obrigatorio($nome, $obrigatorio);
        $this->naoVoltam[] = $sensivel ? $nome : null;
        $valor = $this->bruto($nome);
        $data = \DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        if ($valor !== '' && ($data === false || $data->format('Y-m-d') !== $valor)) {
            return $this->erro($nome, 'Informe uma data válida.');
        }

        return $this->guardar($nome, $valor, $obrigatorio, $sensivel);
    }

    /** @param list<string> $opcoes as escolhas fixas do caminho (RN-108) */
    public function escolha(string $nome, array $opcoes, bool $obrigatorio = true): string
    {
        if (!$this->aparece($nome)) {
            return '';
        }
        $obrigatorio = $this->obrigatorio($nome, $obrigatorio);
        $valor = $this->bruto($nome);
        if ($valor !== '' && !in_array($valor, $opcoes, true)) {
            return $this->erro($nome, 'Escolha uma das opções.');
        }

        return $this->guardar($nome, $valor, $obrigatorio, false);
    }

    public function simOuNao(string $nome, bool $obrigatorio = true): ?bool
    {
        $valor = $this->escolha($nome, ['1', '0'], $obrigatorio);

        return $valor === '' ? null : $valor === '1';
    }

    /** Se a lista tem opções ativas para escolher (RN-148: sem nenhuma, o dado contábil é digitado). */
    public function temOpcoes(Lista $lista): bool
    {
        return ($this->opcoes[$lista->value] ?? []) !== [];
    }

    /** Uma opção de lista editável; com $comOutro, "outro" pede o texto em "{nome}_outro". */
    public function opcao(string $nome, Lista $lista, bool $comOutro = false): string
    {
        if (!$this->aparece($nome)) {
            return '';
        }
        $valor = $this->bruto($nome);
        if ($comOutro && $valor === self::OUTRO) {
            $this->valores[$nome] = self::OUTRO;
            $this->texto($nome . '_outro', true, 150);

            return $valor;
        }
        if ($valor !== '' && !in_array((int) $valor, $this->opcoes[$lista->value] ?? [], true)) {
            return $this->erro($nome, 'Escolha uma das opções da lista.');
        }

        return $this->guardar($nome, $valor, $this->obrigatorio($nome, true), false);
    }

    /** Telefone brasileiro com DDD ou internacional com "+" (RN-136), guardado no formato. */
    public function telefone(string $nome, bool $obrigatorio = true): string
    {
        $ler = static fn (string $valor): ?string => Telefone::deTexto($valor)?->formatado();

        return $this->noFormato($nome, $obrigatorio, $ler, Telefone::MENSAGEM);
    }

    public function cep(string $nome, bool $obrigatorio = true): string
    {
        $ler = static fn (string $valor): ?string => Cep::deTexto($valor)?->formatado();

        return $this->noFormato($nome, $obrigatorio, $ler, Cep::MENSAGEM);
    }

    /** Valor em reais maior que zero (RN-136), guardado com ponto e duas casas, como antes. */
    public function valor(string $nome, bool $obrigatorio = true): string
    {
        $ler = static fn (string $valor): ?string => ValorEmReais::deTexto($valor)?->decimal();

        return $this->noFormato($nome, $obrigatorio, $ler, ValorEmReais::MENSAGEM);
    }

    public function anexo(string $nome, int $maximo = CampoDeAnexo::MAXIMO_PADRAO, bool $obrigatorio = true): void
    {
        if (!$this->aparece($nome)) {
            return;
        }
        $limites = $this->limites($nome);
        $megabytes = $limites?->megabytes;
        $this->anexos[] = new CampoDeAnexo(
            $nome,
            $limites->arquivos ?? $maximo,
            $this->obrigatorio($nome, $obrigatorio),
            $megabytes === null ? RegraDosAnexos::MAXIMO_DE_BYTES : $megabytes * RegraDosAnexos::MEGABYTE
        );
    }

    public function respostas(): Respostas
    {
        return new Respostas(
            $this->valores,
            $this->erros,
            $this->sensiveis,
            $this->anexos,
            array_values(array_filter($this->naoVoltam, 'is_string'))
        );
    }

    private function efetivo(string $nome): ?CampoEfetivo
    {
        return $this->configuracao?->campoDoBloco($this->bloco, $nome);
    }

    private function aparece(string $nome): bool
    {
        return $this->efetivo($nome)->aparece ?? true;
    }

    /** O obrigatório de hoje, a não ser que a administração o tenha mudado em relação ao catálogo. */
    private function obrigatorio(string $nome, bool $deHoje): bool
    {
        $efetivo = $this->efetivo($nome);

        return $efetivo === null || $efetivo->obrigatorio === $efetivo->catalogo->obrigatorio
            ? $deHoje
            : $efetivo->obrigatorio;
    }

    /** Os limites do campo ajustado; sem ajuste, nulo, e valem os de hoje. */
    private function limites(string $nome): ?Limites
    {
        $efetivo = $this->efetivo($nome);

        return $efetivo !== null && $efetivo->mudado ? $efetivo->limites : null;
    }

    /** @param \Closure(string): ?string $ler o valor no formato guardado, ou null fora do formato */
    private function noFormato(string $nome, bool $obrigatorio, \Closure $ler, string $mensagem): string
    {
        if (!$this->aparece($nome)) {
            return '';
        }
        $valor = $this->bruto($nome);
        if ($valor !== '') {
            $valor = $ler($valor);
            if ($valor === null) {
                return $this->erro($nome, $mensagem);
            }
        }

        return $this->guardar($nome, $valor, $this->obrigatorio($nome, $obrigatorio), false);
    }

    private function bruto(string $nome): string
    {
        $valor = $this->entrada[$nome] ?? '';

        return is_scalar($valor) ? trim((string) $valor) : '';
    }

    private function guardar(string $nome, string $valor, bool $obrigatorio, bool $sensivel): string
    {
        if ($valor === '') {
            return $obrigatorio ? $this->erro($nome, self::OBRIGATORIO) : '';
        }
        $this->valores[$nome] = $valor;
        if ($sensivel) {
            $this->sensiveis[] = $nome;
        }

        return $valor;
    }

    private function erro(string $nome, string $mensagem): string
    {
        $this->erros[$nome] = $mensagem;

        return '';
    }
}
