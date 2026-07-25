<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Http;

use DevinciIT\CerberusWeb\Gateway;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * PSR-15 adapter for Slim, Mezzio, Laminas, or any middleware stack. Add it near
 * the top of the pipeline. Requires a PSR-17 response + stream factory (e.g.
 * nyholm/psr7, guzzlehttp/psr7) to build responses for the challenge/redirect
 * cases; on "allow" it delegates to the next handler untouched.
 */
final class PsrGatewayMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly Gateway $gateway,
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly StreamFactoryInterface $streamFactory,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $ctx = new RequestContext(
            method: strtoupper($request->getMethod()),
            path: $request->getUri()->getPath(),
            fullUri: (string) $request->getUri(),
            parsedBody: $this->parsedBody($request),
            // REMOTE_ADDR from server params only — X-Forwarded-For is not trusted.
            clientIp: $this->serverParam($request, 'REMOTE_ADDR'),
            userAgent: $request->getHeaderLine('User-Agent') ?: null,
        );

        $result = $this->gateway->evaluate($ctx);

        if ($result->isAllow()) {
            return $handler->handle($request);
        }

        $response = $this->responseFactory->createResponse($result->statusCode);

        foreach ($result->headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        if ($result->body !== null && $result->body !== '') {
            $response = $response->withBody($this->streamFactory->createStream($result->body));
        }

        return $response;
    }

    /**
     * @return array<string,mixed>
     */
    private function parsedBody(ServerRequestInterface $request): array
    {
        $body = $request->getParsedBody();

        return is_array($body) ? $body : [];
    }

    private function serverParam(ServerRequestInterface $request, string $key): ?string
    {
        $params = $request->getServerParams();

        return isset($params[$key]) ? (string) $params[$key] : null;
    }
}
