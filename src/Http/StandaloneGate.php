<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Http;

use DevinciIT\CerberusWeb\Gateway;

/**
 * Framework-neutral adapter for a classic front controller. Reads the current
 * request from PHP superglobals, asks the Gateway for a decision, and emits the
 * response with plain header()/echo when the visitor is not allowed through.
 *
 * Typical use is via Gateway::protect(), but you can drive it directly if you
 * want to inspect the result before deciding whether to continue.
 */
final class StandaloneGate
{
    public function __construct(private readonly Gateway $gateway)
    {
    }

    public function run(): GateResult
    {
        return $this->gateway->evaluate(RequestContext::fromGlobals());
    }

    /**
     * Run and, unless allowed, emit the response and stop. Returns the result on
     * allow so the caller can carry on.
     */
    public function handle(): GateResult
    {
        $result = $this->run();

        if (!$result->isAllow()) {
            $this->send($result);
            exit;
        }

        return $result;
    }

    public function send(GateResult $result): void
    {
        if (!headers_sent()) {
            http_response_code($result->statusCode);
            foreach ($result->headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }

        if ($result->body !== null) {
            echo $result->body;
        }
    }
}
