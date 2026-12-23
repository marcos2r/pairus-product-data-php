<?php

declare(strict_types=1);

namespace Pairus\Tests;

use Pairus\Http\HttpClientInterface;
use Pairus\Http\Response;
use Pairus\Models\BaseNormativa;
use Pairus\Models\FundamentacaoCampo;
use Pairus\Models\TabelaNormativa;
use Pairus\Models\TaxPredictionResponse;
use Pairus\PairusClient;
use PHPUnit\Framework\TestCase;

class FiscalTest extends TestCase
{
    public function testPredictEnviaVeiculoSomenteQuandoInformado(): void
    {
        $corpos = [];
        $mockHttp = $this->createMock(HttpClientInterface::class);
        $mockHttp->method('request')->willReturnCallback(function (mixed ...$args) use (&$corpos): Response {
            $corpos[] = json_encode($args);
            return new Response(statusCode: 200, headers: [], body: json_encode(['status' => 'sucesso']));
        });
        $client = new PairusClient(apiKey: 'pairus_test_key', httpClient: $mockHttp);
        $client->fiscal->predict(regimeTributario: 'lucro_real', ufOrigem: 'SP', ncm: '87032310');
        $client->fiscal->predict(
            regimeTributario: 'lucro_real',
            ufOrigem: 'SP',
            ncm: '87032310',
            veiculo: ['propulsao' => 'flex', 'potencia_cv' => 116]
        );

        $this->assertStringNotContainsString('veiculo', $corpos[0]);
        $this->assertStringContainsString('potencia_cv', $corpos[1]);
    }

    public function testPredictTaxParsesReformaTributariaCorrectly(): void
    {
        $mockHttp = $this->createMock(HttpClientInterface::class);
        $mockHttp->expects($this->once())
            ->method('request')
            ->willReturn(new Response(
                statusCode: 200,
                headers: ['Content-Type' => 'application/json'],
                body: json_encode([
                    'status' => 'sucesso',
                    'provider' => 'pairus_fiscal_engine',
                    'dados_tributarios' => [
                        'ncm_sugerido' => '22021000',
                        'cest_sugerido' => '0300700',
                        'cfop' => '5405',
                        'cfop_devolucao' => '1411',
                        'icms_cst_csosn' => '500',
                        'icms_aliquota' => 0.0,
                        'icms_aliquota_st' => 18.0,
                        'icms_mva_st' => 40.0,
                        'icms_reducao_bc' => 0.0,
                        'icms_reducao_bc_st' => 0.0,
                        'icms_modalidade_bc' => '3',
                        'icms_modalidade_bc_st' => '4',
                        'pis_cst' => '04',
                        'pis_aliquota' => 0.0,
                        'cofins_cst' => '04',
                        'cofins_aliquota' => 0.0,
                        'ipi_cst' => '53',
                        'ipi_aliquota' => 0.0,
                        'ibscbs' => [
                            'cst' => '000',
                            'cClassTrib' => '000001',
                            'cbs_aliquota' => 8.8,
                            'cbs_diferimento' => 0.0,
                            'cbs_reducao_aliquota' => 0.0,
                            'cbs_aliquota_efetiva' => 8.8,
                            'ibs_aliquota_estadual' => 10.0,
                            'ibs_aliquota_municipal' => 7.7,
                            'ibs_diferimento' => 0.0,
                            'ibs_reducao_aliquota' => 0.0,
                            'ibs_aliquota_efetiva' => 17.7
                        ],
                        'imposto_seletivo' => [
                            'cst' => '001',
                            'cClassTribIS' => '000101',
                            'aliquota' => 1.5
                        ],
                        'aliquota_efetiva_unificada' => 26.5,
                        'motor_ia' => 'pairus_fiscal_engine',
                        'avisos' => ['Produto sujeito a Substituição Tributária.']
                    ]
                ])
            ));

        $client = new PairusClient(apiKey: 'pairus_test_key', httpClient: $mockHttp);

        $resultado = $client->fiscal->predict(
            regimeTributario: 'simples_nacional',
            ufOrigem: 'SP',
            ufDestino: 'RJ',
            finalidade: 'revenda',
            gtin: '7894900010015',
            xProd: 'REFRIGERANTE COCA COLA 2L'
        );

        $this->assertInstanceOf(TaxPredictionResponse::class, $resultado);
        $this->assertNotNull($resultado->dadosTributarios);
        $this->assertSame('22021000', $resultado->dadosTributarios->ncmSugerido);
        $this->assertSame('5405', $resultado->dadosTributarios->cfop);
        $this->assertSame('1411', $resultado->dadosTributarios->cfopDevolucao);
        
        // Validação estrita da Reforma Tributária (IBS / CBS)
        $this->assertSame('000', $resultado->dadosTributarios->ibscbs->cst);
        $this->assertSame('000001', $resultado->dadosTributarios->ibscbs->cClassTrib);
        $this->assertSame(8.8, $resultado->dadosTributarios->ibscbs->cbsAliquotaEfetiva);
        $this->assertSame(17.7, $resultado->dadosTributarios->ibscbs->ibsAliquotaEfetiva);

        // Imposto Seletivo
        $this->assertNotNull($resultado->dadosTributarios->impostoSeletivo);
        $this->assertSame('001', $resultado->dadosTributarios->impostoSeletivo->cst);
        $this->assertSame('000101', $resultado->dadosTributarios->impostoSeletivo->cClassTribIS);
        $this->assertSame(1.5, $resultado->dadosTributarios->impostoSeletivo->aliquota);
    }

