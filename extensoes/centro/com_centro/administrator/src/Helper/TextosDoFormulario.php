<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\RegistroDeCatalogos;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Ajuste;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoEfetivo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Limites;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TetoDoServidor;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TextoAjustado;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TipoDeCampo;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\UserFactoryInterface;

\defined('_JEXEC') or die;

/** Textos das telas Centro › Formulários (RF-63): sempre texto puro, que a tela escapa ao escrever. */
final class TextosDoFormulario
{
    public static function nome(CampoEfetivo $campo): string
    {
        return $campo->rotuloDigitado ?? Text::_($campo->catalogo->rotulo);
    }

    /** RN-146: a ajuda padrão do campo, já traduzida; vazia quando o idioma não tem a chave. */
    public static function ajudaPadrao(CampoDoCatalogo $campo): string
    {
        $chave = $campo->chaveDaAjuda();

        return Factory::getApplication()->getLanguage()->hasKey($chave) ? Text::_($chave) : '';
    }

    /** O limite como a tela mostra; sem valor próprio (texto longo), vale o teto do campo. */
    public static function limite(CampoDoCatalogo $campo, Limites $limites): string
    {
        $tipo = $campo->tipo;
        $limites = $campo->teto->comAjuste($limites);
        $numero = static fn (?int $valor): string => number_format((int) $valor, 0, ',', '.');

        return match ($tipo) {
            TipoDeCampo::Texto, TipoDeCampo::TextoLongo => Text::sprintf(
                'COM_CENTRO_FORMULARIOS_LIMITE_CARACTERES',
                $numero($limites->caracteres)
            ),
            TipoDeCampo::Numero => Text::sprintf(
                'COM_CENTRO_FORMULARIOS_LIMITE_NUMERO',
                $numero($limites->minimo),
                $numero($limites->maximo)
            ),
            TipoDeCampo::Anexo => Text::sprintf(
                'COM_CENTRO_FORMULARIOS_LIMITE_ARQUIVO' . ($limites->arquivos === 1 ? '' : 'S'),
                $numero($limites->arquivos),
                $numero($limites->megabytes)
            ),
            default => Text::_('COM_CENTRO_FORMULARIOS_LIMITE_' . strtoupper($tipo->value)),
        };
    }

    /** O teto do campo, com o tamanho do anexo também até o que o PHP aceita por arquivo (RN-118). */
    public static function teto(CampoDoCatalogo $campo, TetoDoServidor $servidor): Limites
    {
        if ($campo->tipo !== TipoDeCampo::Anexo) {
            return $campo->teto;
        }

        return $campo->teto->limitadoA(new Limites(megabytes: $servidor->megabytesPorArquivo()));
    }

    /**
     * O que o diálogo de editar precisa saber do campo, em JSON no atributo da linha.
     *
     * @return array<string, mixed>
     */
    public static function dados(CampoEfetivo $campo, TetoDoServidor $servidor): array
    {
        $catalogo = $campo->catalogo;

        return [
            'tipo' => $catalogo->tipo->value,
            'limites' => $catalogo->tipo->limitesQueTem(),
            'padrao' => $catalogo->padrao->valores(),
            'teto' => self::teto($catalogo, $servidor)->valores(),
            'rotulo' => Text::_($catalogo->rotulo),
            'ajuda' => self::ajudaPadrao($catalogo),
            'obrigatorio' => $catalogo->obrigatorio,
            'travado' => $catalogo->travado(),
        ];
    }

    /** "Em todos os formulários" ou "Em Pedir visita e Pedir evento" (tela 1). */
    public static function ondeSeUsa(string $comum, RegistroDeCatalogos $registro): string
    {
        $usam = [];
        $todos = 0;
        foreach ($registro->todos() as $catalogo) {
            if (RegistroDeCatalogos::ehComum($catalogo->chave)) {
                continue;
            }
            $todos++;
            if (in_array($comum, $catalogo->comuns(), true)) {
                $usam[] = Text::_($catalogo->titulo);
            }
        }
        if (count($usam) === $todos) {
            return Text::_('COM_CENTRO_FORMULARIOS_EM_TODOS');
        }
        $ultimo = array_pop($usam);
        $lista = $usam === [] ? (string) $ultimo
            : implode(', ', $usam) . ' ' . Text::_('COM_CENTRO_FORMULARIOS_E') . ' ' . $ultimo;

        return Text::sprintf('COM_CENTRO_FORMULARIOS_EM', $lista);
    }

    /** "05/12/2026, por Ana Souza", no fuso de quem vê, ou "Nenhuma". */
    public static function ultimaMudanca(Ajuste|TextoAjustado|null $ajuste): string
    {
        if ($ajuste === null) {
            return Text::_('COM_CENTRO_FORMULARIOS_NENHUMA');
        }
        $quem = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($ajuste->alteradoPor);

        return Text::sprintf(
            'COM_CENTRO_FORMULARIOS_POR',
            HTMLHelper::_('date', $ajuste->alteradoEm->format('Y-m-d H:i:s'), 'd/m/Y'),
            $quem->name !== '' ? $quem->name : '#' . $ajuste->alteradoPor
        );
    }

    /** "Desligado em 05/12/2026", no fuso de quem vê. */
    public static function desligadoEm(CampoEfetivo $campo): string
    {
        return $campo->desligadoEm === null ? '' : Text::sprintf(
            'COM_CENTRO_FORMULARIOS_DESLIGADO_EM',
            HTMLHelper::_('date', $campo->desligadoEm->format('Y-m-d H:i:s'), 'd/m/Y')
        );
    }
}
