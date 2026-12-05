<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Pessoas\Cpf;

/**
 * Lê as respostas de um caminho do formulário (RN-107): cada chamada confere um campo, guarda o valor limpo ou o
 * erro, e marca os sensíveis (RN-111). As opções das listas editáveis chegam prontas, para o domínio não ir ao banco.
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

    /**
     * @param array<string, mixed> $entrada os campos do formulário
     * @param array<string, list<int>> $opcoes os ids ativos por lista (valor de Lista)
     */
    public function __construct(private readonly array $entrada, private readonly array $opcoes = [])
    {
    }

    public function texto(string $nome, bool $obrigatorio = true, int $maximo = 255, bool $sensivel = false): string
    {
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
        $this->naoVoltam[] = $nome;
        $valor = $this->bruto($nome);
        if ($valor !== '' && Cpf::deTexto($valor) === null) {
            return $this->erro($nome, 'Confira o CPF: os dígitos não batem.');
        }

        return $this->guardar($nome, $valor, true, true);
    }

    public function data(string $nome, bool $obrigatorio = true, bool $sensivel = false): string
    {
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

    /** Uma opção de lista editável; com $comOutro, "outro" pede o texto em "{nome}_outro". */
    public function opcao(string $nome, Lista $lista, bool $comOutro = false): string
    {
        $valor = $this->bruto($nome);
        if ($comOutro && $valor === self::OUTRO) {
            $this->valores[$nome] = self::OUTRO;
            $this->texto($nome . '_outro', true, 150);

            return $valor;
        }
        if ($valor !== '' && !in_array((int) $valor, $this->opcoes[$lista->value] ?? [], true)) {
            return $this->erro($nome, 'Escolha uma das opções da lista.');
        }

        return $this->guardar($nome, $valor, true, false);
    }

    /** Valor em reais, como "R$ 1.234,56" ou "1234.56"; guardado com ponto e duas casas (foco da revisão 5). */
    public function dinheiro(string $nome, bool $obrigatorio = true): string
    {
        $valor = $this->bruto($nome);
        $limpo = preg_replace('/[^\d,.]/', '', $valor) ?? '';
        $numero = str_contains($limpo, ',') ? str_replace(['.', ','], ['', '.'], $limpo) : $limpo;
        if ($valor !== '' && !is_numeric($numero)) {
            return $this->erro($nome, 'Informe o valor em reais, como 1.234,56.');
        }

        $normalizado = $valor === '' ? '' : number_format((float) $numero, 2, '.', '');

        return $this->guardar($nome, $normalizado, $obrigatorio, false);
    }

    public function anexo(string $nome, int $maximo = CampoDeAnexo::MAXIMO_PADRAO, bool $obrigatorio = true): void
    {
        $this->anexos[] = new CampoDeAnexo($nome, $maximo, $obrigatorio);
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
