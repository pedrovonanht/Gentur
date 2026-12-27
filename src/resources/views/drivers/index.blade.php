@use('App\Enums\BrazilianState')
@use('App\Enums\LicenseCategory')
@use('App\Enums\LicenseStatus')
@use('App\Http\Resources\Drivers\DriverRecordResource')

@php
    $filterGroups = [
        ['param' => 'license_category', 'title' => 'Categoria da CNH', 'options' => LicenseCategory::options(), 'current' => $licenseCategory?->value],
        ['param' => 'license_status', 'title' => 'Situação da CNH', 'options' => LicenseStatus::options(), 'current' => $licenseStatus?->value],
    ];

    // No formulário o estado aparece pela sigla (RS), como no design, e a categoria como "Categoria B"
    $stateOptions = [];
    foreach (BrazilianState::cases() as $state) {
        $stateOptions[$state->value] = $state->value;
    }

    $licenseCategoryOptions = [];
    foreach (LicenseCategory::cases() as $category) {
        $licenseCategoryOptions[$category->value] = 'Categoria '.$category->label();
    }

    $hasLicenseOptions = ['1' => 'Sim', '0' => 'Não'];

    $sectionTitleClass = 'text-base leading-[19px] font-medium text-heading';
    $detailLabelClass = 'font-medium';
@endphp

