<?php

namespace App\Services\Users;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class UserService
{
    private const PER_PAGE = 15;

    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function list(string $search = '', ?UserStatus $status = null): LengthAwarePaginator
    {
        return User::query()
            // whereLike no Postgres ignora maiúsculas e minúsculas (vira ILIKE)
            ->when($search !== '', fn (Builder $query) => $query->whereLike('name', "%{$search}%"))
            ->when($status, fn (Builder $query, UserStatus $status) => $this->filterByStatus($query, $status))
            ->orderBy('name')
            ->paginate(self::PER_PAGE);
    }

    public function create(string $name, string $email, string $password): User
    {
        // O cast "hashed" do model criptografa a senha, e todo usuário novo começa com a senha provisória
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);
    }

    /**
     * Senha em branco mantém a atual; uma senha preenchida vira a nova senha provisória.
     */
    public function update(User $user, string $name, string $email, string $password = ''): void
    {
        $user->name = $name;
        $user->email = $email;

        if ($password !== '') {
            $user->password = $password;
            $user->must_change_password = true;
        }

        $user->save();
    }

    public function block(User $admin, User $user): BlockUserResult
    {
        if ($admin->is($user)) {
            return BlockUserResult::CannotBlockYourself;
        }

        $user->blocked_at = now();
        $user->save();

        return BlockUserResult::Blocked;
    }

    public function unblock(User $user): void
    {
        $user->blocked_at = null;
        $user->save();
    }

    public function delete(User $admin, User $user): DeleteUserResult
    {
        if ($admin->is($user)) {
            return DeleteUserResult::CannotDeleteYourself;
        }

        // Soft delete: a linha continua no banco, só ganha deleted_at (preserva futuros logs de auditoria)
        $user->delete();

        return DeleteUserResult::Deleted;
    }

    /**
     * Mesma regra de User::status(): bloqueado tem prioridade sobre pendente.
     *
     * @param  Builder<User>  $query
     */
    private function filterByStatus(Builder $query, UserStatus $status): void
    {
        match ($status) {
            UserStatus::Blocked => $query->whereNotNull('blocked_at'),
            UserStatus::Pending => $query->whereNull('blocked_at')->where('must_change_password', true),
            UserStatus::Active => $query->whereNull('blocked_at')->where('must_change_password', false),
        };
    }
}
