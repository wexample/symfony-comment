<?php

namespace Wexample\SymfonyComment\Tests\Fixtures\App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;
use Wexample\SymfonyHelpers\Entity\Interfaces\UserEntityInterface;

/**
 * The application's user, as the fixture needs one to write comments.
 */
#[ORM\Entity]
class Member extends AbstractEntity implements UserEntityInterface
{
    #[ORM\Column(type: Types::STRING, length: 255)]
    protected string $name;

    public function __construct(string $name)
    {
        parent::__construct();
        $this->name = $name;
    }

    public function getName(): string
    {
        return $this->name;
    }
}
