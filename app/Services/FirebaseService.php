<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FirebaseService
{
    private string $databaseUrl;

    private string $apiKey;

    public function __construct()
    {
        $this->databaseUrl = rtrim((string) config('services.firebase.database_url'), '/');
        $this->apiKey = (string) config('services.firebase.api_key');
    }

    public function get(string $path, ?string $idToken = null): mixed
    {
        return $this->database()->get($this->url($path, $idToken))->throw()->json();
    }

    public function post(string $path, array $data, ?string $idToken = null): mixed
    {
        return $this->database()->post($this->url($path, $idToken), $data)->throw()->json();
    }

    public function put(string $path, array $data, ?string $idToken = null): mixed
    {
        return $this->database()->put($this->url($path, $idToken), $data)->throw()->json();
    }

    public function patch(string $path, array $data, ?string $idToken = null): mixed
    {
        return $this->database()->patch($this->url($path, $idToken), $data)->throw()->json();
    }

    public function delete(string $path, ?string $idToken = null): mixed
    {
        return $this->database()->delete($this->url($path, $idToken))->throw()->json();
    }

    public function signInWithPassword(string $email, string $password): array
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('Firebase API key is not configured.');
        }

        return Http::acceptJson()
            ->post('https://identitytoolkit.googleapis.com/v1/accounts:signInWithPassword?key='.$this->apiKey, [
                'email' => $email,
                'password' => $password,
                'returnSecureToken' => true,
            ])
            ->throw()
            ->json();
    }

    public function signUp(string $email, string $password): array
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('Firebase API key is not configured.');
        }

        return Http::acceptJson()
            ->post('https://identitytoolkit.googleapis.com/v1/accounts:signUp?key='.$this->apiKey, [
                'email' => $email,
                'password' => $password,
                'returnSecureToken' => true,
            ])
            ->throw()
            ->json();
    }

    public function list(string $path): array
    {
        $items = $this->get($path);

        return is_array($items) ? $items : [];
    }

    public function now(): string
    {
        return now()->toIso8601String();
    }

    private function database(): PendingRequest
    {
        if ($this->databaseUrl === '') {
            throw new RuntimeException('Firebase database URL is not configured.');
        }

        return Http::acceptJson()->asJson();
    }

    private function url(string $path, ?string $idToken = null): string
    {
        $path = trim($path, '/');
        $token = $idToken ?: session('admin.idToken');
        $query = $token ? '?auth='.urlencode($token) : '';

        return "{$this->databaseUrl}/{$path}.json{$query}";
    }
}
