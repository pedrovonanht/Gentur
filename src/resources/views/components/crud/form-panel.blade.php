@props(['title', 'deleteLabel', 'idField'])

{{-- Painel lateral de cadastro e edição, usado pelas telas de CRUD (usuários, veículos, motoristas...).
     Usa o estado do crudPage (resources/js/crud-page.js): mode, editing, formAction, askDelete() e closePanel().
     Cadastro e edição usam o mesmo formulário; na edição (mode "edit") ele vira PUT, e "idField" leva o id do registro
     de volta ao servidor (é assim que a página sabe, depois de um erro, que estava editando).
     No modo "details" (só os motoristas têm) este painel fica fechado: quem aparece é o painel de detalhes.
     O slot recebe os campos; os atributos extras (ex.: enctype, para enviar arquivos) vão para o <form> --}}
<form method="POST" :action="formAction" {{ $attributes }}>
    @csrf

    <template x-if="mode === 'edit'">
        <div>
            <input type="hidden" name="_method" value="PUT">
            <input type="hidden" name="{{ $idField }}" :value="editing.id">
        </div>
    </template>

    <x-side-panel :title="$title" show="panelOpen && mode !== 'details'">
        <x-slot:action>
            <button x-show="mode === 'edit'" type="button" @click="askDelete(editing)" aria-label="{{ $deleteLabel }}" class="cursor-pointer focus-visible:outline-2 focus-visible:outline-primary">
                <x-icon name="trash-panel" class="size-[21px]" />
            </button>
        </x-slot:action>

        {{ $slot }}

        <x-slot:footer>
            <x-button type="submit" x-text="mode === 'edit' ? 'Salvar alterações' : 'Finalizar cadastro'" />
            <x-button variant="secondary" @click="closePanel()">Cancelar</x-button>
        </x-slot:footer>
    </x-side-panel>
</form>
