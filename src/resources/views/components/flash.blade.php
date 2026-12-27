{{-- Aviso depois de uma ação: sucesso (->with('success', ...)) ou recusa (->with('error', ...)) do controller. Some sozinho em 4 segundos --}}
@php
    $notices = [
        ['key' => 'success', 'role' => 'status', 'borderClass' => 'border-primary'],
        ['key' => 'error', 'role' => 'alert', 'borderClass' => 'border-danger'],
    ];
@endphp

@foreach ($notices as $notice)
    @if (session($notice['key']))
        <div
            x-data="{ show: true }"
            x-init="setTimeout(() => show = false, 4000)"
            x-show="show"
            x-transition.opacity
            role="{{ $notice['role'] }}"
            class="fixed bottom-6 left-1/2 z-[70] w-max max-w-[calc(100%-2rem)] -translate-x-1/2 rounded-[5px] border-l-4 {{ $notice['borderClass'] }} bg-white px-5 py-3 text-sm text-heading shadow-[0_0_10px_rgba(0,0,0,0.15)]"
        >
            {{ session($notice['key']) }}
        </div>
    @endif
@endforeach
