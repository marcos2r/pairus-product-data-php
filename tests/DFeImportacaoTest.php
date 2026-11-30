<?php

declare(strict_types=1);

namespace Pairus\Tests;

use Pairus\Http\HttpClientInterface;
use Pairus\Http\Response;
use Pairus\PairusClient;
use PHPUnit\Framework\TestCase;

class DFeImportacaoTest extends TestCase
{
    private function cliente(string $rota, array $resposta): PairusClient
    {
        $mockHttp = $this->createMock(HttpClientInterface::class);
        $mockHttp->expects($this->once())
            ->method('request')
            ->with('POST', $this->stringContains($rota), $this->anything(), $this->anything())
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode($resposta)));

        return new PairusClient(apiKey: 'pk_test_123', httpClient: $mockHttp);
    }

    public function testImportarXmlEnviaZip(): void
    {
        $client = $this->cliente('/v1/dfe/importar-xml', ['total' => 3, 'importados' => 3]);
        $res = $client->dfe->importarXml("PK\x03\x04", 'lote.zip');
        $this->assertSame(3, $res['importados']);
    }

    public function testResgatarChaves(): void
    {
        $client = $this->cliente('/v1/dfe/resgatar-chaves', ['total' => 1, 'resgatados' => 1, 'itens' => []]);
        $res = $client->dfe->resgatarChaves('11222333000181', [str_repeat('1', 44)]);
        $this->assertSame(1, $res['resgatados']);
    }

    public function testResgatarChavesForaDoLimite(): void
    {
        $client = new PairusClient(apiKey: 'pk_test_123', httpClient: $this->createMock(HttpClientInterface::class));
        $this->expectException(\InvalidArgumentException::class);
        $client->dfe->resgatarChaves('11222333000181', []);
    }
}
