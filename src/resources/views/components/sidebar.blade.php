{{-- Menu lateral: fixo no desktop, gaveta no celular (controlada pelo sidebarOpen do layout admin) --}}
<aside
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    class="fixed inset-y-0 left-0 z-40 w-[188px] bg-primary transition-transform duration-200 lg:translate-x-0"
>
    <img src="{{ asset('images/logo-white.png') }}" alt="COINPEL" class="mt-[22px] ml-[34px] h-[82px] w-[124px]">

    <nav aria-label="Menu principal" class="mt-[31px]">
        <ul class="flex flex-col gap-6">
            <x-sidebar.item label="Clientes" icon="clients" />
            <x-sidebar.item label="Motoristas" icon="drivers" :href="route('drivers.index')" :active="request()->routeIs('drivers.*')" />
            <x-sidebar.item label="Estatísticas" icon="statistics" :href="route('statistics.index')" :active="request()->routeIs('statistics.*')" />
            <x-sidebar.item label="Veículos" icon="vehicles" :href="route('vehicles.index')" :active="request()->routeIs('vehicles.*')" />
            <x-sidebar.item label="Viagens" icon="trips" :href="route('trips.index')" :active="request()->routeIs('trips.*')" />
            <x-sidebar.item label="Contratos" icon="contracts" />
            <x-sidebar.item label="Pacotes" icon="packages" />
        </ul>
    </nav>
</aside>
