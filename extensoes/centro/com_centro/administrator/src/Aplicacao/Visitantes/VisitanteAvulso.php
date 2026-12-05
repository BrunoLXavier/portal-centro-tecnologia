<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitantes;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\CamposDoFormulario;
use Firjan\Component\Centro\Administrator\Dominio\Pessoas\Cpf;

/**
 * Quem chega sem pedido, cadastrado pela recepção (RN-103): nome, dia e horário e ponto focal (texto) obrigatórios;
 * empresa, e-mail, CPF e primeira vez opcionais. O dia e o horário são o relógio de parede do prédio.
 */
final readonly class VisitanteAvulso
{
    private const TAMANHO_MAXIMO = 150;

    public function __construct(
        public string $nome,
        public ?DateTimeImmutable $quando,
        public string $pontoFocal,
        public string $empresa = '',
        public string $email = '',
        public string $cpfDigitado = '',
        public ?bool $primeiraVez = null,
    ) {
    }

    /** @param array<string, mixed> $campos dia em aaaa-mm-dd e hora em hh:mm, como os campos date e time mandam */
    public static function doFormulario(array $campos): self
    {
        $texto = CamposDoFormulario::texto($campos, 'dia') . ' ' . CamposDoFormulario::texto($campos, 'hora');
        $quando = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $texto);

        return new self(
            CamposDoFormulario::texto($campos, 'nome'),
            $quando === false ? null : $quando,
            CamposDoFormulario::texto($campos, 'ponto_focal'),
            CamposDoFormulario::texto($campos, 'empresa'),
            CamposDoFormulario::texto($campos, 'email'),
            CamposDoFormulario::texto($campos, 'cpf'),
            CamposDoFormulario::simOuNao($campos, 'primeira_vez'),
        );
    }

    public function cpf(): ?Cpf
    {
        return $this->cpfDigitado === '' ? null : Cpf::deTexto($this->cpfDigitado);
    }

    /** @return array<string, string> mensagem por campo */
    public function erros(): array
    {
        $erros = [];
        foreach (['nome' => $this->nome, 'ponto_focal' => $this->pontoFocal] as $campo => $valor) {
            if ($valor === '' || mb_strlen($valor) > self::TAMANHO_MAXIMO) {
                $erros[$campo] = 'Preencha este campo, com até 150 caracteres.';
            }
        }
        if ($this->quando === null) {
            $erros['dia'] = 'Informe o dia e o horário.';
        }
        if (mb_strlen($this->empresa) > self::TAMANHO_MAXIMO) {
            $erros['empresa'] = 'Use até 150 caracteres.';
        }
        $emailInvalido = filter_var($this->email, FILTER_VALIDATE_EMAIL) === false;
        if ($this->email !== '' && (mb_strlen($this->email) > self::TAMANHO_MAXIMO || $emailInvalido)) {
            $erros['email'] = 'Informe um e-mail válido, ou deixe o campo vazio.';
        }
        if ($this->cpfDigitado !== '' && $this->cpf() === null) {
            $erros['cpf'] = 'Confira o CPF: os dígitos não batem. Ou deixe o campo vazio.';
        }

        return $erros;
    }
}