    public function testSanitizeFiscalItems(): void
    {
        $mockHttp = $this->createMock(HttpClientInterface::class);
        $mockHttp->expects($this->once())
            ->method('request')
            ->with(
                'POST',
                'https://api.pairus.com.br/v2/fiscal/sanitize',
                $this->anything(),
                $this->callback(function ($body) {
                    $json = json_decode($body, true);
                    // Mesmos nomes do item da predição; o GTIN segue no próprio campo, só com dígitos
                    return $json === ['itens' => [[
                        'ncm' => '00000000',
                        'xProd' => 'LEITE CONDENSADO MOCA 395G',
                        'gtin' => '7891000100103',
                    ]]];
                }),
                30.0
            )
            ->willReturn(new Response(
                statusCode: 200,
                headers: ['Content-Type' => 'application/json'],
                body: json_encode([
                    'status' => 'success',
                    'provider' => 'PAIRUS Soluções Tecnológicas',
                    'total_itens' => 1,
                    'itens' => [
                        [
                            'id' => '7891000100103',
                            'xProd' => 'LEITE CONDENSADO MOCA 395G',
                            'NCM_informado' => '00000000',
                            'CEST_informado' => null,
                            'auditoria_fiscal' => ['ncm_vigente' => false, 'alertas_fiscais' => ['NCM inativo']]
                        ]
                    ]
                ])
            ));

        $client = new PairusClient(apiKey: 'pairus_test_key', httpClient: $mockHttp);
        $res = $client->fiscal->sanitize([
            [
                'gtin' => '789-1000-10010-3',
                'xProd' => 'LEITE CONDENSADO MOCA 395G',
                'ncm' => '00000000'
            ]
        ]);

        $this->assertIsArray($res);
        $this->assertSame(1, $res['total_itens']);
        $this->assertCount(1, $res['itens']);
        $this->assertFalse($res['itens'][0]['auditoria_fiscal']['ncm_vigente']);
    }

