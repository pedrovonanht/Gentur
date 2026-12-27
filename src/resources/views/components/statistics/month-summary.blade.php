@use('App\Enums\TripStatus')

@props(['month', 'monthName'])

@php
    $tripsByStatus = [];

    foreach (TripStatus::cases() as $status) {
        $trips = $month[$status->value];

        if ($trips === 0) {
            continue;
        }

        if ($trips === 1) {
            $statusName = mb_strtolower($status->label());
        } else {
            $statusName = mb_strtolower($status->pluralLabel());
        }

        $tripsByStatus[] = "{$trips} {$statusName}";
    }

    if ($tripsByStatus === []) {
        $detail = 'Nenhuma viagem';
    } else {
        $detail = implode(', ', $tripsByStatus);
    }

    if ($month['total'] === 1) {
        $tripsUnit = 'viagem';
    } else {
        $tripsUnit = 'viagens';
    }
@endphp

<li class="flex min-h-[72px] items-center gap-4 border-b border-line px-4 py-2.5">
    <div class="w-12 shrink-0 text-center">
        <p class="text-[28px] leading-8 font-bold text-primary">{{ $month['total'] }}</p>
        <p class="text-[13px] leading-4 text-subtle">{{ $tripsUnit }}</p>
    </div>

    <div class="min-w-0">
        <p class="font-bold text-ink">{{ $monthName }}</p>
        <p class="text-sm leading-5 text-subtle">{{ $detail }}</p>
    </div>
</li>
