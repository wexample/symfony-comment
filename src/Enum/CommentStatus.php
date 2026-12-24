<?php

namespace Wexample\SymfonyComment\Enum;

/**
 * Where a comment stands with whoever moderates: only an approved one is
 * read by the public.
 */
enum CommentStatus: string
{
    /** Written, not read by a moderator yet. */
    case Pending = 'pending';

    case Approved = 'approved';

    /** Kept out for good, kept to recognise the next ones. */
    case Spam = 'spam';
}
