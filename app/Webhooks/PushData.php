<?php

namespace App\Webhooks;

/**
 * A push to a branch, independent of the provider that reported it.
 */
class PushData
{
    public function __construct(
        public readonly string $event,
        public readonly string $repository,
        public readonly string $branch,
        public readonly string $commit = '',
        public readonly string $message = '',
        public readonly string $author = '',
    ) {
    }
}
