@props(['status'])

{{-- Selo discreto ao lado do nome: usuário ativo não precisa de selo --}}
@if ($status !== \App\Enums\UserStatus::Active)
    <span class="rounded-[5px] border border-line px-2 py-0.5 text-xs text-muted">{{ $status->label() }}</span>
@endif
