<?php

namespace Wexample\SymfonyComment\Tests\Fixtures\App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;

/**
 * Something the application publishes, commented on.
 */
#[ORM\Entity]
class Post extends AbstractEntity
{
}
