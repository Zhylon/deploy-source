<?php

namespace App\Webhooks;

use Illuminate\Support\Str;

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
    ) {}

    /**
     * The commit as it is stored in the database.
     *
     * @return array{sha: string, message: string, author: string, branch: string}
     */
    public function toCommit(): array
    {
        return [
            'sha' => $this->commit,
            'message' => Str::limit(trim($this->message), 500),
            'author' => $this->author,
            'branch' => $this->branch,
        ];
    }
}
