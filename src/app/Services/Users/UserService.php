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
