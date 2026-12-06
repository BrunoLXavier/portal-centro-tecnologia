<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\Marcador;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\ModeloDeDocumento;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\TipoDeMarcador;

/** RF-74, RN-152, RN-153: grava o modelo, lê os marcadores do Word novo e só publica com todos configurados. */
final class SalvarModelo
{
    public const MAXIMO_DO_WORD = 10 * 1024 * 1024;

    public function __construct(
        private readonly RepositorioDeModelos $modelos,
        private readonly CamposComModelo $campos,
        private readonly PreenchedorDeModelo $preenchedor,
        private readonly ArquivosDosModelos $arquivos,
    ) {
    }

    public function executar(DadosDoModelo $dados, DateTimeImmutable $quando): ResultadoDoModelo
    {
        $atual = $dados->id > 0 ? $this->modelos->modelo($dados->id) : null;
        $erros = $this->erros($dados, $atual);
        if ($erros !== []) {
            return new ResultadoDoModelo(erros: $erros);
        }
        $modelo = new ModeloDeDocumento(
            $dados->id,
            trim($dados->nome),
            $dados->formulario,
            $dados->campo,
            $atual->arquivo ?? '',
            $dados->pedeAssinatura,
            $dados->publicado,
            $this->configurados($dados, $atual->marcadores ?? [])
        );
        $achados = null;
        if ($dados->word !== null) {
            $achados = $this->preenchedor->marcadores($dados->word);
            $modelo = $modelo->comWordNovo($this->arquivos->guardarWord($dados->word), $achados);
        }
        $aConfigurar = $dados->publicado ? $modelo->aConfigurar() : [];
        if ($aConfigurar !== [] || !$modelo->publicado) {
            $modelo = $this->semPublicar($modelo);
        }
        $id = $this->modelos->gravar($modelo, $quando);
        if ($atual !== null && $atual->arquivo !== $modelo->arquivo) {
            $this->arquivos->apagar($atual->arquivo);
        }

        return new ResultadoDoModelo($id, [], $aConfigurar, $achados === null ? -1 : count($achados));
    }

    /** RF-74: apagar tira o Word do disco; os PDFs já gerados ficam nos pedidos. */
    public function apagar(int $id): void
    {
        $modelo = $this->modelos->modelo($id);
        if ($modelo === null) {
            return;
        }
        $this->modelos->apagar($id);
        $this->arquivos->apagar($modelo->arquivo);
    }

    /** @return array<string, string> */
    private function erros(DadosDoModelo $dados, ?ModeloDeDocumento $atual): array
    {
        $erros = [];
        if (trim($dados->nome) === '' || mb_strlen($dados->nome) > 150) {
            $erros['nome'] = 'Informe o nome do modelo, com até 150 caracteres.';
        }
        $outro = $this->modelos->doCampo($dados->formulario, $dados->campo);
        if ($this->campos->campo($dados->formulario, $dados->campo) === null) {
            $erros['campo'] = 'Escolha o campo de arquivo.';
        } elseif ($outro !== null && $outro->id !== $dados->id) {
            $erros['campo'] = 'Este campo já tem o modelo "' . $outro->nome . '".';
        }
        if ($dados->id > 0 && $atual === null) {
            $erros['nome'] = 'Modelo não encontrado.';
        }
        $erroDoWord = $this->erroDoWord($dados->word, $atual === null);
        if ($erroDoWord !== null) {
            $erros['word'] = $erroDoWord;
        }

        return $erros;
    }

    private function erroDoWord(?string $word, bool $novo): ?string
    {
        if ($word === null) {
            return $novo ? 'Envie o arquivo Word (.docx) do modelo.' : null;
        }
        if (filesize($word) > self::MAXIMO_DO_WORD) {
            return 'O Word passa de 10 MB.';
        }

        return $this->arquivos->ehWord($word) ? null : 'O arquivo não é um Word (.docx).';
    }

    /**
     * A configuração enviada, para os marcadores que o modelo já tem; o Word novo decide depois quais ficam.
     *
     * @param list<Marcador> $atuais
     * @return list<Marcador>
     */
    private function configurados(DadosDoModelo $dados, array $atuais): array
    {
        $origens = array_map(
            static fn (OrigemPossivel $origem): string => $origem->valor,
            $this->campos->origens($dados->formulario, $dados->campo)
        );

        return array_map(
            static fn (Marcador $marcador): Marcador => isset($dados->marcadores[$marcador->chave])
                ? self::configurado($marcador, $dados->marcadores[$marcador->chave], $origens)
                : $marcador,
            $atuais
        );
    }

    /**
     * @param array<string, string> $enviado
     * @param list<string> $origens
     */
    private static function configurado(Marcador $marcador, array $enviado, array $origens): Marcador
    {
        $origem = $enviado['origem'] ?? '';

        return new Marcador(
            $marcador->chave,
            mb_substr(trim($enviado['nome'] ?? ''), 0, 150),
            mb_substr(trim($enviado['ajuda'] ?? ''), 0, 500),
            TipoDeMarcador::tryFrom($enviado['tipo'] ?? '') ?? TipoDeMarcador::Texto,
            ($enviado['obrigatorio'] ?? '') === '1',
            ($enviado['sensivel'] ?? '') === '1',
            in_array($origem, $origens, true) ? $origem : null,
            $marcador->ordem
        );
    }

    private function semPublicar(ModeloDeDocumento $modelo): ModeloDeDocumento
    {
        return new ModeloDeDocumento(
            $modelo->id,
            $modelo->nome,
            $modelo->formulario,
            $modelo->campo,
            $modelo->arquivo,
            $modelo->pedeAssinatura,
            false,
            $modelo->marcadores
        );
    }
}
