<?php

namespace App\Services\Notifications;

use App\Enums\TripStatus;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Os avisos do sino. Eles não são guardados: a cada acesso são calculados com os motoristas e as viagens de agora.
 * O que fica guardado é só quais avisos cada usuário já viu (NotificationRead).
 * As datas e os horários dos textos são os de São Paulo; o banco guarda as viagens em UTC.
 *
 * @phpstan-type NotificationDraft array{title: string, message: string, url: string, key: string, occurredAt: CarbonImmutable}
 */
class NotificationService
{
    private const LICENSE_WARNING_DAYS = 30;

    private const TRIP_WARNING_HOURS = 24;

    /**
     * Os avisos de agora, na ordem em que o sino mostra: viagens que saem logo, viagens com a CNH em risco e CNHs.
     *
     * @return list<Notification>
     */
    public function for(User $user): array
    {
        $seenKeys = $user->notificationReads()->pluck('notification_key')->all();

        $notifications = [];

        foreach ($this->currentDrafts() as $draft) {
            $notifications[] = new Notification(
                title: $draft['title'],
                message: $draft['message'],
                url: $draft['url'],
                key: $draft['key'],
                occurredAt: $draft['occurredAt'],
                isNew: ! in_array($draft['key'], $seenKeys, true),
            );
        }

        return $notifications;
    }

    /**
     * Marca como vistos os avisos que estão na lista agora. Os que já não aparecem são esquecidos:
     * se voltarem, voltam como novos.
     */
    public function markAsRead(User $user): void
    {
        $currentKeys = array_column($this->currentDrafts(), 'key');

        DB::transaction(function () use ($user, $currentKeys): void {
            $user->notificationReads()->delete();

            foreach ($currentKeys as $key) {
                $user->notificationReads()->create(['notification_key' => $key]);
            }
        });
    }

    /**
     * @return list<NotificationDraft>
     */
    private function currentDrafts(): array
    {
        return [
            ...$this->tripsLeavingSoon(),
            ...$this->tripsWithLicenseExpiredOnTheTrip(),
            ...$this->licensesExpiring(),
        ];
    }

    /**
     * Viagens ainda não iniciadas que saem nas próximas 24 horas.
     *
     * @return list<NotificationDraft>
     */
    private function tripsLeavingSoon(): array
    {
        $now = CarbonImmutable::now();
        $limit = $now->addHours(self::TRIP_WARNING_HOURS);

        $trips = Trip::query()
            ->where('departure_at', '>=', $now->utc())
            ->where('departure_at', '<=', $limit->utc())
            ->orderBy('departure_at')
            ->get();

        $drafts = [];

        foreach ($trips as $trip) {
            if ($trip->status() !== TripStatus::Scheduled) {
                continue;
            }

            $drafts[] = [
                'title' => 'Viagem saindo em breve',
                'message' => $this->tripLeavingMessage($trip),
                'url' => route('trips.edit', $trip),
                'key' => "trip-leaving-soon:{$trip->id}:{$trip->departure_at->timestamp}",
                // O aviso passou a valer 24 horas antes da saída
                'occurredAt' => $trip->departure_at->subHours(self::TRIP_WARNING_HOURS),
            ];
        }

        return $drafts;
    }

    /**
     * Viagens que ainda não terminaram e cujo motorista estará com a CNH vencida ao chegar.
     * A CNH vale até o fim do dia do vencimento.
     *
     * @return list<NotificationDraft>
     */
    private function tripsWithLicenseExpiredOnTheTrip(): array
    {
        $trips = Trip::query()
            ->with('driver')
            ->where('arrival_at', '>', CarbonImmutable::now()->utc())
            ->orderBy('departure_at')
            ->get();

        $drafts = [];

        foreach ($trips as $trip) {
            $status = $trip->status();
            $isOver = $status === TripStatus::Cancelled || $status === TripStatus::Completed;
            $licenseExpiresOn = $this->licenseExpiryDate($trip->driver);

            if ($isOver || $licenseExpiresOn === null) {
                continue;
            }

            $arrivalDay = $trip->localArrivalAt()->startOfDay();

            if ($licenseExpiresOn->greaterThanOrEqualTo($arrivalDay)) {
                continue;
            }

            $driverName = $trip->driver->name;
            $departureDay = $trip->localDepartureAt()->format('d/m');

            $drafts[] = [
                'title' => 'CNH vencida na viagem',
                'message' => "{$driverName} estará com a CNH vencida na viagem de {$departureDay}",
                'url' => route('trips.edit', $trip),
                'key' => "trip-license-expired:{$trip->id}:{$trip->departure_at->timestamp}:{$trip->driver_id}:{$licenseExpiresOn->toDateString()}",
                // O problema surgiu na última vez que a viagem ou o motorista foi alterado
                'occurredAt' => $this->lastChangeOf($trip),
            ];
        }

        return $drafts;
    }

