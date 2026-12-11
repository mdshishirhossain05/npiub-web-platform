<?php

namespace App\Notifications;

use Filament\Auth\Notifications\ResetPassword;

/**
 * Filament's "forgot password" email, sent at once.
 *
 * Filament queues this notification. Shared hosting here runs no queue
 * worker, so on review the reset email sat in the jobs table and never left:
 * the owner asked for a link and nothing arrived. Running it on the sync
 * connection sends it during the request, as every other email on this site
 * is sent.
 */
class ResetPasswordNow extends ResetPassword
{
    public function __construct(string $token)
    {
        parent::__construct($token);
        $this->onConnection('sync');
    }
}