<x-layouts.admin title="Motoristas">
    <x-slot:toolbar>
        {{-- No design estes dois botões ficam mais juntos (10px) do que o resto da barra --}}
        <div class="flex items-center gap-2.5">
            <x-add-button class="w-[174px] whitespace-nowrap">Adicionar motorista</x-add-button>
            <x-filter-menu :groups="$filterGroups" />
        </div>
        <x-search-input
            placeholder="Pesquisar motorista"
            :value="$search"
            :filters="['license_category' => $licenseCategory?->value, 'license_status' => $licenseStatus?->value]"
        />
    </x-slot:toolbar>

    {{-- O link do sino (/drivers?driver=3) abre o motorista na edição, já rolada até a CNH, que é o que o aviso pede para conferir --}}
    <div
        x-data="crudPage(@js($panelState))"
        x-init="if (panelOpen && new URLSearchParams(window.location.search).has('driver')) scrollToSection('driver-form-license')"
        @open-create-panel.window="openCreate()"
        @keydown.escape.window="escape()"
    >
        {{-- Lista: um cartão por motorista, em duas colunas no desktop. Clicar no cartão abre os detalhes;
             o menu "⋯" tem Editar e Deletar --}}
        <section class="mt-6 px-4 lg:mt-[15px] lg:pr-8 lg:pl-[22px]" aria-label="Motoristas">
            <ul class="grid grid-cols-1 gap-5 xl:grid-cols-2">
                @forelse ($drivers as $driver)
                    @php
                        $record = DriverRecordResource::make($driver)->resolve();
                        $photoUrl = $driver->photoUrl();
                    @endphp

                    {{-- "record" guarda os dados do motorista para o cartão e o menu abrirem o painel e o modal --}}
                    <li x-data="{ record: @js($record) }" class="relative h-[118px] rounded-[5px] bg-white shadow-[0_0_13px_rgba(0,0,0,0.1)]">
                        <button
                            type="button"
                            @click="openDetails(record)"
                            aria-label="Ver detalhes de {{ $driver->name }}"
                            class="flex size-full cursor-pointer items-center gap-4 rounded-[5px] pr-14 pl-4 text-left focus-visible:outline-2 focus-visible:outline-primary sm:gap-[25px] sm:pl-[47px]"
                        >
                            @if ($photoUrl)
                                <img src="{{ $photoUrl }}" alt="" class="size-[77px] shrink-0 rounded-full object-cover">
                            @else
                                <span aria-hidden="true" class="flex size-[77px] shrink-0 items-center justify-center rounded-full bg-ground">
                                    <img src="{{ asset('images/icons/user.svg') }}" alt="" class="size-[30px]">
                                </span>
                            @endif

                            <span class="min-w-0">
                                <span class="block truncate text-base leading-[25px] font-bold text-heading">{{ $driver->name }}</span>
                                <span class="block truncate text-base leading-[25px] text-muted">{{ $driver->email }}</span>
                            </span>
                        </button>

                        <div class="absolute top-5 right-5">
                            <x-action-menu :label="$driver->name">
                                <x-action-menu.item icon="edit" label="Editar motorista" @click="open = false; openEdit(record)" />
                                <x-action-menu.item icon="trash" label="Deletar motorista" @click="open = false; askDelete(record)" />
                            </x-action-menu>
                        </div>
                    </li>
                @empty
                    <li class="rounded-[5px] bg-white px-4 py-6 text-base text-muted shadow-[0_0_13px_rgba(0,0,0,0.1)] xl:col-span-2">Nenhum motorista encontrado.</li>
                @endforelse
            </ul>
        </section>

        {{ $drivers->links('partials.pagination') }}

        {{-- Painel de cadastro e edição: o mesmo formulário, com foto (por isso multipart/form-data).
             Cada seção tem um id para o lápis dos detalhes abrir o formulário já rolado até ela.
             CPF, CEP e telefone têm máscara: o campo sempre mostra o valor formatado (x-bind:value) e, ao digitar,
             guarda o valor já formatado (@input). Não usam x-model porque ele não reescreve o campo quando o
             valor muda dentro do mesmo ciclo da digitação. O servidor tira a pontuação antes de validar --}}
        <x-crud.form-panel title="Motorista" delete-label="Deletar motorista" id-field="driver_id" enctype="multipart/form-data">
            <div class="flex flex-col gap-[30px] pb-2">
                <section id="driver-form-personal" aria-labelledby="driver-form-personal-title" class="flex scroll-mt-[30px] flex-col gap-[30px]">
                    <h3 id="driver-form-personal-title" class="{{ $sectionTitleClass }}">Dados pessoais</h3>

                    <x-form.input name="name" label="Nome completo:" x-model="form.name" required />
                    <x-form.input name="birth_date" label="Data de nascimento:" type="date" x-model="form.birth_date" required />
                    <x-form.input name="registration_number" label="Matrícula:" x-model="form.registration_number" required />
                    <x-form.input
                        name="cpf"
                        label="CPF:"
                        inputmode="numeric"
                        maxlength="14"
                        x-bind:value="$format.cpf(form.cpf)"
                        @input="form.cpf = $format.cpf($event.target.value)"
                        required
                    />
                    <x-form.input name="rg" label="RG:" x-model="form.rg" required />
                </section>

                <section id="driver-form-address" aria-labelledby="driver-form-address-title" class="flex scroll-mt-[30px] flex-col gap-[30px]">
                    <h3 id="driver-form-address-title" class="{{ $sectionTitleClass }}">Endereço</h3>

                    <x-form.input
                        name="zip_code"
                        label="CEP:"
                        inputmode="numeric"
                        maxlength="9"
                        x-bind:value="$format.zipCode(form.zip_code)"
                        @input="form.zip_code = $format.zipCode($event.target.value)"
                        required
                    />
                    <x-form.input name="street" label="Logradouro:" x-model="form.street" required />
                    <x-form.input name="number" label="Número:" x-model="form.number" required />

                    <div class="grid grid-cols-2 gap-5">
                        <x-form.input name="city" label="Cidade:" x-model="form.city" required />
                        <x-form.select name="state" label="Estado:" :options="$stateOptions" x-model="form.state" required />
                    </div>
                </section>

                <section id="driver-form-contact" aria-labelledby="driver-form-contact-title" class="flex scroll-mt-[30px] flex-col gap-[30px]">
                    <h3 id="driver-form-contact-title" class="{{ $sectionTitleClass }}">Contato</h3>

                    <x-form.input name="email" label="Email:" type="email" x-model="form.email" required />
                    <x-form.input
                        name="phone"
                        label="Telefone:"
                        type="tel"
                        inputmode="numeric"
                        maxlength="15"
                        x-bind:value="$format.phone(form.phone)"
                        @input="form.phone = $format.phone($event.target.value)"
                        required
                    />
                </section>

                {{-- Sem CNH ("Não"), os três campos dela ficam desligados e o servidor os ignora --}}
                <section id="driver-form-license" aria-labelledby="driver-form-license-title" class="flex scroll-mt-[30px] flex-col gap-[30px]">
                    <h3 id="driver-form-license-title" class="{{ $sectionTitleClass }}">CNH:</h3>

                    <div class="grid grid-cols-[109px_1fr] gap-[21px]">
                        <x-form.select name="has_license" label="CNH:" :options="$hasLicenseOptions" :placeholder="null" x-model="form.has_license" />
                        <x-form.select
                            name="license_category"
                            label="Categoria:"
                            :options="$licenseCategoryOptions"
                            x-model="form.license_category"
                            x-bind:disabled="form.has_license !== '1'"
                            x-bind:required="form.has_license === '1'"
                            class="disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-muted"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-5">
                        <x-form.input
                            name="license_number"
                            label="Número da CNH:"
                            inputmode="numeric"
                            maxlength="11"
                            x-model="form.license_number"
                            x-bind:disabled="form.has_license !== '1'"
                            x-bind:required="form.has_license === '1'"
                            class="disabled:cursor-not-allowed disabled:bg-gray-50"
                        />
                        <x-form.input
                            name="license_expires_at"
                            label="Validade:"
                            type="date"
                            x-model="form.license_expires_at"
                            x-bind:disabled="form.has_license !== '1'"
                            x-bind:required="form.has_license === '1'"
                            class="disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-muted"
                        />
                    </div>
                </section>

                {{-- Foto de perfil: o círculo mostra a prévia da foto escolhida ou, na edição, a foto atual --}}
                <section id="driver-form-photo" x-data="photoPicker()" aria-labelledby="driver-form-photo-title" class="scroll-mt-[30px]">
                    <h3 id="driver-form-photo-title" class="{{ $sectionTitleClass }}">Foto de perfil</h3>

                    <div class="mt-4 flex flex-col items-center">
                        <input
                            type="file"
                            id="driver-photo"
                            name="photo"
                            accept="image/*"
                            x-ref="photoInput"
                            @change="choose($event)"
                            class="peer sr-only"
                        >

                        <label for="driver-photo" class="group relative block size-[137px] cursor-pointer overflow-hidden rounded-full bg-ground">
                            <img
                                x-show="previewUrl ?? item?.photoUrl"
                                x-bind:src="previewUrl ?? item?.photoUrl"
                                alt=""
                                class="size-full object-cover"
                            >
                            {{-- Véu escuro e câmera: sempre à vista sem foto; com foto, só ao passar o mouse, para não cobrir a prévia --}}
                            <span
                                aria-hidden="true"
                                x-bind:class="(previewUrl ?? item?.photoUrl) ? 'opacity-0 group-hover:opacity-100' : ''"
                                class="absolute inset-0 transition-opacity"
                            >
                                <span class="absolute inset-0 bg-[#5b5b5b]/40"></span>
                                <x-icon name="camera" class="absolute inset-0" />
                            </span>
                        </label>

                        <label for="driver-photo" class="mt-4 cursor-pointer text-sm leading-4 font-medium text-primary underline peer-focus-visible:outline-2 peer-focus-visible:outline-primary">
                            Escolher foto
                        </label>

                        @error('photo')
                            <p class="mt-1 text-center text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </section>
            </div>
        </x-crud.form-panel>

        {{-- Painel de detalhes: só leitura. Matrícula e CNH não aparecem aqui (como no design), mas o lápis de
             cada seção abre o formulário completo de edição. A foto é trocada por um formulário à parte --}}
        <x-side-panel title="Motorista" show="panelOpen && mode === 'details'" title-id="driver-details-title">
            <x-slot:action>
                <button type="button" @click="askDelete(item)" aria-label="Deletar motorista" class="cursor-pointer focus-visible:outline-2 focus-visible:outline-primary">
                    <x-icon name="trash-panel" class="size-[21px]" />
                </button>
            </x-slot:action>

            <section aria-labelledby="driver-details-photo-title">
                <h3 id="driver-details-photo-title" class="{{ $sectionTitleClass }}">Foto de perfil</h3>

                {{-- O formulário leva driver_id e panel=details: é assim que, depois de um erro, o painel reabre nos detalhes --}}
                <form
                    method="POST"
                    :action="item?.photoUpdateUrl"
                    enctype="multipart/form-data"
                    x-data="photoPicker()"
                    class="mt-3 flex flex-col items-center"
                >
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="driver_id" :value="item?.id">
                    <input type="hidden" name="panel" value="details">

                    <input
                        type="file"
                        id="driver-details-photo"
                        name="photo"
                        accept="image/*"
                        x-ref="photoInput"
                        @change="choose($event)"
                        class="peer sr-only"
                    >

                    {{-- O círculo também abre a escolha da foto; o véu e a câmera aparecem ao passar o mouse, como no formulário --}}
                    <label for="driver-details-photo" class="group relative flex size-[137px] cursor-pointer items-center justify-center overflow-hidden rounded-full bg-ground">
                        <img
                            x-show="previewUrl ?? item?.photoUrl"
                            x-bind:src="previewUrl ?? item?.photoUrl"
                            alt="Foto do motorista"
                            class="size-full object-cover"
                        >
                        <img x-show="! (previewUrl ?? item?.photoUrl)" src="{{ asset('images/icons/user.svg') }}" alt="" class="size-[56px]">

                        <span aria-hidden="true" class="absolute inset-0 opacity-0 transition-opacity group-hover:opacity-100">
                            <span class="absolute inset-0 bg-[#5b5b5b]/40"></span>
                            <x-icon name="camera" class="absolute inset-0" />
                        </span>
                    </label>

                    <label
                        x-show="! hasPreview"
                        for="driver-details-photo"
                        class="mt-[18px] cursor-pointer text-sm leading-4 font-medium text-primary underline peer-focus-visible:outline-2 peer-focus-visible:outline-primary"
                    >
                        Atualizar foto
                    </label>

                    {{-- Depois de escolher a foto, ela só é enviada quando a pessoa confirma --}}
                    <div x-show="hasPreview" x-cloak class="mt-[18px] grid w-full grid-cols-2 gap-[15px]">
                        <x-button type="submit">Salvar foto</x-button>
                        <x-button variant="secondary" @click="clear()">Cancelar</x-button>
                    </div>

                    @error('photo')
                        <p class="mt-2 text-center text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </form>
            </section>

            <div class="mt-[33px] flex flex-col gap-[27px] pb-[30px]">
                <section aria-labelledby="driver-details-personal-title">
                    <div class="flex items-center gap-1">
                        <h3 id="driver-details-personal-title" class="{{ $sectionTitleClass }}">Dados pessoais</h3>
                        <button type="button" @click="openEdit(item, 'driver-form-personal')" aria-label="Editar dados pessoais" class="cursor-pointer focus-visible:outline-2 focus-visible:outline-primary">
                            <x-icon name="edit" class="size-[21px]" />
                        </button>
                    </div>

                    <dl class="mt-[15px] flex flex-col gap-[15px] text-sm leading-4 text-muted">
                        <div class="flex gap-1"><dt class="{{ $detailLabelClass }}">Nome:</dt><dd x-text="item?.values.name"></dd></div>
                        <div class="flex gap-1"><dt class="{{ $detailLabelClass }}">Data de nascimento:</dt><dd x-text="$format.date(item?.values.birth_date)"></dd></div>
                        <div class="flex gap-1"><dt class="{{ $detailLabelClass }}">CPF:</dt><dd x-text="$format.cpf(item?.values.cpf)"></dd></div>
                        <div class="flex gap-1"><dt class="{{ $detailLabelClass }}">RG:</dt><dd x-text="item?.values.rg"></dd></div>
                    </dl>
                </section>

                <section aria-labelledby="driver-details-address-title">
                    <div class="flex items-center gap-1">
                        <h3 id="driver-details-address-title" class="{{ $sectionTitleClass }}">Endereço</h3>
                        <button type="button" @click="openEdit(item, 'driver-form-address')" aria-label="Editar endereço" class="cursor-pointer focus-visible:outline-2 focus-visible:outline-primary">
                            <x-icon name="edit" class="size-[21px]" />
                        </button>
                    </div>

                    <dl class="mt-[15px] flex flex-col gap-[15px] text-sm leading-4 text-muted">
                        <div class="flex gap-1"><dt class="{{ $detailLabelClass }}">CEP:</dt><dd x-text="$format.zipCode(item?.values.zip_code)"></dd></div>
                        <div class="flex gap-1"><dt class="{{ $detailLabelClass }}">Endereço:</dt><dd x-text="item?.values.street"></dd></div>
                        <div class="flex gap-1"><dt class="{{ $detailLabelClass }}">Número:</dt><dd x-text="item?.values.number"></dd></div>
                        <div class="flex gap-1">
                            <dt class="{{ $detailLabelClass }}">Cidade/Estado:</dt>
                            <dd x-text="item ? `${item.values.city}/${item.values.state}` : ''"></dd>
                        </div>
                    </dl>
                </section>

                <section aria-labelledby="driver-details-contact-title">
                    <div class="flex items-center gap-1">
                        <h3 id="driver-details-contact-title" class="{{ $sectionTitleClass }}">Contato</h3>
                        <button type="button" @click="openEdit(item, 'driver-form-contact')" aria-label="Editar contato" class="cursor-pointer focus-visible:outline-2 focus-visible:outline-primary">
                            <x-icon name="edit" class="size-[21px]" />
                        </button>
                    </div>

                    <dl class="mt-[15px] flex flex-col gap-[15px] text-sm leading-4 text-muted">
                        <div class="flex gap-1"><dt class="{{ $detailLabelClass }}">Email:</dt><dd x-text="item?.values.email"></dd></div>
                        <div class="flex gap-1"><dt class="{{ $detailLabelClass }}">Telefone:</dt><dd x-text="$format.phone(item?.values.phone)"></dd></div>
                    </dl>
                </section>
            </div>
        </x-side-panel>

        <x-crud.delete-modal title="Deletar motorista">
            A foto e os dados do motorista serão apagados. Esta ação não pode ser desfeita.
        </x-crud.delete-modal>
    </div>
</x-layouts.admin>
