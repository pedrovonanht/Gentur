@use('App\Enums\UserStatus')

@php
    // Dados de um usuário para o painel de edição e o modal de exclusão
    $editData = fn (int|string $id, string $name, string $email) => [
        'id' => $id,
        'label' => $name,
        'updateUrl' => route('users.update', $id),
        'deleteUrl' => route('users.destroy', $id),
        'values' => ['name' => $name, 'email' => $email],
    ];

    // Se o formulário voltou com erro, o painel reabre no mesmo modo (criando ou editando) com o que foi digitado
    $reopenPanel = $errors->any();
    $editedId = old('user_id');

    $panelState = [
        'createUrl' => route('users.store'),
        'blank' => ['name' => '', 'email' => '', 'password' => ''],
        'open' => $reopenPanel,
        'item' => $reopenPanel && $editedId ? $editData($editedId, old('name', ''), old('email', '')) : null,
        'values' => $reopenPanel ? ['name' => old('name', ''), 'email' => old('email', '')] : [],
    ];

    $statusOptions = collect(UserStatus::cases())->mapWithKeys(fn (UserStatus $case) => [$case->value => $case->label()])->all();

    $filterGroups = [
        ['param' => 'status', 'title' => 'Status', 'options' => $statusOptions, 'current' => $status?->value],
    ];
@endphp

<x-layouts.admin title="Usuários">
    <x-slot:toolbar>
        <x-add-button>Adicionar usuário</x-add-button>
        <x-filter-menu :groups="$filterGroups" />
        <x-search-input placeholder="Pesquisar usuário" :value="$search" :filters="['status' => $status?->value]" />
    </x-slot:toolbar>

    <div x-data="crudPage(@js($panelState))" @open-create-panel.window="openCreate()" @keydown.escape.window="escape()">
        {{-- Lista: no celular o e-mail desce para baixo do nome --}}
        <section class="mt-4 px-4 lg:pr-10 lg:pl-[30px]" aria-label="Usuários">
            <div class="hidden grid-cols-[268px_1fr_31px] border-b-2 border-line pb-[18px] text-base leading-6 md:grid">
                <span>Usuário</span>
                <span>E-mail</span>
            </div>

            <ul>
                @forelse ($users as $user)
                    {{-- "record" guarda os dados da linha para os itens do menu abrirem o painel e o modal --}}
                    <li x-data="{ record: @js($editData($user->id, $user->name, $user->email)) }" class="grid min-h-[67px] grid-cols-[1fr_31px] items-center gap-x-2 border-b border-line py-3 md:grid-cols-[268px_1fr_31px] md:gap-x-0">
                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-base leading-6 text-muted">
                            <span>{{ $user->name }}</span>
                            <x-user-status-badge :status="$user->status()" />
                        </div>

                        <span class="col-start-1 truncate text-base leading-6 text-muted md:col-start-auto">{{ $user->email }}</span>

                        <div class="col-start-2 row-start-1 row-span-2 md:col-start-auto md:row-start-auto md:row-span-1">
                            <x-action-menu :label="$user->name">
                                <x-action-menu.item icon="edit" label="Editar usuário" @click="open = false; openEdit(record)" />

                                {{-- O próprio administrador não pode se bloquear nem se deletar --}}
                                @if ($user->id !== auth()->id())
                                    <form method="POST" action="{{ $user->isBlocked() ? route('users.unblock', $user) : route('users.block', $user) }}">
                                        @csrf
                                        @method('PATCH')
                                        <x-action-menu.item type="submit" icon="block" :label="$user->isBlocked() ? 'Desbloquear usuário' : 'Bloquear usuário'" />
                                    </form>

                                    <x-action-menu.item icon="trash" label="Deletar usuário" @click="open = false; askDelete(record)" />
                                @endif
                            </x-action-menu>
                        </div>
                    </li>
                @empty
                    <li class="border-b border-line py-6 text-base text-muted">Nenhum usuário encontrado.</li>
                @endforelse
            </ul>
        </section>

        {{ $users->links('partials.pagination') }}

        {{-- Cadastro e edição usam o mesmo formulário; na edição ele vira PUT /users/{id} --}}
        <form method="POST" :action="formAction">
            @csrf

            <template x-if="editing">
                <div>
                    <input type="hidden" name="_method" value="PUT">
                    <input type="hidden" name="user_id" :value="editing.id">
                </div>
            </template>

            <x-side-panel title="Usuário">
                <x-slot:action>
                    <button x-show="editing" type="button" @click="askDelete(editing)" aria-label="Deletar usuário" class="cursor-pointer focus-visible:outline-2 focus-visible:outline-primary">
                        <x-icon name="trash-panel" class="size-[21px]" />
                    </button>
                </x-slot:action>

                <div class="flex flex-col gap-5">
                    <x-form.input name="name" label="Nome completo:" x-model="form.name" autocomplete="off" required />
                    <x-form.input name="email" label="E-mail:" type="email" x-model="form.email" autocomplete="off" required />
                    <x-form.input
                        name="password"
                        label="Senha provisória:"
                        type="password"
                        x-model="form.password"
                        x-bind:required="! editing"
                        x-bind:placeholder="editing ? 'Deixe em branco para manter a atual' : ''"
                        autocomplete="new-password"
                        minlength="8"
                    />
                </div>

                <x-slot:footer>
                    <button
                        type="submit"
                        x-text="editing ? 'Salvar alterações' : 'Finalizar cadastro'"
                        class="h-[38px] cursor-pointer rounded-[5px] bg-primary text-base text-white hover:bg-primary/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    ></button>
                    <button
                        type="button"
                        @click="closePanel()"
                        class="h-[38px] cursor-pointer rounded-[5px] border border-ink bg-white text-base text-ink hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    >
                        Cancelar
                    </button>
                </x-slot:footer>
            </x-side-panel>
        </form>

        <x-confirm-modal show="deleting" title="Deletar usuário">
            Tem certeza que deseja deletar <strong class="font-medium text-heading" x-text="deleting?.label"></strong>?
            Ele não poderá mais entrar no sistema.

            <x-slot:actions>
                <form method="POST" :action="deleting?.deleteUrl">
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="h-[38px] w-full cursor-pointer rounded-[5px] bg-primary text-base text-white hover:bg-primary/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    >
                        Deletar
                    </button>
                </form>
                <button
                    type="button"
                    @click="cancelDelete()"
                    class="h-[38px] cursor-pointer rounded-[5px] border border-ink bg-white text-base text-ink hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                >
                    Cancelar
                </button>
            </x-slot:actions>
        </x-confirm-modal>
    </div>
</x-layouts.admin>
