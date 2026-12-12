<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RepositorioDeOpcoes;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * RF-60: as respostas do caminho na ficha do painel, na ordem em que foram lidas, com rótulo e valor legível: opções
 * de lista pelo nome, escolhas fixas pelo texto, reais no formato brasileiro e sensíveis decifrados (RN-111, 9B).
 * Rótulo é a chave COM_CENTRO_ADM_<CAMPO> do idioma do site.
 */
final class RespostasDaFicha
{
    /**
     * Campos que guardam o id de uma opção de lista editável (RN-108, RN-148). Os dados contábeis também podem ser o
     * texto digitado com a lista vazia: só a opção da mesma lista vira nome.
     */
    private const OPCOES = [
        'rubrica' => Lista::Rubricas,
        'local_entrega' => Lista::LocaisEntrega,
        'centro_custo' => Lista::CentrosCusto,
        'item_contabil' => Lista::ItensContabeis,
        'classe_valor' => Lista::ClassesValor,
    ];

    /** Campos de escolha fixa e o prefixo da chave de idioma de cada valor. */
    private const ESCOLHAS = [
        'tipo_cadastro' => 'COM_CENTRO_ADM_CADASTRO_',
        'forma_envio' => 'COM_CENTRO_ADM_ENVIO_',
        'cnpj' => 'COM_CENTRO_ADM_CNPJ_',
        'tipo_pagamento' => 'COM_CENTRO_ADM_PAGAMENTO_',
        'tipo_documento' => 'COM_CENTRO_ADM_DOCUMENTO_',
        'controlados' => 'COM_CENTRO_ADM_CONTROLADOS_',
        'forma_pagamento' => 'COM_CENTRO_ADM_FORMA_',
        'tipo_despesa' => 'COM_CENTRO_ADM_DESPESA_',
        'meio_ida' => 'COM_CENTRO_ADM_MEIO_',
        'meio_volta' => 'COM_CENTRO_ADM_MEIO_',
    ];

    private const SIM_OU_NAO = [
        'com_ar',
        'seguro',
        'contabeis_no_documento',
        'problema_fornecedor',
        'houve_adiantamento',
        'adiantamento',
        'seguro_viagem',
        'manter_trajeto',
        'bagagem',
        'locacao',
        'reembolsavel_dn',
    ];

    private const DATAS = ['vencimento', 'nascimento', 'passaporte_validade', 'data_ida', 'data_volta'];

    private const DINHEIRO = ['valor_conteudo'];

    public function __construct(private readonly RepositorioDeOpcoes $opcoes, private readonly Cifra $cifra)
    {
    }

    /**
     * RN-119: com os nomes, o rótulo é o nome atual do campo no bloco do tipo ou, se ele não tem o campo, no de
     * "Entrega e dados contábeis", com a marca do campo desligado.
     *
     * @param string $json a coluna respostas: {"valores": {...}, "cifrados": [...]}
     * @param list<NomesDaFicha> $nomes os blocos onde procurar o campo, em ordem
     * @return list<array{string, string, bool}> rótulo em HTML, valor em texto e se é dado pessoal (PEN-004)
     */
    public function linhas(string $json, array $nomes = []): array
    {
        $respostas = json_decode($json, true);
        $valores = is_array($respostas['valores'] ?? null) ? $respostas['valores'] : [];
        $cifrados = is_array($respostas['cifrados'] ?? null) ? $respostas['cifrados'] : [];
        $linhas = [];
        foreach ($valores as $campo => $valor) {
            $cifrado = in_array($campo, $cifrados, true);
            $texto = $cifrado ? $this->decifrado((string) $valor) : (string) $valor;
            $pessoal = $cifrado || in_array($campo, DadoPessoal::DO_ADMINISTRATIVO, true);
            $linhas[] = [self::rotulo((string) $campo, $nomes), $this->legivel((string) $campo, $texto), $pessoal];
        }
        // RN-111: o que o prazo de exclusão apagou continua na ficha, só com o aviso.
        foreach ((array) ($respostas['apagados'] ?? []) as $campo) {
            $linhas[] = [self::rotulo((string) $campo, $nomes), Text::_('COM_CENTRO_ADM_APAGADO'), false];
        }

        return $linhas;
    }

    /**
     * RN-168: as mesmas linhas, separadas pelo bloco de cada campo, na ordem de $nomes; o campo fora de todos vai
     * para o primeiro.
     *
     * @param list<NomesDaFicha> $nomes
     * @return list<list<array{string, string, bool}>>
     */
    public function emGrupos(string $json, array $nomes): array
    {
        $grupos = array_fill(0, max(1, \count($nomes)), []);
        $respostas = json_decode($json, true);
        $campos = array_merge(
            array_keys(is_array($respostas['valores'] ?? null) ? $respostas['valores'] : []),
            (array) ($respostas['apagados'] ?? [])
        );
        foreach ($this->linhas($json, $nomes) as $i => $linha) {
            $campo = (string) ($campos[$i] ?? '');
            $onde = 0;
            foreach ($nomes as $posicao => $bloco) {
                if ($bloco->tem($campo)) {
                    $onde = $posicao;
                    break;
                }
            }
            $grupos[$onde][] = $linha;
        }

        return $grupos;
    }

    /** @param list<NomesDaFicha> $nomes */
    private static function rotulo(string $campo, array $nomes): string
    {
        $chave = 'COM_CENTRO_ADM_' . strtoupper($campo);
        foreach ($nomes as $bloco) {
            if ($bloco->tem($campo)) {
                return $bloco->rotulo($campo, $chave);
            }
        }

        return htmlspecialchars(Text::_($chave), ENT_COMPAT, 'UTF-8');
    }

    private function legivel(string $campo, string $valor): string
    {
        if ($valor === 'outro') {
            return Text::_('COM_CENTRO_ADM_OUTRO');
        }

        $opcao = isset(self::OPCOES[$campo]) && ctype_digit($valor) ? $this->opcoes->opcao((int) $valor) : null;

        return match (true) {
            $opcao !== null && $opcao->lista === self::OPCOES[$campo] => $opcao->nome,
            isset(self::ESCOLHAS[$campo]) => Text::_(self::ESCOLHAS[$campo] . strtoupper($valor)),
            in_array($campo, self::SIM_OU_NAO, true) => Text::_($valor === '1' ? 'COM_CENTRO_SIM' : 'COM_CENTRO_NAO'),
            in_array($campo, self::DINHEIRO, true) => 'R$ ' . number_format((float) $valor, 2, ',', '.'),
            in_array($campo, self::DATAS, true) => implode('/', array_reverse(explode('-', $valor))),
            default => $valor,
        };
    }

    private function decifrado(string $guardado): string
    {
        $claro = $this->cifra->disponivel() ? $this->cifra->decifrar($guardado) : null;

        return $claro ?? Text::_('COM_CENTRO_ADM_ILEGIVEL');
    }
}
