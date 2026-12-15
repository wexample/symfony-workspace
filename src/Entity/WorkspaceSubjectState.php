<?php

namespace Wexample\SymfonyWorkspace\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;
use Wexample\SymfonyWorkspace\Repository\WorkspaceSubjectStateRepository;

/**
 * What a widget keeps of the record a board is about, whatever the
 * arrangement shown: a chart's zoom, where it stood, what was drawn on it —
 * the record's, not the zone's. Found by the record (`subjectType` /
 * `subjectId`) and the name the widget keeps it under (`stateKey`): the chart
 * of a strategy keeps one per market. Shared by everyone who opens the
 * record, as its arrangements are: the last one kept.
 */
#[ORM\Entity(repositoryClass: WorkspaceSubjectStateRepository::class)]
#[ORM\Table(name: 'workspace_subject_state')]
#[ORM\UniqueConstraint(name: 'workspace_subject_state_key', columns: ['subject_type', 'subject_id', 'state_key'])]
class WorkspaceSubjectState extends AbstractEntity
{
    /** The entity it is about, as the api names it, and its id. */
    #[ORM\Column(type: Types::STRING, length: 255)]
    protected string $subjectType;

    #[ORM\Column(type: Types::STRING, length: 64)]
    protected string $subjectId;

    #[ORM\Column(type: Types::STRING, length: 255)]
    protected string $stateKey;

    #[ORM\Column(type: Types::JSON)]
    protected mixed $value = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    protected DateTimeImmutable $dateUpdated;

    public function __construct(string $subjectType, string $subjectId, string $stateKey)
    {
        parent::__construct();
        $this->subjectType = $subjectType;
        $this->subjectId = $subjectId;
        $this->stateKey = $stateKey;
        $this->dateUpdated = new DateTimeImmutable();
    }

    public function getSubjectType(): string
    {
        return $this->subjectType;
    }

    public function getSubjectId(): string
    {
        return $this->subjectId;
    }

    public function getStateKey(): string
    {
        return $this->stateKey;
    }

    public function getValue(): mixed
    {
        return $this->value;
    }

    public function setValue(mixed $value): self
    {
        $this->value = $value;
        $this->dateUpdated = new DateTimeImmutable();

        return $this;
    }

    public function getDateUpdated(): DateTimeImmutable
    {
        return $this->dateUpdated;
    }
}
