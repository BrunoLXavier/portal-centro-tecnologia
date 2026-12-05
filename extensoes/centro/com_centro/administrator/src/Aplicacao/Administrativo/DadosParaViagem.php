<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use Firjan\Component\Centro\Administrator\Dominio\Pessoas\Cpf;

/**
 * "Dados para viagem" de Minha conta (RN-113): nascimento, RG, CPF, passaporte e validade, CNH e endereço, todos
 * opcionais. Guardados cifrados juntos; o pedido de viagem usa uma cópia.
 */
final readonly class DadosParaViagem
{
    public const CAMPOS = ['nascimento', 'rg', 'cpf', 'passaporte', 'passaporte_validade', 'cnh', 'endereco'];
    private const DATAS = ['nascimento', 'passaporte_validade'];

    /** @param array<string, string> $valores só os campos de CAMPOS, sem vazios */
    private function __construct(public array $valores)
    {
    }

    /** @param array<mixed> $campos */
    public static function doFormulario(array $campos): self
    {
        $valores = [];
        foreach (self::CAMPOS as $campo) {
            $valor = is_scalar($campos[$campo] ?? null) ? trim((string) $campos[$campo]) : '';
            if ($valor !== '') {
                $valores[$campo] = mb_substr($valor, 0, 255);
            }
        }

        return new self($valores);
    }

    public function valor(string $campo): string
    {
        return $this->valores[$campo] ?? '';
    }

    public function vazio(): bool
    {
        return $this->valores === [];
    }

    /** @return array<string, string> mensagem por campo */
    public function erros(): array
    {
        $erros = [];
        foreach (self::DATAS as $campo) {
            $valor = $this->valor($campo);
            $data = \DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
            if ($valor !== '' && ($data === false || $data->format('Y-m-d') !== $valor)) {
                $erros[$campo] = 'Informe uma data válida.';
            }
        }
        if ($this->valor('cpf') !== '' && Cpf::deTexto($this->valor('cpf')) === null) {
            $erros['cpf'] = 'Confira o CPF: os dígitos não batem. Ou deixe o campo vazio.';
        }

        return $erros;
    }

    public function paraJson(): string
    {
        return json_encode($this->valores, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public static function deJson(string $json): self
    {
        $valores = json_decode($json, true);

        return self::doFormulario(is_array($valores) ? $valores : []);
    }
}
