<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Dominio\Formatos\Cep;
use Firjan\Component\Centro\Administrator\Dominio\Formatos\Placa;
use Firjan\Component\Centro\Administrator\Dominio\Formatos\Telefone;
use Firjan\Component\Centro\Administrator\Dominio\Formatos\ValorEmReais;
use Joomla\CMS\Document\Document;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Liga os scripts comuns dos formulários do site e os textos que eles usam: o formulário com `data-indice` ganha
 * blocos numerados e índice (RN-132); o com `data-resumo`, o resumo antes de enviar (RN-133); os campos com
 * `data-formato` e `data-aviso-data`, o formato e os avisos de data (RN-136, RN-138), com as mensagens do domínio; os
 * campos de arquivo em `CartaoDeArquivo`, o cartão por documento (RN-161).
 */
final class FormularioDoSite
{
    private const TEXTOS = ['INDICE', 'INDICE_DE', 'INDICE_ABRIR', 'INDICE_COMPLETO', 'INDICE_ERRO', 'RESUMO_TITULO',
        'RESUMO_AINDA', 'RESUMO_REVISAR', 'RESUMO_VOLTAR', 'RESUMO_CORRIGIR', 'RESUMO_SIM', 'AVISO_BOLETO',
        'AVISO_IDA_HOJE', 'ERRO_IDA', 'ERRO_VOLTA', 'ERRO_PASSAPORTE', 'ERRO_NASCIMENTO'];

    public static function usar(Document $documento): void
    {
        $documento->getWebAssetManager()->useScript('com_centro.formulario-site')
            ->useScript('com_centro.formulario-resumo');
        self::usarFormatos($documento);
        CartaoDeArquivo::usar($documento);
        foreach (self::TEXTOS as $chave) {
            Text::script('COM_CENTRO_SITE_' . $chave);
        }
    }

    /**
     * Só os formatos (RN-136), também fora do com_centro, como no telefone de Minha conta (PEN-010): lá o Joomla não
     * carrega o registro de recursos do componente.
     */
    public static function usarFormatos(Document $documento): void
    {
        $recursos = $documento->getWebAssetManager();
        $recursos->getRegistry()->addExtensionRegistryFile('com_centro');
        $recursos->useScript('com_centro.formatos-site');
        $documento->addScriptOptions('com_centro.formatos', [
            'telefone' => Telefone::MENSAGEM,
            'cep' => Cep::MENSAGEM,
            'valor' => ValorEmReais::MENSAGEM,
            'placas' => Placa::MENSAGEM,
        ]);
    }
}
