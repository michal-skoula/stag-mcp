<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Creates or resets a demo account someone can sign in to, for the reviewers
 * of the Claude and ChatGPT directories. It only ever sees made-up data.
 */
class DemoAccountCommand extends Command
{
    protected $signature = 'demo:account
                            {email : Sign-in e-mail for the demo account}
                            {--password= : Password to set, random when left out}';

    protected $description = 'Create or reset a demo account that answers from made-up STAG data';

    public function handle(): int
    {
        $email = Str::lower($this->argument('email'));
        $password = $this->option('password') ?: Str::password(16, symbols: false);

        $validator = Validator::make(['email' => $email, 'password' => $password], [
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        if ($validator->fails()) {
            $this->components->error($validator->errors()->first());

            return self::FAILURE;
        }

        $existing = User::where('email', $email)->first();

        if ($existing !== null && ! $existing->is_demo) {
            $this->components->error('That e-mail belongs to a real account. Pick another.');

            return self::FAILURE;
        }

        $user = User::updateOrCreate(['email' => $email], ['name' => 'Jana Ukázková', 'password' => $password]);
        $user->forceFill(['is_demo' => true])->save();

        $this->components->info('Demo account ready.');
        $this->line("  E-mail:   {$email}");
        $this->line("  Password: {$password}");

        return self::SUCCESS;
    }
}
