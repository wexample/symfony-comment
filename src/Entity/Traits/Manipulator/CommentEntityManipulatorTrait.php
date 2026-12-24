<?php

namespace Wexample\SymfonyComment\Entity\Traits\Manipulator;

use Wexample\SymfonyComment\Entity\Comment;
use Wexample\SymfonyHelpers\Entity\Traits\Manipulator\EntityManipulatorTrait;

trait CommentEntityManipulatorTrait
{
    use EntityManipulatorTrait;

    public static function getEntityClassName(): string
    {
        return Comment::class;
    }
}
