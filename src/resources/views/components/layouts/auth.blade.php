@props(['title'])

{{-- Tela dividida das páginas de acesso (login e primeiro acesso): logo e conteúdo à esquerda, ilustração à direita --}}
<x-layouts.guest :title="$title">
    <div class="flex min-h-screen">
        {{-- Lado do conteúdo --}}
        <main class="flex flex-1 justify-center px-6 py-12 lg:pt-[158px]">
            <div class="w-full max-w-[450px]">
                <img src="{{ asset('images/login/logo.png') }}" alt="COINPEL" class="-mx-[5px] w-[calc(100%+10px)] max-w-none">

                {{ $slot }}
            </div>
        </main>

        {{-- Lado da ilustração: só aparece a partir de 1024px --}}
        <aside class="relative hidden flex-1 overflow-hidden bg-primary lg:block" aria-hidden="true">
            {{-- Posições e tamanhos em % do grupo de 732x555px do Figma.
                 A largura é limitada pela altura da tela (71.48vh = 732/1024) para a arte manter
                 a proporção do design (~54% da altura) também em telas mais largas, como Full HD --}}
            <div class="absolute bottom-0 left-1/2 aspect-732/555 w-[min(101.67%,71.48vh)] -translate-x-1/2">
                {{-- O chão se estende para os lados (o aside corta o excesso) para cobrir o painel todo --}}
                <div class="absolute top-[74.95%] -inset-x-[100vw] h-[25.05%] bg-ground"></div>
                <img src="{{ asset('images/login/city.png') }}" alt="" class="absolute top-0 left-[2.05%] h-[86.13%] w-[97.95%] object-contain">
                <img src="{{ asset('images/login/bus.png') }}" alt="" class="absolute top-[31.53%] left-[15.3%] h-[62.7%] w-[71.72%] object-contain">
                <img src="{{ asset('images/login/person-1.png') }}" alt="" class="absolute top-[52.25%] left-0 h-[31.17%] w-[35.52%] object-contain">
                <img src="{{ asset('images/login/person-2.png') }}" alt="" class="absolute top-[52.25%] left-[25.14%] h-[32.07%] w-[36.75%] object-contain">
            </div>

            {{-- Véu roxo (80%) que deixa a ilustração apagada, como no design --}}
            <div class="absolute inset-0 bg-primary/80"></div>
        </aside>
    </div>
</x-layouts.guest>
