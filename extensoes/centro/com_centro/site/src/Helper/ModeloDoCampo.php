<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\GerarRascunho;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\Marcador;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\ModeloDeDocumento;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/**
 * RN-155, RN-159: a faixa do modelo logo abaixo do rótulo do campo de arquivo. Sem modelo publicado, nada (o campo
 * fica como hoje); com o conversor no ar, também "Preencher no site", que o modelo-site.js abre.
 */
final class ModeloDoCampo
{
    private const TEXTOS = ['FECHAR', 'GERAR', 'CANCELAR', 'GERANDO', 'DO_SOLICITANTE', 'DO_FORMULARIO', 'SENSIVEL',
        'SENSIVEL_AJUDA', 'FALHOU', 'LIMITE', 'REVISE', 'GERADO_AS', 'PAGINA', 'PAGINAS', 'VER', 'REFAZER', 'TIRAR',
        'ASSINAR', 'ASSINAR_AVISO', 'PASSO_1', 'PASSO_2', 'PASSO_3', 'OBRIGATORIO'];

    /** @var array<string, ModeloDeDocumento>|null os publicados, por "formulario|campo", lidos uma vez por página */
    private static ?array $publicados = null;
    private static ?bool $conversorNoAr = null;
    private static bool $scriptLigado = false;

    public static function faixa(string $formulario, string $campo): string
    {
        $modelo = self::publicados()[$formulario . '|' . $campo] ?? null;
        if ($modelo === null) {
            return '';
        }
        self::ligarScript();
        $noAr = self::conversorNoAr();
        $baixar = Uri::base() . 'index.php?option=com_centro&task=modelo.baixar&id=' . $modelo->id;
        $nome = htmlspecialchars($modelo->nome, ENT_QUOTES, 'UTF-8');
        $dica = $noAr ? 'COM_CENTRO_SITE_MODELO_DICA' : 'COM_CENTRO_SITE_MODELO_DICA_FORA';
        $assinatura = Text::_($modelo->pedeAssinatura ? 'COM_CENTRO_SITE_MODELO_COM_ASSINATURA' : $dica);

        return '<div class="centro-modelo" data-campo="' . htmlspecialchars($campo, ENT_QUOTES, 'UTF-8') . '"'
            . self::atributos($modelo) . self::devolvido($formulario, $modelo) . '>'
            . '<div class="centro-modelo__faixa"><div class="centro-modelo__doc">'
            . Text::sprintf('COM_CENTRO_SITE_MODELO_NOME', $nome) . '<small>' . $assinatura . '</small></div>'
            . '<a class="centro-modelo__baixar" href="' . $baixar . '">' . Text::_('COM_CENTRO_SITE_MODELO_BAIXAR')
            . '</a>'
            . ($noAr ? '<button type="button" class="btn btn-outline-primary btn-sm" data-modelo-preencher>'
                . Text::_('COM_CENTRO_SITE_MODELO_PREENCHER') . '</button>' : '')
            . '</div>'
            . ($noAr ? '' : '<p class="centro-modelo__fora">' . Text::_('COM_CENTRO_SITE_MODELO_FORA_DO_AR') . '</p>')
            . '<div class="centro-modelo__gerado" aria-live="polite"></div></div>';
    }

    /** O que o modelo-janela.js precisa para abrir a janela do modelo: id, nome, assinatura e marcadores. */
    public static function atributos(ModeloDeDocumento $modelo): string
    {
        return ' data-modelo="' . $modelo->id . '" data-nome="' . htmlspecialchars($modelo->nome, ENT_QUOTES, 'UTF-8')
            . '" data-assinatura="' . (int) $modelo->pedeAssinatura . '" data-marcadores="'
            . htmlspecialchars((string) json_encode(self::marcadores($modelo)), ENT_QUOTES, 'UTF-8') . '"';
    }

    /** O gerado que estava no envio recusado volta ao campo (RN-156), se ainda for desta sessão e sem pedido. */
    private static function devolvido(string $formulario, ModeloDeDocumento $modelo): string
    {
        $modelos = CentroComponent::instancia()->modelos();
        foreach (array_reverse(SessaoDosModelos::devolvidos($formulario, $modelo->campo)) as $id) {
            $gerado = $modelos->gerados()->documento($id);
            $caminho = $gerado === null ? null : $modelos->arquivos()->caminho($gerado->arquivo);
            if (
                $caminho !== null && $gerado->pedidoId === null && $gerado->modeloId === $modelo->id
                && hash_equals($gerado->sessao, SessaoDosModelos::resumo())
            ) {
                $dados = ['id' => $id, 'paginas' => GerarRascunho::paginas((string) file_get_contents($caminho))];

                return ' data-gerado="' . htmlspecialchars((string) json_encode($dados), ENT_QUOTES, 'UTF-8') . '"';
            }
        }

        return '';
    }

    /**
     * @return list<array{chave: string, nome: string, ajuda: string, tipo: string, obrigatorio: bool,
     *     sensivel: bool, origem: ?string}>
     */
    private static function marcadores(ModeloDeDocumento $modelo): array
    {
        return array_map(static fn (Marcador $marcador): array => [
            'chave' => $marcador->chave,
            'nome' => $marcador->nome,
            'ajuda' => $marcador->ajuda,
            'tipo' => $marcador->tipo->value,
            'obrigatorio' => $marcador->obrigatorio,
            'sensivel' => $marcador->sensivel,
            'origem' => $marcador->origem,
        ], $modelo->marcadores);
    }

    /** @return array<string, ModeloDeDocumento> */
    private static function publicados(): array
    {
        if (self::$publicados === null) {
            self::$publicados = [];
            foreach (CentroComponent::instancia()->modelos()->repositorio()->todos() as $modelo) {
                if ($modelo->publicado) {
                    self::$publicados[$modelo->formulario . '|' . $modelo->campo] = $modelo;
                }
            }
        }

        return self::$publicados;
    }

    public static function conversorNoAr(): bool
    {
        return self::$conversorNoAr ??= CentroComponent::instancia()->modelos()->conversor()->disponivel();
    }

    /** RN-156: o script e os textos só nas páginas com modelo. */
    public static function ligarScript(): void
    {
        if (self::$scriptLigado) {
            return;
        }
        $aplicacao = Factory::getApplication();
        if (!$aplicacao instanceof CMSWebApplicationInterface) {
            return;
        }
        self::$scriptLigado = true;
        $documento = $aplicacao->getDocument();
        $documento->getWebAssetManager()->useScript('com_centro.modelo-site');
        foreach (self::TEXTOS as $chave) {
            Text::script('COM_CENTRO_MODELO_JS_' . $chave);
        }
        $documento->addScriptOptions('com_centro.modelos', [
            'base' => Uri::base() . 'index.php?option=com_centro&format=raw&task=modelo.',
            'token' => Session::getFormToken(),
        ]);
    }
}
