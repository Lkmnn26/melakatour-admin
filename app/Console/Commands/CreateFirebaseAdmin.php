<?php

namespace App\Console\Commands;

use App\Services\FirebaseService;
use Illuminate\Console\Command;
use Illuminate\Http\Client\RequestException;

class CreateFirebaseAdmin extends Command
{
    protected $signature = 'firebase:create-admin
        {email : Firebase Auth email}
        {password : Firebase Auth password, minimum 6 characters}
        {--username=Admin : Admin username}';

    protected $description = 'Create or update a Firebase Auth user and Realtime Database admin profile.';

    public function handle(FirebaseService $firebase): int
    {
        $email = (string) $this->argument('email');
        $password = (string) $this->argument('password');
        $username = (string) $this->option('username');

        if (strlen($password) < 6) {
            $this->error('Password must be at least 6 characters.');

            return self::FAILURE;
        }

        try {
            $auth = $firebase->signUp($email, $password);
            $this->info('Firebase Auth user created.');
        } catch (RequestException $exception) {
            if ($exception->response?->json('error.message') !== 'EMAIL_EXISTS') {
                $this->error('Firebase sign up failed: '.($exception->response?->json('error.message') ?: $exception->getMessage()));

                return self::FAILURE;
            }

            try {
                $auth = $firebase->signInWithPassword($email, $password);
                $this->info('Firebase Auth user already exists. Signed in with the supplied password.');
            } catch (RequestException $signInException) {
                $this->error('Email already exists, but the supplied password is not accepted by Firebase.');
                $this->line('Use the correct password or reset this user password in Firebase Console.');
                $this->line('Firebase error: '.($signInException->response?->json('error.message') ?: $signInException->getMessage()));

                return self::FAILURE;
            }
        }

        $firebase->put('users/'.$auth['localId'], [
            'username' => $username,
            'email' => $auth['email'] ?? $email,
            'role' => 'admin',
            'createdAt' => now()->toIso8601String(),
            'updatedAt' => now()->toIso8601String(),
        ], $auth['idToken']);

        $this->info('Admin profile saved at /users/'.$auth['localId']);
        $this->line('Login URL: '.url('/admin/login'));

        return self::SUCCESS;
    }
}
