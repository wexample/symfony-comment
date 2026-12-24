<?php

namespace Wexample\SymfonyComment\Tests\Integration;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Wexample\SymfonyComment\Entity\Comment;
use Wexample\SymfonyComment\Enum\CommentStatus;
use Wexample\SymfonyComment\Repository\CommentRepository;
use Wexample\SymfonyComment\Tests\Fixtures\App\Entity\Member;
use Wexample\SymfonyComment\Tests\Fixtures\App\Entity\Post;

class CommentRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private CommentRepository $comments;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
        (new SchemaTool($this->entityManager))->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
        $this->comments = self::getContainer()->get('test.comment_repository');
    }

    public function testACommentIsHeldUntilItIsApproved(): void
    {
        $post = $this->persist(new Post());
        $comment = $this->persist($this->comments->createNewComment($post, 'Très juste.')->setVisitor('Sandra', 'sandra@example.com'));
        $this->entityManager->flush();

        $this->assertSame(CommentStatus::Pending, $comment->getStatus());
        $this->assertSame([], $this->comments->findApprovedThreads($post));

        $comment->setStatus(CommentStatus::Approved);
        $this->entityManager->flush();
        $this->assertSame([$comment], $this->comments->findApprovedThreads($post));
        $this->assertSame('Sandra', $comment->getAuthorName());
    }

    public function testTheThreadsOfASubjectHoldTheirApprovedAnswersTheOldestFirst(): void
    {
        $post = $this->persist(new Post());
        $other = $this->persist(new Post());
        $carole = $this->persist(new Member('Carole'));

        $question = $this->approved($this->comments->createNewComment($post, 'Et pour une PME ?')->setVisitor('Florian'), '2025-03-01');
        $answer = $this->approved($this->comments->createNewComment($post, 'Même combat.', $question)->setAuthor($carole), '2025-03-02');
        $this->persist($this->comments->createNewComment($post, 'Achetez mes pilules', $question)->setVisitor('Bot')->setStatus(CommentStatus::Spam));
        $earlier = $this->approved($this->comments->createNewComment($post, 'Merci !')->setVisitor('Miriame'), '2025-02-01');
        $this->approved($this->comments->createNewComment($other, 'Ailleurs.')->setVisitor('Sandra'), '2025-01-01');
        $this->entityManager->flush();
        $this->entityManager->clear();

        $threads = $this->comments->findApprovedThreads($this->entityManager->find(Post::class, $post->getId()));

        $ids = static fn (array $comments): array => array_map(static fn (Comment $comment): string => (string) $comment->getId(), $comments);
        $this->assertSame($ids([$earlier, $question]), $ids($threads));
        $this->assertSame($ids([$answer]), $ids($threads[1]->getApprovedReplies()));
        $this->assertSame('Carole', $threads[1]->getApprovedReplies()[0]->getAuthor()->getName());
        $this->assertSame(3, $this->comments->countApproved($post));
    }

    public function testAUserWritingItForgetsWhatAVisitorGave(): void
    {
        $comment = $this->comments->createNewComment($this->persist(new Post()), 'Bonjour')->setVisitor('Carole', 'carole@example.com', 'https://example.com');
        $comment->setAuthor($this->persist(new Member('Carole')));

        $this->assertNull($comment->getAuthorName());
        $this->assertNull($comment->getAuthorEmail());
        $this->assertNull($comment->getAuthorUrl());
    }

    private function approved(
        Comment $comment,
        string $date
    ): Comment {
        return $this->persist($comment->setStatus(CommentStatus::Approved)->setDateCreated(new DateTime($date)));
    }

    /**
     * @template T of object
     *
     * @param T $entity
     *
     * @return T
     */
    private function persist(object $entity): object
    {
        $this->entityManager->persist($entity);

        return $entity;
    }
}
