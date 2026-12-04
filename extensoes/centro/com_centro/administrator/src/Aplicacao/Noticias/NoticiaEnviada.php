<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Noticias;

/** Os campos do formulário "Enviar notícia" (tela 7) como vêm do site (RN-30, RN-37, RN-44). */
final readonly class NoticiaEnviada
{
    /** Nome do campo escondido que só robôs preenchem (RN-23, RN-38). */
    public const ARMADILHA = 'site_web';

    public string $titulo;
    public string $texto;
    public int $categoriaId;
    public ?int $edicaoId;
    public ?int $secaoId;
    public string $fotoDescricao;
    public string $autorizacao;
    /** @var list<string> uma descrição para cada foto de "Mais fotos", pela posição */
    public array $maisFotosDescricoes;
    public string $botaoTexto;
    public string $botaoEndereco;
    public string $nome;
    public string $email;
    public ?int $cargoId;
    public ?int $unidadeId;
    public bool $caiuNaArmadilha;

    /** @param array<string, mixed> $campos com os nomes dos campos do formulário */
    public function __construct(array $campos)
    {
        $this->titulo = self::texto($campos, 'titulo');
        $this->texto = self::texto($campos, 'texto');
        $this->categoriaId = (int) self::texto($campos, 'categoria_id');
        $edicao = (int) self::texto($campos, 'edicao_id');
        $this->edicaoId = $edicao > 0 ? $edicao : null;
        $secao = (int) self::texto($campos, 'secao_id');
        $this->secaoId = $secao > 0 ? $secao : null;
        $this->fotoDescricao = self::texto($campos, 'foto_descricao');
        $this->autorizacao = self::texto($campos, 'autorizacao');
        $descricoes = is_array($campos['mais_fotos_descricao'] ?? null) ? $campos['mais_fotos_descricao'] : [];
        $this->maisFotosDescricoes = array_values(array_map(
            static fn (mixed $descricao): string => is_scalar($descricao) ? trim((string) $descricao) : '',
            $descricoes
        ));
        $this->botaoTexto = self::texto($campos, 'botao_texto');
        $this->botaoEndereco = self::texto($campos, 'botao_endereco');
        $this->nome = self::texto($campos, 'nome');
        $this->email = self::texto($campos, 'email');
        $cargo = (int) self::texto($campos, 'cargo_id');
        $this->cargoId = $cargo > 0 ? $cargo : null;
        $unidade = (int) self::texto($campos, 'unidade_id');
        $this->unidadeId = $unidade > 0 ? $unidade : null;
        $this->caiuNaArmadilha = self::texto($campos, self::ARMADILHA) !== '';
    }

    /** @param array<string, mixed> $campos */
    private static function texto(array $campos, string $nome): string
    {
        $valor = $campos[$nome] ?? '';

        return is_scalar($valor) ? trim((string) $valor) : '';
    }
}
