<?php

namespace App\Webhooks;

/**
 * A push to a branch, independent of the provider that reported it.
 */
class PushData
{
    public function __construct(
        public string $event,
        public string $repository,
        public string $branch,
        public string $commit = '',
        public string $message = '',
        public string $author = '',
    ) {
    }
}
