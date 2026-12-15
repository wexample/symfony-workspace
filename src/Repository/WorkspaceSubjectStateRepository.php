<?php

namespace Wexample\SymfonyWorkspace\Repository;

use Wexample\SymfonyHelpers\Repository\AbstractRepository;
use Wexample\SymfonyWorkspace\Entity\WorkspaceSubjectState;

/**
 * @method WorkspaceSubjectState|null find($id, $lockMode = null, $lockVersion = null)
 * @method WorkspaceSubjectState|null findOneBy(array $criteria, array $orderBy = null)
 */
class WorkspaceSubjectStateRepository extends AbstractRepository
{
    public static function getEntityClassName(): string
    {
        return WorkspaceSubjectState::class;
    }

    /**
     * What the widgets keep of a record.
     *
     * @return WorkspaceSubjectState[]
     */
    public function findBySubject(string $subjectType, string $subjectId): array
    {
        return $this->findBy(['subjectType' => $subjectType, 'subjectId' => $subjectId]);
    }

    public function findOne(string $subjectType, string $subjectId, string $stateKey): ?WorkspaceSubjectState
    {
        return $this->findOneBy(['subjectType' => $subjectType, 'subjectId' => $subjectId, 'stateKey' => $stateKey]);
    }
}
