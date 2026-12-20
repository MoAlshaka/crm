<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class IssueApiTokenCommand extends Command
{
    protected $signature = 'api:token {email : Email of the tenant user} {--name=api : Token name}';

    protected $description = 'Issue a Sanctum API token for a user (used by the REST API v1)';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No user with that email.');

            return self::FAILURE;
        }

        if (! $user->tenant_id) {
            $this->error('That user is not linked to a company.');

            return self::FAILURE;
        }

        $token = $user->createToken((string) $this->option('name'));

        $this->info('Company: '.$user->tenant?->name.' (tenant #'.$user->tenant_id.')');
        $this->info('Token (copy it now, it is not shown again):');
        $this->line($token->plainTextToken);

        return self::SUCCESS;
    }
}
