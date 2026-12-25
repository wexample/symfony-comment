<?php

namespace Wexample\SymfonyComment\Tests\Integration;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\PersistentCollection;
use Doctrine\ORM\Tools\SchemaTool;
use InvalidArgumentException;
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

    public function testTheThreadsAreReadWithTheirAnswersNotOneAfterTheOther(): void
    {
        $post = $this->persist(new Post());
        $question = $this->approved($this->comments->createNewComment($post, 'Et pour une PME ?')->setVisitor('Florian'), '2025-03-01');
        $later = $this->approved($this->comments->createNewComment($post, 'Même combat.', $question)->setVisitor('Sandra'), '2025-03-03');
        $sooner = $this->approved($this->comments->createNewComment($post, 'Pareil ici.', $question)->setVisitor('Miriame'), '2025-03-02');
        $alone = $this->approved($this->comments->createNewComment($post, 'Merci !')->setVisitor('Miriame'), '2025-02-01');
        $this->entityManager->flush();
        $this->entityManager->clear();

        $threads = $this->comments->findApprovedThreads($this->entityManager->find(Post::class, $post->getId()));

        $ids = static fn (array $comments): array => array_map(static fn (Comment $comment): string => (string) $comment->getId(), $comments);
        $this->assertSame($ids([$alone, $question]), $ids($threads));

        // The answers came with the threads: asking for them reads nothing more.
        foreach ($threads as $thread) {
            $this->assertInstanceOf(PersistentCollection::class, $replies = $thread->getReplies());
            $this->assertTrue($replies->isInitialized());
        }
        $this->assertSame([], $threads[0]->getApprovedReplies());
        $this->assertSame($ids([$sooner, $later]), $ids($threads[1]->getApprovedReplies()));
    }

    public function testAUserWritingItForgetsWhatAVisitorGave(): void
    {
        $comment = $this->comments->createNewComment($this->persist(new Post()), 'Bonjour')->setVisitor('Carole', 'carole@example.com', 'https://example.com');
        $comment->setAuthor($this->persist(new Member('Carole')));

        $this->assertNull($comment->getAuthorName());
        $this->assertNull($comment->getAuthorEmail());
        $this->assertNull($comment->getAuthorUrl());
    }

    public function testAVisitorsSiteIsKeptOnlyAsAWebAddress(): void
    {
        $comment = $this->comments->createNewComment($this->persist(new Post()), 'Bonjour');

        $this->assertSame('https://example.com/moi', $comment->setVisitor('Carole', null, 'https://example.com/moi')->getAuthorUrl());
        $this->assertSame('HTTP://example.com', $comment->setVisitor('Carole', null, 'HTTP://example.com')->getAuthorUrl());

        // Shown as a link, anything else would run or lead nowhere once clicked.
        foreach (['javascript:alert(1)', ' javascript:alert(1)', "java\tscript:alert(1)", 'data:text/html,<script>alert(1)</script>', 'example.com'] as $url) {
            $this->assertNull($comment->setVisitor('Carole', null, $url)->getAuthorUrl(), $url);
        }
    }

    public function testAnAnswerHangsUnderACommentOfItsOwnSubjectOnly(): void
    {
        $post = $this->persist(new Post());
        $question = $this->comments->createNewComment($post, 'Et pour une PME ?');
        $elsewhere = $this->comments->createNewComment($this->persist(new Post()), 'Ailleurs.');

        $this->assertSame($question, $this->comments->createNewComment($post, 'Même combat.', $question)->getParent());

        $this->expectException(InvalidArgumentException::class);
        $this->comments->createNewComment($post, 'Hors sujet.', $elsewhere);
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
