@props(['title'])

{{-- Confirmação de exclusão das telas de CRUD. Usa deleting, cancelDelete() do crudPage.
     O slot completa a pergunta, dizendo o que acontece com o registro --}}
<x-confirm-modal show="deleting" :title="$title">
    Tem certeza que deseja deletar <strong class="font-medium text-heading" x-text="deleting?.label"></strong>?
    {{ $slot }}

    <x-slot:actions>
        <form method="POST" :action="deleting?.deleteUrl">
            @csrf
            @method('DELETE')
            <x-button type="submit" class="w-full">Deletar</x-button>
        </form>
        <x-button variant="secondary" @click="cancelDelete()">Cancelar</x-button>
    </x-slot:actions>
</x-confirm-modal>
