<?php

declare(strict_types=1);

namespace FiscalLib\Danfse;

use FiscalLib\Exceptions\ApiHttpException;
use FiscalLib\Exceptions\ApiIndisponivelException;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Cliente HTTP do DANFSe Service oficial da RFB
 * (ReceitaFederal/calculadora-rtc-gerador-danfse, em Go).
 *
 * Gera o DANFSe em PDF a partir do XML da NFS-e autorizada:
 * `POST /api/danfse?stc=0|1|2&canhoto=true|false` com
 * `Content-Type: application/xml`.
 */
final class GeradorDanfseClient
{
    private readonly ClientInterface $http;
    private readonly RequestFactoryInterface $fabricaRequisicao;
    private readonly StreamFactoryInterface $fabricaStream;

    public function __construct(
        private readonly string $baseUrl,
        ?ClientInterface $http = null,
        ?RequestFactoryInterface $fabricaRequisicao = null,
        ?StreamFactoryInterface $fabricaStream = null,
    ) {
        $this->http = $http ?? new Client(['timeout' => 30.0]);
        $factory = new HttpFactory();
        $this->fabricaRequisicao = $fabricaRequisicao ?? $factory;
        $this->fabricaStream = $fabricaStream ?? $factory;
    }

    /**
     * @param  string  $xml  XML da NFS-e autorizada
     * @param  int  $stc  0 válida, 1 substituída, 2 cancelada
     * @return string bytes do PDF
     */
    public function gerar(string $xml, int $stc = 0, bool $canhoto = true): string
    {
        $query = http_build_query(['stc' => $stc, 'canhoto' => $canhoto ? 'true' : 'false']);
        $url = rtrim($this->baseUrl, '/').'/api/danfse?'.$query;

        $request = $this->fabricaRequisicao
            ->createRequest('POST', $url)
            ->withHeader('Accept', 'application/pdf')
            ->withHeader('Content-Type', 'application/xml')
            ->withBody($this->fabricaStream->createStream($xml));

        try {
            $response = $this->http->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            throw new ApiIndisponivelException("DANFSe indisponível em {$url}: {$e->getMessage()}");
        }

        $status = $response->getStatusCode();
        $corpo = (string) $response->getBody();

        if ($status < 200 || $status >= 300) {
            throw new ApiHttpException(
                "DANFSe retornou HTTP {$status}: ".mb_substr($corpo, 0, 500),
                $status,
            );
        }

        if (! str_starts_with($corpo, '%PDF')) {
            throw new ApiHttpException('Resposta inválida do DANFSe (não é PDF).', $status);
        }

        return $corpo;
    }
}
