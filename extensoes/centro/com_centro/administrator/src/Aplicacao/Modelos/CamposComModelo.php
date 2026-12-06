<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedidoAdministrativo;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedirAcesso;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedirEvento;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\Solicitante;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\RegistroDeCatalogos;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\BlocoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TipoDeCampo;

/** RN-152, RN-153: os campos de arquivo que aceitam modelo e de onde cada marcador pode tirar o valor. */
final class CamposComModelo
{
    public const FORMULARIOS = [PedidoAdministrativo::CHAVE, PedirAcesso::CHAVE, PedirEvento::CHAVE];

    /** Os tipos de campo cujo valor serve a um marcador; arquivo, marcar e sim ou não ficam de fora. */
    private const TIPOS_DE_ORIGEM = [
        TipoDeCampo::Texto,
        TipoDeCampo::TextoLongo,
        TipoDeCampo::Numero,
        TipoDeCampo::Data,
        TipoDeCampo::Escolha,
    ];

    /** No administrativo, os blocos de todos os tipos, além do bloco do próprio campo. */
    private const BLOCOS_COMUNS_DO_ADMINISTRATIVO = ['o_pedido', PedidoAdministrativo::ENTREGA];

    public function __construct(private readonly RegistroDeCatalogos $catalogos)
    {
    }

    /** @return list<CampoComModelo> na ordem dos formulários e dos blocos */
    public function todos(): array
    {
        $campos = [];
        foreach (self::FORMULARIOS as $formulario) {
            $catalogo = $this->catalogos->catalogo($formulario);
            foreach ($catalogo->blocos ?? [] as $bloco) {
                foreach ($bloco->campos as $campo) {
                    if ($campo->tipo === TipoDeCampo::Anexo) {
                        $campos[] = new CampoComModelo(
                            $formulario,
                            $bloco->chave . '.' . $campo->chave,
                            $catalogo->titulo,
                            $bloco->titulo,
                            $campo->rotulo
                        );
                    }
                }
            }
        }

        return $campos;
    }

    public function campo(string $formulario, string $campo): ?CampoComModelo
    {
        foreach ($this->todos() as $candidato) {
            if ($candidato->formulario === $formulario && $candidato->campo === $campo) {
                return $candidato;
            }
        }

        return null;
    }

    /** @return list<OrigemPossivel> os do Solicitante primeiro, depois os do formulário */
    public function origens(string $formulario, string $campo): array
    {
        $alvo = $this->campo($formulario, $campo);
        if ($alvo === null) {
            return [];
        }
        $solicitante = $this->catalogos->catalogo(Solicitante::CHAVE)?->bloco(Solicitante::CHAVE);
        $origens = $this->doBloco($solicitante, OrigemPossivel::SOLICITANTE);
        $blocos = $formulario === PedidoAdministrativo::CHAVE
            ? [...self::BLOCOS_COMUNS_DO_ADMINISTRATIVO, $alvo->bloco()]
            : null;
        foreach ($this->catalogos->catalogo($formulario)->blocos ?? [] as $bloco) {
            if ($bloco->comum === null && ($blocos === null || in_array($bloco->chave, $blocos, true))) {
                $origens = [...$origens, ...$this->doBloco($bloco, OrigemPossivel::FORMULARIO)];
            }
        }

        return $origens;
    }

    /** @return list<OrigemPossivel> */
    private function doBloco(?BlocoDoCatalogo $bloco, string $prefixo): array
    {
        $origens = [];
        foreach ($bloco->campos ?? [] as $campo) {
            if (in_array($campo->tipo, self::TIPOS_DE_ORIGEM, true)) {
                $origens[] = new OrigemPossivel($prefixo . '.' . $campo->chave, $campo->rotulo);
            }
        }

        return $origens;
    }
}
