# Comments

`wexample/symfony-comment` holds the comments on anything an application publishes — an article, a page —: written by its users or by visitors, answering one another, held until they are approved. Reading them in a page, writing one, moderating them are the application's screens.

## A comment

`Comment` (table `comment`) names its subject by class and identifier rather than by relation, as Doctrine maps them, so that anything is commented on without a change to its table. It may answer another comment of the same subject (`parent`; its answers are `getReplies()`, the oldest first).

Its author is one of the application's users — the package points at `UserEntityInterface` (symfony-helpers), which the application resolves to its own User class — or a visitor, known by the name, the email and the site they gave:

```php
$comment = $commentRepository->createNewComment($article, 'Very true.');
$comment->setVisitor('Sandra', 'sandra@example.com', 'https://example.com');
// or
$comment->setAuthor($user);
$entityManager->persist($comment);
```

The email is the moderators' to read, never shown. A comment by a user forgets what a visitor gave; a user deleted leaves their comments, without an author.

## Moderation

A comment is written `Pending`; `Approved` is read by the public; `Spam` is kept out for good, and kept to recognise the next ones (`CommentStatus`).

## Reading them

```php
$threads = $commentRepository->findApprovedThreads($article); // on the article itself, the oldest first
foreach ($threads as $comment) {
    $comment->getApprovedReplies(); // the answers, the oldest first
}
$count = $commentRepository->countApproved($article); // answers included
```

The table comes with the bundle's mapping: generate and run a migration once.
