<?php

declare(strict_types=1);

namespace FiscalLib\Tests\Unit;

use FiscalLib\Exceptions\ApiHttpException;
use FiscalLib\Tax\CalculadoraRfb\CalculadoraRfbClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class CalculadoraRfbClientTest extends TestCase
{
    public function testCalcularSimplesNacionalEnviaPayloadERetornaJson(): void
    {
        $capturado = null;
        $http = new class ($capturado) implements ClientInterface {
            public function __construct(private mixed &$capturado) {}

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->capturado = [
                    'method' => $request->getMethod(),
                    'uri' => (string) $request->getUri(),
                    'body' => (string) $request->getBody(),
                ];

                return new Response(200, ['Content-Type' => 'application/json'], json_encode([
                    'ibsEstadual' => ['aliquota' => 0.10, 'valor' => 0.10],
                    'cbs' => ['aliquota' => 0.90, 'valor' => 0.90],
                ], JSON_THROW_ON_ERROR));
            }
        };

        $client = new CalculadoraRfbClient('http://calculadora-rtc:8080', $http);
        $res = $client->calcularSimplesNacional(['ncm' => '84713012', 'valor' => 100.0]);

        self::assertSame('POST', $capturado['method']);
        self::assertSame('http://calculadora-rtc:8080/api/calculadora/observabilidade/simples-nacional', $capturado['uri']);
        self::assertSame(0.90, $res['cbs']['valor']);
    }

    public function testErroHttpLancaApiHttpException(): void
    {
        $http = new class implements ClientInterface {
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return new Response(422, ['Content-Type' => 'application/json'], '{"erro":"NCM inválido"}');
            }
        };

        $client = new CalculadoraRfbClient('http://calculadora-rtc:8080', $http);

        $this->expectException(ApiHttpException::class);
        $client->calcularRegimeGeral(['ncm' => '00000000']);
    }
}
