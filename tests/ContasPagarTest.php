<?php

declare(strict_types=1);

namespace Pairus\Tests;

use Pairus\Http\HttpClientInterface;
use Pairus\Http\Response;
use Pairus\PairusClient;
use PHPUnit\Framework\TestCase;

class ContasPagarTest extends TestCase
{
    public function testListarDuplicatasComFiltros(): void
    {
        $mockHttp = $this->createMock(HttpClientInterface::class);
        $mockHttp->expects($this->once())
            ->method('request')
            ->with('GET', $this->logicalAnd(
                $this->stringContains('/v1/dfe/duplicatas'),
                $this->stringContains('vencimento_de=2026-12-01')
            ))
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'cnpj' => '11222333000181', 'ambiente' => 'producao', 'total' => 0, 'proximo_cursor' => null, 'duplicatas' => [],
            ])));

        $client = new PairusClient(apiKey: 'pk_test_123', httpClient: $mockHttp);
        $res = $client->contasPagar->listarDuplicatas('11222333000181', vencimentoDe: '2026-12-01');

        $this->assertSame(0, $res['total']);
    }

    public function testValidarBoleto(): void
    {
        $mockHttp = $this->createMock(HttpClientInterface::class);
        $mockHttp->expects($this->once())
            ->method('request')
            ->with('POST', $this->stringContains('/v1/boletos/validar'), $this->anything(), $this->stringContains('codigo'))
            ->willReturn(new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'valido' => true, 'banco' => '001', 'valor_centavos' => 100,
            ])));

        $client = new PairusClient(apiKey: 'pk_test_123', httpClient: $mockHttp);
        $res = $client->contasPagar->validarBoleto('00190500954014481606906809350314337370000000100');

        $this->assertTrue($res['valido']);
        $this->assertSame(100, $res['valor_centavos']);
    }
}
