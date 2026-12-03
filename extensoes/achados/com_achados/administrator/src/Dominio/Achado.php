<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Dominio;

use DateTimeImmutable;

/**
 * Chamado de achado. Nasce Aberto (RN-ACH-07); toda mudança de estado acrescenta uma entrada ao histórico, que não
 * se edita (RN-ACH-08); comentar não muda o estado (RN-ACH-09). Não há exclusão.
 */
final class Achado
{
    /** @var list<MudancaDeEstado> */
    private array $historico = [];

    /** @var list<Comentario> */
    private array $comentarios = [];

    private ?DateTimeImmutable $encerradoEm = null;

    /** @param list<Marcacao> $marcacoes */
    private function __construct(
        public readonly int $autorId,
        public readonly array $marcacoes,
        private EstadoAchado $estado
    ) {
    }

    /** Valida RN-ACH-02 (comentário e limite de marcações numeradas) e RN-ACH-03 (descrição sem marcações). */
    public static function registrar(DadosDoRegistro $dados, int $limiteDeMarcacoes): self
    {
        $numeradas = array_values(array_filter(
            $dados->marcacoes,
            static fn (Marcacao $marcacao): bool => $marcacao->tipo->numerada()
        ));
        if (count($numeradas) > $limiteDeMarcacoes) {
            throw new RegistroInvalido('marcacoes_demais');
        }
        foreach ($numeradas as $posicao => $marcacao) {
            if ($marcacao->numero !== $posicao + 1) {
                throw new RegistroInvalido('numeracao_invalida');
            }
        }
        if ($numeradas === [] && trim($dados->descricao) === '') {
            throw new RegistroInvalido('sem_descricao');
        }
        $achado = new self($dados->autorId, $dados->marcacoes, EstadoAchado::Aberto);
        $achado->historico[] = new MudancaDeEstado(null, EstadoAchado::Aberto, $dados->autorId, null, $dados->quando);

        return $achado;
    }

    /** Reconstrói um chamado gravado, sem passar pelas regras do registro. */
    public static function gravado(int $autorId, EstadoAchado $estado, ?DateTimeImmutable $encerradoEm): self
    {
        $achado = new self($autorId, [], $estado);
        $achado->encerradoEm = $encerradoEm;

        return $achado;
    }

    /** A administração move para qualquer estado, inclusive de volta de um encerrado (RN-ACH-07). */
    public function mudarEstado(
        EstadoAchado $destino,
        int $autorId,
        ?string $comentario,
        DateTimeImmutable $quando
    ): MudancaDeEstado {
        if ($destino === $this->estado) {
            throw new RegistroInvalido('mesmo_estado');
        }
        $texto = $comentario !== null && trim($comentario) !== '' ? trim($comentario) : null;
        $mudanca = new MudancaDeEstado($this->estado, $destino, $autorId, $texto, $quando);
        $this->historico[] = $mudanca;
        $this->estado = $destino;
        $this->encerradoEm = $destino->encerrado() ? $quando : null;

        return $mudanca;
    }

    public function comentar(int $autorId, string $texto, DateTimeImmutable $quando): Comentario
    {
        $comentario = new Comentario($autorId, trim($texto), $quando);
        $this->comentarios[] = $comentario;

        return $comentario;
    }

    public function estado(): EstadoAchado
    {
        return $this->estado;
    }

    public function encerradoEm(): ?DateTimeImmutable
    {
        return $this->encerradoEm;
    }

    /** @return list<MudancaDeEstado> */
    public function historico(): array
    {
        return $this->historico;
    }

    /** @return list<Comentario> */
    public function comentarios(): array
    {
        return $this->comentarios;
    }
}
