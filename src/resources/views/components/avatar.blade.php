@props(['user'])

{{-- Círculo com as iniciais do usuário (não há foto de perfil no banco) --}}
<span aria-hidden="true" class="flex size-[53px] shrink-0 items-center justify-center rounded-full bg-primary text-lg font-medium text-white">
    {{ $user->initials() }}
</span>