    /**
     * CNHs vencidas (sem limite de tempo) e as que vencem nos próximos 30 dias, das mais urgentes às menos.
     *
     * @return list<NotificationDraft>
     */
    private function licensesExpiring(): array
    {
        $today = $this->localToday();
        $lastDayWarned = $today->addDays(self::LICENSE_WARNING_DAYS);

        $drivers = Driver::query()
            ->where('has_license', true)
            ->whereNotNull('license_expires_at')
            ->where('license_expires_at', '<=', $lastDayWarned->toDateString())
            ->orderBy('license_expires_at')
            ->orderBy('name')
            ->get();

        $drafts = [];

        foreach ($drivers as $driver) {
            $licenseExpiresOn = $this->licenseExpiryDate($driver);

            if ($licenseExpiresOn === null) {
                continue;
            }

            $daysUntilExpiry = (int) $today->diffInDays($licenseExpiresOn, false);

            $hasExpired = $daysUntilExpiry < 0;

            // Vencida: vale desde o dia do vencimento. Senão, desde que entrou na janela de 30 dias
            $occurredAt = $hasExpired ? $licenseExpiresOn : $licenseExpiresOn->subDays(self::LICENSE_WARNING_DAYS);

            $drafts[] = [
                'title' => $hasExpired ? 'CNH vencida' : 'CNH vencendo',
                'message' => $this->licenseMessage($driver->name, $daysUntilExpiry),
                'url' => route('drivers.index', ['driver' => $driver->id]),
                'key' => "license-expiring:{$driver->id}:{$licenseExpiresOn->toDateString()}",
                'occurredAt' => $occurredAt,
            ];
        }

        return $drafts;
    }

    // Negativo: já venceu há tantos dias
    private function licenseMessage(string $driverName, int $daysUntilExpiry): string
    {
        $when = match (true) {
            $daysUntilExpiry < -1 => 'venceu há '.abs($daysUntilExpiry).' dias',
            $daysUntilExpiry === -1 => 'venceu ontem',
            $daysUntilExpiry === 0 => 'vence hoje',
            $daysUntilExpiry === 1 => 'vence amanhã',
            default => "vence em {$daysUntilExpiry} dias",
        };

        return "A CNH de {$driverName} {$when}";
    }

    // Os timestamps sempre existem; o "now" só cobre o tipo anulável do model
    private function lastChangeOf(Trip $trip): CarbonImmutable
    {
        $now = CarbonImmutable::now();

        $tripChangedAt = CarbonImmutable::instance($trip->updated_at ?? $now);
        $driverChangedAt = CarbonImmutable::instance($trip->driver->updated_at ?? $now);

        return $tripChangedAt->max($driverChangedAt);
    }

    private function tripLeavingMessage(Trip $trip): string
    {
        $departure = $trip->localDepartureAt();

        $leavesToday = $departure->isSameDay($this->localToday());
        $day = $leavesToday ? 'hoje' : 'amanhã';

        // 15:00 vira "15h" e 08:30 vira "8h30"
        $time = $departure->minute === 0 ? $departure->format('G\h') : $departure->format('G\hi');

        return "{$trip->origin} → {$trip->destination} sai {$day} às {$time}";
    }

    /**
     * O dia em que a CNH vence, à meia-noite de São Paulo. Null para quem não tem CNH.
     */
    private function licenseExpiryDate(Driver $driver): ?CarbonImmutable
    {
        if (! $driver->has_license || $driver->license_expires_at === null) {
            return null;
        }

        return CarbonImmutable::parse($driver->license_expires_at->toDateString(), $this->localTimezone());
    }

    private function localToday(): CarbonImmutable
    {
        return CarbonImmutable::now($this->localTimezone())->startOfDay();
    }

    private function localTimezone(): string
    {
        return config()->string('app.local_timezone');
    }
}
