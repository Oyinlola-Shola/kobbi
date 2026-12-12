<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Interfaces\UserRepositoryInterface;
use App\Services\Authentication\Commands\SendAccountLinkCommand;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class SendPasswordResetLink implements ShouldQueue, ShouldBeEncrypted
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private readonly string $email) {}

    public function handle(UserRepositoryInterface $users, SendAccountLinkCommand $links): void
    {
        $links->sendAccountLink($users->findUserByEmail($this->email), 'reset_password');
    }
}
