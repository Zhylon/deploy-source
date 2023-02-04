<?php

namespace App\Webhooks\Providers;

/**
 * Gitea is a fork of Gogs, only the names of the headers are different.
 *
 * @see https://gogs.io/docs/features/webhook
 */
class Gogs extends Gitea
{
    protected string $header = 'Gogs';
}
