<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RepositorioDeOpcoes;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * RF-60: as respostas do caminho na ficha do painel, na ordem em que foram lidas, com rótulo e valor legível: opções
 * de lista pelo nome, escolhas fixas pelo texto, reais no formato brasileiro e sensíveis decifrados (RN-111, 9B).
 * Rótulo é a chave COM_CENTRO_ADM_<CAMPO> do idioma do site.
 */
final class RespostasDaFicha
{
    /** Campos que guardam o id de uma opção de lista editável (RN-108). */
    private const OPCOES = ['rubrica', 'local_entrega', 'centro_custo'];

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
     * @param string $json a coluna respostas: {"valores": {...}, "cifrados": [...]}
     * @return list<array{string, string}> rótulo e valor
     */
    public function linhas(string $json): array
    {
        $respostas = json_decode($json, true);
        $valores = is_array($respostas['valores'] ?? null) ? $respostas['valores'] : [];
        $cifrados = is_array($respostas['cifrados'] ?? null) ? $respostas['cifrados'] : [];
        $linhas = [];
        foreach ($valores as $campo => $valor) {
            $texto = in_array($campo, $cifrados, true) ? $this->decifrado((string) $valor) : (string) $valor;
            $rotulo = Text::_('COM_CENTRO_ADM_' . strtoupper((string) $campo));
            $linhas[] = [$rotulo, $this->legivel((string) $campo, $texto)];
        }
        // RN-111: o que o prazo de exclusão apagou continua na ficha, só com o aviso.
        foreach ((array) ($respostas['apagados'] ?? []) as $campo) {
            $linhas[] = [Text::_('COM_CENTRO_ADM_' . strtoupper((string) $campo)), Text::_('COM_CENTRO_ADM_APAGADO')];
        }

        return $linhas;
    }

    private function legivel(string $campo, string $valor): string
    {
        if ($valor === 'outro') {
            return Text::_('COM_CENTRO_ADM_OUTRO');
        }

        return match (true) {
            in_array($campo, self::OPCOES, true) => $this->opcoes->opcao((int) $valor)->nome ?? $valor,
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
