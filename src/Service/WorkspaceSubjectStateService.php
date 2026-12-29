<?php

namespace Wexample\SymfonyWorkspace\Service;

use Doctrine\ORM\EntityManagerInterface;
use Wexample\SymfonyWorkspace\Entity\WorkspaceSubjectState;
use Wexample\SymfonyWorkspace\Repository\WorkspaceSubjectStateRepository;

/**
 * Reads and keeps what the widgets of a board keep of the record it is
 * about (WorkspaceSubjectState), by the name each keeps it under.
 */
class WorkspaceSubjectStateService
{
    public function __construct(
        private readonly WorkspaceSubjectStateRepository $repository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /** The token a page keeping the states of this record is handed: its alone. */
    public static function tokenId(string $subjectType, string $subjectId): string
    {
        return 'workspace_subject_state.'.hash('sha256', json_encode([$subjectType, $subjectId]));
    }

    /**
     * Every state kept of a record, by its name: what a board hands its
     * widgets.
     *
     * @return array<string, mixed>
     */
    public function findAll(string $subjectType, string $subjectId): array
    {
        $states = [];

        foreach ($this->repository->findBySubject($subjectType, $subjectId) as $state) {
            $states[$state->getStateKey()] = $state->getValue();
        }

        return $states;
    }

    /**
     * Kept under its name — made the first time —, or forgotten when it is
     * none.
     */
    public function save(string $subjectType, string $subjectId, string $stateKey, mixed $value): void
    {
        $state = $this->repository->findOne($subjectType, $subjectId, $stateKey);

        if (null === $value) {
            if ($state) {
                $this->entityManager->remove($state);
                $this->entityManager->flush();
            }

            return;
        }

        if (! $state) {
            $state = new WorkspaceSubjectState($subjectType, $subjectId, $stateKey);
            $this->entityManager->persist($state);
        }

        $state->setValue($value);
        $this->entityManager->flush();
    }
}
