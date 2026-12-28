{{-- Menu lateral: fixo no desktop, gaveta no celular (controlada pelo sidebarOpen do layout admin).
     A gaveta desliza pelo "left" e não por translate: um translate prenderia o fundo e o popup dos itens "em breve"
     (position: fixed) à largura do menu, em vez da tela inteira --}}
<aside
    :class="sidebarOpen ? 'left-0' : '-left-[188px]'"
    class="fixed inset-y-0 z-40 w-[188px] bg-primary transition-[left] duration-200 lg:left-0"
>
    <img src="{{ asset('images/logo-white.png') }}" alt="COINPEL" class="mt-[22px] ml-[34px] h-[82px] w-[124px]">

    <nav aria-label="Menu principal" class="mt-[31px]">
        <ul class="flex flex-col gap-6">
            <x-sidebar.coming-soon-item label="Clientes" icon="clients" description="Aqui você vai cadastrar e consultar os clientes da empresa." />
            <x-sidebar.item label="Motoristas" icon="drivers" :href="route('drivers.index')" :active="request()->routeIs('drivers.*')" />
            <x-sidebar.item label="Estatísticas" icon="statistics" :href="route('statistics.index')" :active="request()->routeIs('statistics.*')" />
            <x-sidebar.item label="Veículos" icon="vehicles" :href="route('vehicles.index')" :active="request()->routeIs('vehicles.*')" />
            <x-sidebar.item label="Viagens" icon="trips" :href="route('trips.index')" :active="request()->routeIs('trips.*')" />
            <x-sidebar.coming-soon-item label="Contratos" icon="contracts" description="Aqui você vai consultar e organizar os contratos dos clientes." />
            <x-sidebar.coming-soon-item label="Pacotes" icon="packages" description="Aqui você vai montar e gerenciar os pacotes de viagem." />
        </ul>
    </nav>
</aside>
