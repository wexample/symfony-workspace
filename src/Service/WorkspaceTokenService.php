<?php

namespace Wexample\SymfonyWorkspace\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * What an `editable` page hands its reader to keep what they change there,
 * signed rather than kept in their session: a page is left open for days, and
 * outlives it — cleaned up, or lost with the server that held it.
 *
 * It is worth something for what it was made for alone, for a time, and to
 * whoever it was made for: signed out, or someone else, they keep nothing more.
 */
final readonly class WorkspaceTokenService
{
    // A page is left open as a window of an editor is.
    public const int DEFAULT_TTL = 30 * 24 * 3600;

    public function __construct(
        #[Autowire('%kernel.secret%')]
        private string $secret,
        private ?TokenStorageInterface $tokenStorage = null,
    ) {
    }

    /** `$id` is what it opens: see the `tokenId()` of what is kept. */
    public function issue(string $id, int $ttl = self::DEFAULT_TTL): string
    {
        $expires = (string) (time() + $ttl);

        return $expires.'.'.$this->sign($id, $expires);
    }

    public function isValid(string $id, ?string $token): bool
    {
        [$expires, $signature] = explode('.', $token ?? '', 2) + ['', ''];

        return hash_equals($this->sign($id, $expires), $signature) && (int) $expires >= time();
    }

    private function sign(string $id, string $expires): string
    {
        $reader = $this->tokenStorage?->getToken()?->getUserIdentifier() ?? '';

        return hash_hmac('sha256', json_encode([self::class, $id, $reader, $expires]), $this->secret);
    }
}
