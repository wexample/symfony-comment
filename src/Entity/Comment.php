<?php

namespace Wexample\SymfonyComment\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyComment\Enum\CommentStatus;
use Wexample\SymfonyComment\Repository\CommentRepository;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;
use Wexample\SymfonyHelpers\Entity\Interfaces\UserEntityInterface;
use Wexample\SymfonyHelpers\Entity\Traits\HasBodyTrait;
use Wexample\SymfonyHelpers\Entity\Traits\HasDateCreatedTrait;

/**
 * A comment on something the application publishes — its subject, named by
 * class and identifier rather than by relation, so that anything can be
 * commented on without a change to its table —, perhaps answering another.
 *
 * Its author is one of the application's users, or a visitor known by the
 * name, the email and the site they gave. Held until it is approved
 * (`CommentStatus`): only an approved comment is read by the public.
 */
#[ORM\Entity(repositoryClass: CommentRepository::class)]
#[ORM\Table(name: 'comment')]
#[ORM\Index(columns: ['subject_class', 'subject_id', 'status'])]
class Comment extends AbstractEntity
{
    use HasBodyTrait;
    use HasDateCreatedTrait;

    #[ORM\Column(type: Types::STRING, length: 255)]
    protected string $subjectClass;

    #[ORM\Column(type: Types::STRING, length: 64)]
    protected string $subjectId;

    /** The comment it answers; null for one on the subject itself. */
    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'replies')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    protected ?Comment $parent = null;

    /** @var Collection<int, Comment> The comments answering it, the oldest first. */
    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'parent')]
    #[ORM\OrderBy(['dateCreated' => 'ASC'])]
    protected Collection $replies;

    /** Null for a visitor, and for a user since deleted: the name they gave stays. */
    #[ORM\ManyToOne(targetEntity: UserEntityInterface::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    protected ?UserEntityInterface $author = null;

    /** How a visitor signed it. */
    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    protected ?string $authorName = null;

    /** Read by the moderators, never shown. */
    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    protected ?string $authorEmail = null;

    /** As long as an address can be. */
    #[ORM\Column(type: Types::STRING, length: 2048, nullable: true)]
    protected ?string $authorUrl = null;

    #[ORM\Column(type: Types::STRING, length: 16, enumType: CommentStatus::class)]
    protected CommentStatus $status = CommentStatus::Pending;

    public function __construct(
        string $subjectClass,
        string $subjectId,
        string $body,
        ?Comment $parent = null
    ) {
        parent::__construct();

        $this->subjectClass = $subjectClass;
        $this->subjectId = $subjectId;
        $this->parent = $parent;
        $this->replies = new ArrayCollection();
        $this->setBody($body);
        $this->setDateCreatedNow();
    }

    public function getSubjectClass(): string
    {
        return $this->subjectClass;
    }

    public function getSubjectId(): string
    {
        return $this->subjectId;
    }

    public function getParent(): ?Comment
    {
        return $this->parent;
    }

    /**
     * @return Collection<int, Comment>
     */
    public function getReplies(): Collection
    {
        return $this->replies;
    }

    /**
     * @return list<Comment> its approved answers, the oldest first
     */
    public function getApprovedReplies(): array
    {
        return array_values($this->replies->filter(
            static fn (Comment $reply): bool => $reply->isApproved()
        )->toArray());
    }

    public function getAuthor(): ?UserEntityInterface
    {
        return $this->author;
    }

    /** Written by one of the application's users: what a visitor gave is forgotten. */
    public function setAuthor(UserEntityInterface $author): static
    {
        $this->author = $author;
        $this->authorName = null;
        $this->authorEmail = null;
        $this->authorUrl = null;

        return $this;
    }

    /** Written by a visitor, known by what they gave. */
    public function setVisitor(
        string $name,
        ?string $email = null,
        ?string $url = null
    ): static {
        $this->author = null;
        $this->authorName = mb_substr($name, 0, 255);
        $this->authorEmail = $email;
        // Shown as the link on the visitor's name: a web address or nothing,
        // any other scheme — `javascript:` — running where it is clicked.
        $this->authorUrl = null !== $url && 1 === preg_match('~^https?://~i', $url) ? $url : null;

        return $this;
    }

    public function getAuthorName(): ?string
    {
        return $this->authorName;
    }

    public function getAuthorEmail(): ?string
    {
        return $this->authorEmail;
    }

    public function getAuthorUrl(): ?string
    {
        return $this->authorUrl;
    }

    public function getStatus(): CommentStatus
    {
        return $this->status;
    }

    public function setStatus(CommentStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function isApproved(): bool
    {
        return CommentStatus::Approved === $this->status;
    }
}
