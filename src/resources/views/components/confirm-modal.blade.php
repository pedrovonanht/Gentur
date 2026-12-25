@props(['show', 'title'])

{{-- Janela de confirmação. "show" é a expressão Alpine que a mantém aberta (ex.: "deleting").
     O conteúdo vai no slot e os botões em "actions" --}}
<div
    x-show="{{ $show }}"
    x-cloak
    x-transition.opacity
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="confirm-modal-title"
    class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4"
>
    <div class="w-full max-w-[450px] rounded-[5px] bg-white p-[30px] shadow-[0_0_23px_rgba(0,0,0,0.15)]">
        <h2 id="confirm-modal-title" class="text-base leading-[19px] font-medium">{{ $title }}</h2>

        <div class="mt-2 text-base text-muted">
            {{ $slot }}
        </div>

        <div class="mt-5 flex flex-col gap-[15px]">
            {{ $actions }}
        </div>
    </div>
</div>
