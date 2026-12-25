{{-- Aviso de sucesso depois de uma ação (vem do ->with('success', ...) do controller). Some sozinho em 4 segundos --}}
@if (session('success'))
    <div
        x-data="{ show: true }"
        x-init="setTimeout(() => show = false, 4000)"
        x-show="show"
        x-transition.opacity
        role="status"
        class="fixed bottom-6 left-1/2 z-[70] w-max max-w-[calc(100%-2rem)] -translate-x-1/2 rounded-[5px] border-l-4 border-primary bg-white px-5 py-3 text-sm text-heading shadow-[0_0_10px_rgba(0,0,0,0.15)]"
    >
        {{ session('success') }}
    </div>
@endif
