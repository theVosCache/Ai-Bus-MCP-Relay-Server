<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Users\CreateUser;
use App\Data\NewUser;
use App\Rules\Handle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Adds a person from the command line, for the first admin. They get an e-mail with a link to set their password.
 */
class CreateUserCommand extends Command
{
    protected $signature = 'relay:user {email} {name} {handle : The <user> in their agent ids, such as matthijs} {--admin : Can add people and buses}';

    protected $description = 'Add a person to the relay (they get a link to set their password)';

    public function handle(CreateUser $createUser): int
    {
        $validator = Validator::make($this->arguments(), [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'name' => ['required', 'string', 'max:255'],
            'handle' => ['required', new Handle, 'unique:users,handle'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = $createUser->execute(new NewUser(
            name: (string) $this->argument('name'),
            email: (string) $this->argument('email'),
            handle: (string) $this->argument('handle'),
            isAdmin: (bool) $this->option('admin'),
        ));

        $this->info("Created {$user->email} ({$user->handle}). They got an e-mail with a link to set their password.");

        return self::SUCCESS;
    }
}
