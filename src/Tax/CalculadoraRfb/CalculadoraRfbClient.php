<?php

declare(strict_types=1);

namespace FiscalLib\Tax\CalculadoraRfb;

use FiscalLib\Exceptions\ApiHttpException;
use FiscalLib\Exceptions\ApiIndisponivelException;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Cliente HTTP para o motor oficial da Receita Federal
 * (calculadora-rtc-simples-nacional / calculadora-rtc-regime-regular).
 *
 * Evita duplicação de tabelas e regras de IBS/CBS/IS em PHP.
 */
final class CalculadoraRfbClient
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
        $this->http = $http ?? new Client(['timeout' => 10.0]);
        $factory = new HttpFactory();
        $this->fabricaRequisicao = $fabricaRequisicao ?? $factory;
        $this->fabricaStream = $fabricaStream ?? $factory;
    }

    /**
     * Consulta o cálculo oficial da Reforma Tributária (Simples Nacional / CRT 1 e 4).
     *
     * @param  array<string, mixed>  $operacao
     * @return array<string, mixed>
     */
    public function calcularSimplesNacional(array $operacao): array
    {
        return $this->post('/api/calculadora/observabilidade/simples-nacional', $operacao);
    }

    /**
     * Consulta o cálculo oficial da Reforma Tributária (Regime Regular).
     *
     * @param  array<string, mixed>  $operacao
     * @return array<string, mixed>
     */
    public function calcularRegimeGeral(array $operacao): array
    {
        return $this->post('/api/calculadora/regime-geral', $operacao);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function post(string $caminho, array $payload): array
    {
        $url = rtrim($this->baseUrl, '/').$caminho;
        $json = json_encode($payload, JSON_THROW_ON_ERROR);

        $request = $this->fabricaRequisicao
            ->createRequest('POST', $url)
            ->withHeader('Accept', 'application/json')
            ->withHeader('Content-Type', 'application/json')
            ->withBody($this->fabricaStream->createStream($json));

        try {
            $response = $this->http->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            throw new ApiIndisponivelException(
                "Calculadora RFB indisponível em {$url}: {$e->getMessage()}"
            );
        }

        $status = $response->getStatusCode();
        $corpo = (string) $response->getBody();

        if ($status < 200 || $status >= 300) {
            throw new ApiHttpException(
                "Calculadora RFB retornou HTTP {$status}: {$corpo}",
                $status,
            );
        }

        $dados = json_decode($corpo, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($dados)) {
            throw new ApiHttpException('Resposta inválida da Calculadora RFB (JSON não é objeto).', $status);
        }

        return $dados;
    }
}
