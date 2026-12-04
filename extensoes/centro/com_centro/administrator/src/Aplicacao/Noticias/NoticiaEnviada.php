<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Noticias;

/**
 * Os campos do formulário "Enviar notícia" (tela 7) como vêm do site (RN-30, RN-37, RN-44). A categoria é
 * opcional e edição e seção da Conecta News ficam com a administração (achados 84 e 85); cada foto traz a própria
 * descrição e autorização (achado 86).
 */
final readonly class NoticiaEnviada
{
    /** Nome do campo escondido que só robôs preenchem (RN-23, RN-38). */
    public const ARMADILHA = 'site_web';

    /** RN-53: "Sobre o quê?". */
    public const SOBRE_PEDIDO = 'pedido';
    public const SOBRE_ATIVIDADE = 'atividade';
    public const SOBRE_OUTRO = 'outro';

    public string $titulo;
    public string $texto;
    /** nulo: "Não sei; a administração escolhe" */
    public ?int $categoriaId;
    /** @var list<string> uma descrição por linha de foto do formulário, pela posição */
    public array $fotosDescricoes;
    /** @var list<string> uma autorização por linha de foto do formulário, pela posição */
    public array $fotosAutorizacoes;
    public string $botaoTexto;
    public string $botaoEndereco;
    public string $nome;
    public string $email;
    public ?int $cargoId;
    public ?int $unidadeId;
    public bool $caiuNaArmadilha;
    public string $sobre;
    /** O pedido realizado de que a notícia fala, com "Visita ou evento no prédio". */
    public ?int $visitaId;
    /** Só com "Atividade fora do prédio". */
    public ?AtividadeExterna $atividade;

    /** @param array<string, mixed> $campos com os nomes dos campos do formulário */
    public function __construct(array $campos)
    {
        $this->titulo = self::texto($campos, 'titulo');
        $this->texto = self::texto($campos, 'texto');
        $categoria = (int) self::texto($campos, 'categoria_id');
        $this->categoriaId = $categoria > 0 ? $categoria : null;
        $this->fotosDescricoes = self::lista($campos, 'fotos_descricao');
        $this->fotosAutorizacoes = self::lista($campos, 'fotos_autorizacao');
        $this->botaoTexto = self::texto($campos, 'botao_texto');
        $this->botaoEndereco = self::texto($campos, 'botao_endereco');
        $this->nome = self::texto($campos, 'nome');
        $this->email = self::texto($campos, 'email');
        $cargo = (int) self::texto($campos, 'cargo_id');
        $this->cargoId = $cargo > 0 ? $cargo : null;
        $unidade = (int) self::texto($campos, 'unidade_id');
        $this->unidadeId = $unidade > 0 ? $unidade : null;
        $this->caiuNaArmadilha = self::texto($campos, self::ARMADILHA) !== '';
        $this->sobre = self::texto($campos, 'sobre');
        $visita = (int) self::texto($campos, 'visita_id');
        $this->visitaId = $this->sobre === self::SOBRE_PEDIDO && $visita > 0 ? $visita : null;
        $this->atividade = $this->sobre === self::SOBRE_ATIVIDADE ? new AtividadeExterna($campos) : null;
    }

    /** @param array<string, mixed> $campos */
    private static function texto(array $campos, string $nome): string
    {
        $valor = $campos[$nome] ?? '';

        return is_scalar($valor) ? trim((string) $valor) : '';
    }

    /**
     * @param array<string, mixed> $campos
     * @return list<string>
     */
    private static function lista(array $campos, string $nome): array
    {
        $valores = is_array($campos[$nome] ?? null) ? $campos[$nome] : [];

        return array_values(array_map(
            static fn (mixed $valor): string => is_scalar($valor) ? trim((string) $valor) : '',
            $valores
        ));
    }
}
