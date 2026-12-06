<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\AnexarGerados;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\ApagarValoresDoPedido;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\ArquivosDosModelos;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\CamposComModelo;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\ConversorDePdf;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\CorrigirDocumento;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\GerarDocumento;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\GerarRascunho;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\LimparGerados;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\PreenchedorDeModelo;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\RepositorioDeGerados;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\RepositorioDeModelos;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\SalvarModelo;
use Firjan\Component\Centro\Administrator\Infra\Cifra\CifraSodium;
use Firjan\Component\Centro\Administrator\Infra\Modelos\AnexosDosPedidosJoomla;
use Firjan\Component\Centro\Administrator\Infra\Modelos\ArquivosDosModelosEmDisco;
use Firjan\Component\Centro\Administrator\Infra\Modelos\ConversorGotenberg;
use Firjan\Component\Centro\Administrator\Infra\Modelos\PreenchedorPhpWord;
use Firjan\Component\Centro\Administrator\Infra\Modelos\RepositorioDeGeradosJoomla;
use Firjan\Component\Centro\Administrator\Infra\Modelos\RepositorioDeModelosJoomla;
use Joomla\CMS\Cache\CacheControllerFactoryInterface;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Http\HttpFactory;

\defined('_JEXEC') or die;

/** Os modelos de documentos (RN-152 a RN-160, ADR 0011), ligados aos adaptadores; sai de CentroComponent. */
final class ComposicaoDosModelos
{
    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function repositorio(): RepositorioDeModelos
    {
        return new RepositorioDeModelosJoomla($this->banco);
    }

    public function gerados(): RepositorioDeGerados
    {
        return new RepositorioDeGeradosJoomla($this->banco);
    }

    public function campos(): CamposComModelo
    {
        return new CamposComModelo((new ComposicaoDosFormularios($this->banco))->registro());
    }

    public function arquivos(): ArquivosDosModelos
    {
        return new ArquivosDosModelosEmDisco();
    }

    public function salvar(): SalvarModelo
    {
        return new SalvarModelo($this->repositorio(), $this->campos(), $this->preenchedor(), $this->arquivos());
    }

    public function gerar(): GerarDocumento
    {
        return new GerarDocumento($this->preenchedor(), $this->conversor(), $this->arquivos());
    }

    public function gerarRascunho(): GerarRascunho
    {
        return new GerarRascunho(
            $this->repositorio(),
            $this->gerados(),
            $this->gerar(),
            $this->arquivos(),
            new CifraSodium()
        );
    }

    public function anexarGerados(): AnexarGerados
    {
        return new AnexarGerados($this->repositorio(), $this->gerados(), $this->arquivos());
    }

    public function corrigir(): CorrigirDocumento
    {
        return new CorrigirDocumento(
            $this->repositorio(),
            $this->gerados(),
            $this->gerarRascunho(),
            $this->arquivos(),
            new AnexosDosPedidosJoomla($this->banco),
            ComposicaoDosAvisos::documentoCorrigido(),
            new CifraSodium()
        );
    }

    public function apagarValores(): ApagarValoresDoPedido
    {
        return new ApagarValoresDoPedido($this->gerados());
    }

    public function limpar(): LimparGerados
    {
        return new LimparGerados($this->gerados(), $this->arquivos());
    }

    public function preenchedor(): PreenchedorDeModelo
    {
        return new PreenchedorPhpWord();
    }

    /** RN-159: a saúde do conversor fica guardada um minuto, mesmo com o cache do site desligado. */
    public function conversor(): ConversorDePdf
    {
        $cache = Factory::getContainer()->get(CacheControllerFactoryInterface::class)->createCacheController(
            'output',
            ['defaultgroup' => 'com_centro_conversor', 'lifetime' => 1, 'caching' => true]
        );

        return new ConversorGotenberg(
            (string) (getenv(ConversorGotenberg::VARIAVEL) ?: ''),
            (new HttpFactory())->getHttp(),
            $cache
        );
    }
}
