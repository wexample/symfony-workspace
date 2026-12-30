<?php

namespace Wexample\SymfonyWorkspace\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Wexample\SymfonyWorkspace\Service\WorkspaceTokenService;

class WorkspaceTokenServiceTest extends TestCase
{
    public function testOpensWhatItWasMadeForAndNothingElse(): void
    {
        $token = $this->tokens()->issue('this-page');

        // Another instance: nothing is kept between the page and its saving.
        $this->assertTrue($this->tokens()->isValid('this-page', $token));
        $this->assertFalse($this->tokens()->isValid('another-page', $token));
        $this->assertFalse((new WorkspaceTokenService('another-secret'))->isValid('this-page', $token));
    }

    public function testIsWorthNothingToSomeoneElse(): void
    {
        $token = $this->tokens('ada')->issue('this-page');

        $this->assertTrue($this->tokens('ada')->isValid('this-page', $token));
        $this->assertFalse($this->tokens('bob')->isValid('this-page', $token));
        $this->assertFalse($this->tokens()->isValid('this-page', $token));
    }

    public function testPastItsTimeOrAlteredIsRefused(): void
    {
        $tokens = $this->tokens();
        $expired = $tokens->issue('this-page', -1);
        $signature = explode('.', $expired)[1];

        foreach ([$expired, (time() + 60).'.'.$signature, $signature, '.', '', null] as $token) {
            $this->assertFalse($tokens->isValid('this-page', $token));
        }
    }

    private function tokens(?string $reader = null): WorkspaceTokenService
    {
        $storage = new TokenStorage();

        if ($reader) {
            $storage->setToken(new UsernamePasswordToken(new InMemoryUser($reader, null), 'main'));
        }

        return new WorkspaceTokenService('the-secret', $storage);
    }
}
