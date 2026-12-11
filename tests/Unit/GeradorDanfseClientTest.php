<?php

declare(strict_types=1);

namespace FiscalLib\Tests\Unit;

use FiscalLib\Danfse\GeradorDanfseClient;
use FiscalLib\Exceptions\ApiHttpException;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class GeradorDanfseClientTest extends TestCase
{
    public function testGeraPdfEnviandoXmlEQueryOficial(): void
    {
        $capturado = null;
        $http = new class ($capturado) implements ClientInterface {
            public function __construct(private mixed &$capturado) {}

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->capturado = [
                    'method' => $request->getMethod(),
                    'uri' => (string) $request->getUri(),
                    'contentType' => $request->getHeaderLine('Content-Type'),
                    'body' => (string) $request->getBody(),
                ];

                return new Response(200, ['Content-Type' => 'application/pdf'], '%PDF-1.4 fake danfse');
            }
        };

        $client = new GeradorDanfseClient('http://danfse:8080', $http);
        $pdf = $client->gerar('<NFSe/>', stc: 2, canhoto: false);

        self::assertSame('%PDF-1.4 fake danfse', $pdf);
        self::assertSame('POST', $capturado['method']);
        self::assertSame('http://danfse:8080/api/danfse?stc=2&canhoto=false', $capturado['uri']);
        self::assertSame('application/xml', $capturado['contentType']);
        self::assertSame('<NFSe/>', $capturado['body']);
    }

    public function testErroHttpLancaApiHttpException(): void
    {
        $http = new class implements ClientInterface {
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return new Response(400, ['Content-Type' => 'text/plain'], 'XML inválido');
            }
        };

        $client = new GeradorDanfseClient('http://danfse:8080', $http);

        $this->expectException(ApiHttpException::class);
        $client->gerar('<invalido/>');
    }

    public function testRespostaQueNaoEPdfLanca(): void
    {
        $http = new class implements ClientInterface {
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return new Response(200, ['Content-Type' => 'application/json'], '{"erro":"x"}');
            }
        };

        $client = new GeradorDanfseClient('http://danfse:8080', $http);

        $this->expectException(ApiHttpException::class);
        $client->gerar('<NFSe/>');
    }
}