    public function testPredictAcceptsTipoRegimeAndParsesReforma2026Fields(): void
    {
        $mockHttp = $this->createMock(HttpClientInterface::class);
        $mockHttp->expects($this->once())
            ->method('request')
            ->with(
                'POST',
                'https://api.pairus.com.br/v2/fiscal/predict',
                $this->anything(),
                $this->callback(function ($body) {
                    $json = json_decode($body, true);
                    return ($json['tipo_regime_ibscbs'] ?? null) === '2';
                }),
                30.0
            )
            ->willReturn(new Response(
                statusCode: 200,
                headers: ['Content-Type' => 'application/json'],
                body: json_encode([
                    'status' => 'success',
                    'provider' => 'PAIRUS Soluções Tecnológicas',
                    'dados_tributarios' => [
                        'ncm_sugerido' => '10063021',
                        'icms_cst_csosn' => '102',
                        'pis_cst' => '06',
                        'cofins_cst' => '06',
                        'ibscbs' => ['cst' => '200', 'cClassTrib' => '200003'],
                        'atividade_simples' => '01',
                        'unidade_tributavel_exportacao' => 'KG',
                    ],
                ])
            ));

        $client = new PairusClient(apiKey: 'pairus_test_key', httpClient: $mockHttp);
        $resultado = $client->fiscal->predict(
            regimeTributario: 'lucro_real',
            ufOrigem: 'SP',
            ncm: '10063021',
            tipoRegimeIbscbs: '2'
        );

        $this->assertNotNull($resultado->dadosTributarios);
        $this->assertSame('01', $resultado->dadosTributarios->atividadeSimples);
        $this->assertSame('KG', $resultado->dadosTributarios->unidadeTributavelExportacao);
        $this->assertSame([], $resultado->dadosTributarios->fundamentacaoCampos);
        $this->assertNull($resultado->dadosTributarios->baseNormativa);
    }

    public function testPredictParsesFundamentacaoEBaseNormativa(): void
    {
        $mockHttp = $this->createMock(HttpClientInterface::class);
        $mockHttp->expects($this->once())
            ->method('request')
            ->willReturn(new Response(
                statusCode: 200,
                headers: ['Content-Type' => 'application/json'],
                body: json_encode([
                    'status' => 'success',
                    'provider' => 'PAIRUS Soluções Tecnológicas',
                    'dados_tributarios' => [
                        'ncm_sugerido' => '22021000',
                        'icms_cst_csosn' => '500',
                        'pis_cst' => '04',
                        'cofins_cst' => '04',
                        'ibscbs' => ['cst' => '000', 'cClassTrib' => '000001'],
                        'fundamentacao_campos' => [
                            [
                                'campo' => 'ncm_sugerido',
                                'valor' => '22021000',
                                'origem' => 'catalogo_gtin',
                                'regra' => 'gtin_oficial',
                                'fundamentacao' => 'NCM obtido do catálogo oficial por GTIN.',
                            ],
                        ],
                        'base_normativa' => [
                            'versao_sistema' => '2.330.0',
                            'tabelas' => [
                                [
                                    'tabela' => 'cClassTrib IBS/CBS',
                                    'fonte' => 'Portal Nacional DF-e',
                                    'data' => '2026-10-01',
                                ],
                            ],
                        ],
                    ],
                ])
            ));

        $client = new PairusClient(apiKey: 'pairus_test_key', httpClient: $mockHttp);
        $resultado = $client->fiscal->predict(
            regimeTributario: 'simples_nacional',
            ufOrigem: 'SP',
            gtin: '7894900010015'
        );

        $this->assertNotNull($resultado->dadosTributarios);
        $this->assertCount(1, $resultado->dadosTributarios->fundamentacaoCampos);
        $item = $resultado->dadosTributarios->fundamentacaoCampos[0];
        $this->assertInstanceOf(FundamentacaoCampo::class, $item);
        $this->assertSame('ncm_sugerido', $item->campo);
        $this->assertSame('catalogo_gtin', $item->origem);
        $this->assertInstanceOf(BaseNormativa::class, $resultado->dadosTributarios->baseNormativa);
        $this->assertSame('2.330.0', $resultado->dadosTributarios->baseNormativa->versaoSistema);
        $this->assertCount(1, $resultado->dadosTributarios->baseNormativa->tabelas);
        $this->assertInstanceOf(TabelaNormativa::class, $resultado->dadosTributarios->baseNormativa->tabelas[0]);
        $this->assertSame('cClassTrib IBS/CBS', $resultado->dadosTributarios->baseNormativa->tabelas[0]->tabela);
    }
}
