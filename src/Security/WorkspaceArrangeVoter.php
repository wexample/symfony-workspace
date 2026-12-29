<?php

namespace Wexample\SymfonyWorkspace\Security;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Lets whoever holds the configured role keep how a workspace is arranged, and
 * what its widgets keep of the record: an app with no accounts opens it to
 * everyone, the board and its controllers naming a single attribute.
 */
final class WorkspaceArrangeVoter extends Voter
{
    public const string ATTRIBUTE = 'WORKSPACE_ARRANGE';

    public function __construct(
        private readonly Security $security,
        #[Autowire('%wexample_symfony_workspace.arrange_role%')]
        private readonly string $arrangeRole,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::ATTRIBUTE === $attribute;
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null
    ): bool {
        return $this->security->isGranted($this->arrangeRole);
    }
}
