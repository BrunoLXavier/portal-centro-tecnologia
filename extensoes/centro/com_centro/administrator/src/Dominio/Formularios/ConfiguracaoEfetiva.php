<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

/**
 * Catálogo mais ajustes (ADR 0008): trava vence ajuste (RN-115), posições fixas e dependentes logo depois do pai
 * (RN-116, RN-117), limites até o teto do campo e do servidor (RN-118). Ajuste de chave que não existe é ignorado.
 */
final class ConfiguracaoEfetiva
{
    /** @var array<string, CampoEfetivo> */
    private array $porChave = [];

    /** @param list<array{BlocoDoCatalogo, list<CampoEfetivo>}> $blocos */
    private function __construct(public readonly Catalogo $catalogo, private readonly array $blocos)
    {
        foreach ($blocos as [, $campos]) {
            foreach ($campos as $campo) {
                $this->porChave[$campo->chave()] = $campo;
            }
        }
    }

    /**
     * @param array<string, self> $comuns a configuração de cada catálogo comum, pela chave
     * @param list<Ajuste> $ajustes
     */
    public static function de(Catalogo $catalogo, array $comuns, array $ajustes, TetoDoServidor $teto): self
    {
        $montagem = new MontagemDaConfiguracao($ajustes, $teto);
        $blocos = [];
        foreach ($montagem->blocosEmOrdem($catalogo) as $bloco) {
            $campos = $bloco->comum === null
                ? $montagem->campos($bloco)
                : (isset($comuns[$bloco->comum]) ? $comuns[$bloco->comum]->todosOsCampos() : []);
            $blocos[] = [$bloco, $campos];
        }

        return new self($catalogo, $blocos);
    }

    /** @return list<array{BlocoDoCatalogo, list<CampoEfetivo>}> na ordem efetiva, também os campos desligados */
    public function blocos(): array
    {
        return $this->blocos;
    }

    public function campo(string $chave): ?CampoEfetivo
    {
        return $this->porChave[$chave] ?? null;
    }

    /** @return list<CampoEfetivo> */
    public function todosOsCampos(): array
    {
        return array_values($this->porChave);
    }

    /**
     * Obrigatório e limites pela configuração (RN-120); formato (e-mail, CPF, datas) fica nas regras do formulário.
     *
     * @param array<string, mixed> $valores por chave do campo
     * @param array<string, list<int>> $arquivos os tamanhos em bytes, por campo de anexo
     * @return array<string, string> mensagem por chave
     */
    public function conferir(array $valores, array $arquivos = []): array
    {
        $erros = [];
        foreach ($this->porChave as $chave => $campo) {
            if (!$campo->aparece || !$this->abre($campo, $valores)) {
                continue;
            }
            $erro = ConferenciaDoCampo::erro($campo, $valores[$chave] ?? null, $arquivos[$chave] ?? []);
            if ($erro !== null) {
                $erros[$chave] = $erro;
            }
        }

        return $erros;
    }

    /**
     * Tira os valores dos campos desligados, também os enviados por requisição forjada.
     *
     * @template T of array<string, mixed>
     * @param T $valores
     * @return T
     */
    public function descartarDesligados(array $valores): array
    {
        foreach ($this->porChave as $chave => $campo) {
            if (!$campo->aparece) {
                unset($valores[$chave]);
            }
        }

        return $valores;
    }

    /** @param array<string, mixed> $valores */
    private function abre(CampoEfetivo $campo, array $valores): bool
    {
        $pai = $campo->catalogo->pai;
        if ($pai === null) {
            return true;
        }
        $valorDoPai = $valores[$pai] ?? null;
        $abre = is_scalar($valorDoPai) && in_array((string) $valorDoPai, $campo->catalogo->abreCom, true);
        $campoDoPai = $this->campo($pai);

        return $abre && ($campoDoPai === null || $this->abre($campoDoPai, $valores));
    }
}
