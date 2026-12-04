<?php

declare(strict_types=1);

namespace Pairus\Tests;

use Pairus\Http\HttpClientInterface;
use Pairus\Http\Response;
use Pairus\PairusClient;
use PHPUnit\Framework\TestCase;

class ArquivoResourceTest extends TestCase
{
    public function testBuscarDocumentosComFiltros(): void
    {
        $mockHttp = $this->createMock(HttpClientInterface::class);
        $mockHttp->expects($this->once())
            ->method('request')
            ->with('GET', $this->logicalAnd(
                $this->stringContains('/v1/arquivo/documentos'),
                $this->stringContains('direcao=entrada'),
                $this->stringContains('emitente=Fornecedor')
            ))
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'cnpj' => '11222333000181',
                'ambiente' => 'producao',
                'pagina' => 1,
                'limite' => 50,
                'total' => 1,
                'total_paginas' => 1,
                'truncado' => false,
                'contadores' => ['total' => 1, 'entradas' => 1, 'saidas' => 0, 'no_cofre' => 1, 'canceladas' => 0, 'valor_total' => 100.0, 'por_tipo' => ['nfe' => 1]],
                'documentos' => [['chave_acesso' => '35260311222333000181550010000001231000001239', 'tipo' => 'nfe', 'direcao' => 'entrada']],
            ])));

        $client = new PairusClient(apiKey: 'pk_test_123', httpClient: $mockHttp);
        $res = $client->arquivo->buscar('11222333000181', 'producao', [
            'direcao' => 'entrada',
            'emitente' => 'Fornecedor',
        ]);

        $this->assertSame(1, $res['total']);
        $this->assertSame('nfe', $res['documentos'][0]['tipo']);
    }

    public function testCriarExportacaoEBaixarZipEXml(): void
    {
        $mockHttp = $this->createMock(HttpClientInterface::class);
        $mockHttp->expects($this->exactly(3))
            ->method('request')
            ->willReturnOnConsecutiveCalls(
                new Response(202, ['Content-Type' => 'application/json'], json_encode([
                    'id' => 'exp_1', 'status' => 'enfileirada', 'cnpj' => '11222333000181',
                ])),
                new Response(200, ['Content-Type' => 'application/xml'], '<nfeProc/>'),
                new Response(200, ['Content-Type' => 'application/zip'], 'PK_MOCK_ZIP')
            );

        $client = new PairusClient(apiKey: 'pk_test_123', httpClient: $mockHttp);
        $exp = $client->arquivo->criarExportacao('11222333000181', '2026-01-01', '2026-03-31');
        $this->assertSame('exp_1', $exp['id']);
        $this->assertSame('<nfeProc/>', $client->arquivo->baixarXml('35260000000000000000000000000000000000000000', '11222333000181'));
        $this->assertSame('PK_MOCK_ZIP', $client->arquivo->baixarExportacao('exp_1'));
    }
}
