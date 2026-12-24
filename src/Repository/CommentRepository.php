<?php

namespace Wexample\SymfonyComment\Repository;

use Wexample\SymfonyComment\Entity\Comment;
use Wexample\SymfonyComment\Entity\Traits\Manipulator\CommentEntityManipulatorTrait;
use Wexample\SymfonyComment\Enum\CommentStatus;
use Wexample\SymfonyHelpers\Repository\AbstractRepository;

/**
 * The comments of a subject, whatever its class: it is named by its class
 * and its identifier, as Doctrine maps them.
 *
 * @method Comment|null find($id, $lockMode = null, $lockVersion = null)
 */
class CommentRepository extends AbstractRepository
{
    use CommentEntityManipulatorTrait;

    /**
     * A comment on $subject — answering $parent, which must be one of its
     * own —, held until it is approved.
     */
    public function createNewComment(
        object $subject,
        string $body,
        ?Comment $parent = null
    ): Comment {
        [$class, $id] = $this->identify($subject);

        return new Comment($class, $id, $body, $parent);
    }

    /**
     * @return list<Comment> the approved comments on $subject itself, the
     *                       oldest first: their answers hang under them (`getApprovedReplies()`)
     */
    public function findApprovedThreads(object $subject): array
    {
        [$class, $id] = $this->identify($subject);

        return $this->createQueryBuilder('comment')
            ->where('comment.subjectClass = :class')
            ->andWhere('comment.subjectId = :id')
            ->andWhere('comment.status = :status')
            ->andWhere('comment.parent IS NULL')
            ->setParameter('class', $class)
            ->setParameter('id', $id)
            ->setParameter('status', CommentStatus::Approved)
            ->orderBy('comment.dateCreated', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** The approved comments on $subject, answers included. */
    public function countApproved(object $subject): int
    {
        [$class, $id] = $this->identify($subject);

        return $this->count([
            'subjectClass' => $class,
            'subjectId' => $id,
            'status' => CommentStatus::Approved,
        ]);
    }

    /**
     * @return array{class-string, string} the class a subject is mapped as — a
     *                                     proxy's, the one it stands for — and its identifier, as text
     */
    private function identify(object $subject): array
    {
        $metadata = $this->getEntityManager()->getClassMetadata($subject::class);

        return [
            $metadata->getName(),
            implode('-', array_map(
                static fn (mixed $value): string => (string) $value,
                $metadata->getIdentifierValues($subject)
            )),
        ];
    }
}
