<?php

declare(strict_types=1);

namespace DevinciIT\CerberusWeb\Throttle;

use DevinciIT\CerberusWeb\Contracts\SessionStoreInterface;
use DevinciIT\CerberusWeb\Contracts\ThrottleInterface;

/**
 * Simple session-backed throttle: after $maxAttempts failures the identifier is
 * locked for $lockSeconds. Attempts older than the decay window are discarded so
 * a slow trickle of failures does not accumulate into a permanent lock.
 *
 * Limitation (documented, on purpose): because state lives in the session, an
 * attacker who discards the cookie between attempts is never locked. Treat this
 * as a courtesy speed bump, not a real defence. For internet-facing use, back
 * ThrottleInterface with a persistent, IP-keyed store.
 */
final class SessionThrottle implements ThrottleInterface
{
    private const KEY = 'pwgw.throttle';

    public function __construct(
        private readonly SessionStoreInterface $session,
        private readonly int $maxAttempts = 5,
        private readonly int $lockSeconds = 300,
        private readonly int $decaySeconds = 900,
    ) {
    }

    public function lockedUntil(string $identifier): ?int
    {
        $state = $this->state($identifier);

        if ($state['locked_until'] !== null && $state['locked_until'] > time()) {
            return $state['locked_until'];
        }

        return null;
    }

    public function hit(string $identifier): void
    {
        $state = $this->state($identifier);
        $now = time();

        // Drop attempts outside the decay window.
        $state['attempts'] = array_values(array_filter(
            $state['attempts'],
            fn (int $ts) => ($now - $ts) < $this->decaySeconds
        ));
        $state['attempts'][] = $now;

        if (count($state['attempts']) >= $this->maxAttempts) {
            $state['locked_until'] = $now + $this->lockSeconds;
            $state['attempts'] = [];
        }

        $this->save($identifier, $state);
    }

    public function clear(string $identifier): void
    {
        $all = $this->all();
        unset($all[$identifier]);
        $this->session->put(self::KEY, $all);
    }

    /**
     * @return array{attempts: int[], locked_until: int|null}
     */
    private function state(string $identifier): array
    {
        $entry = $this->all()[$identifier] ?? null;

        return [
            'attempts' => is_array($entry['attempts'] ?? null) ? $entry['attempts'] : [],
            'locked_until' => isset($entry['locked_until']) ? (int) $entry['locked_until'] : null,
        ];
    }

    /**
     * @param array{attempts: int[], locked_until: int|null} $state
     */
    private function save(string $identifier, array $state): void
    {
        $all = $this->all();
        $all[$identifier] = $state;
        $this->session->put(self::KEY, $all);
    }

    /**
     * @return array<string,mixed>
     */
    private function all(): array
    {
        $v = $this->session->get(self::KEY, []);

        return is_array($v) ? $v : [];
    }
}
