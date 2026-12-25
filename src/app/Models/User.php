<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * Valores padrão em memória, iguais aos do banco: todo usuário novo começa com a senha provisória.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'must_change_password' => true,
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    public function firstName(): string
    {
        return Str::of($this->name)->trim()->before(' ')->toString();
    }

    /**
     * Primeira letra do primeiro e do último nome, em maiúsculas (ex.: "PQ").
     */
    public function initials(): string
    {
        $names = Str::of($this->name)->trim()->explode(' ');

        $initials = Str::substr((string) $names->first(), 0, 1);

        if ($names->count() > 1) {
            $initials .= Str::substr((string) $names->last(), 0, 1);
        }

        return Str::upper($initials);
    }
}
