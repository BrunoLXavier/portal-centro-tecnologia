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

    /**
     * Os campos dos blocos comuns aparecem em blocos(), mas não entram no índice: a chave deles pode repetir a de um
     * campo do formulário (o nome do Solicitante e o do visitante), e cada um se confere pela configuração própria.
     *
     * @param list<array{BlocoDoCatalogo, list<CampoEfetivo>}> $blocos
     * @param array<string, self> $comuns
     * @param array<string, Ajuste> $doBloco o título e a introdução que a administração deu a cada bloco (RN-121)
     */
    private function __construct(
        public readonly Catalogo $catalogo,
        private readonly array $blocos,
        private readonly array $comuns,
        private readonly array $doBloco = [],
    ) {
        foreach ($blocos as [$bloco, $campos]) {
            foreach ($bloco->comum === null ? $campos : [] as $campo) {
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
        $doBloco = [];
        foreach ($ajustes as $ajuste) {
            if ($ajuste->campo === null) {
                $doBloco[$ajuste->bloco] = $ajuste;
            }
        }

        return new self($catalogo, $blocos, $comuns, $doBloco);
    }

    /** O título que a administração deu ao bloco; nulo: o do catálogo (RN-121). */
    public function tituloDoBloco(string $bloco): ?string
    {
        return $this->doBloco[$bloco]->rotulo ?? null;
    }

    /** A introdução que a administração deu ao bloco; nula: o bloco fica sem texto, como hoje (RN-121). */
    public function introducaoDoBloco(string $bloco): ?string
    {
        return $this->doBloco[$bloco]->ajuda ?? null;
    }

    /** @return list<array{BlocoDoCatalogo, list<CampoEfetivo>}> na ordem efetiva, também os campos desligados */
    public function blocos(): array
    {
        return $this->blocos;
    }

    /** A configuração de um bloco comum que o formulário usa (Solicitante, Visitantes). */
    public function comum(string $chave): ?self
    {
        return $this->comuns[$chave] ?? null;
    }

    /** @return list<string> os campos que a administração mudou ou desligou, que a configuração passa a conferir */
    public function ajustados(): array
    {
        $chaves = [];
        foreach ($this->porChave as $chave => $campo) {
            if ($campo->mudado || !$campo->aparece) {
                $chaves[] = $chave;
            }
        }

        return $chaves;
    }

    /** O campo de um bloco: no pedido administrativo, as chaves se repetem entre os tipos (observações). */
    public function campoDoBloco(string $bloco, string $chave): ?CampoEfetivo
    {
        foreach ($this->blocos as [$doCatalogo, $campos]) {
            foreach ($doCatalogo->chave === $bloco ? $campos : [] as $campo) {
                if ($campo->chave() === $chave) {
                    return $campo;
                }
            }
        }

        return null;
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
     * @param list<string> $fechados os campos que uma regra do formulário fechou (os dados contábeis sem a
     *     alimentação que os pede): não são exigidos, como o dependente fechado (RN-117)
     * @return array<string, string> mensagem por chave
     */
    public function conferir(array $valores, array $arquivos = [], array $fechados = []): array
    {
        $erros = [];
        foreach ($this->porChave as $chave => $campo) {
            if (!$campo->aparece || in_array($chave, $fechados, true) || !$this->abre($campo, $valores)) {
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
     * @param array<string, mixed> $valores
     * @return array<string, mixed>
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
