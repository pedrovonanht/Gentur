<?php

namespace Database\Seeders;

use App\Models\Driver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Oito motoristas: cinco com CNH em dia e um para cada caso que o sistema avisa (vencida, vencendo e sem CNH).
 * As datas da CNH são relativas a hoje, para o sino sempre ter avisos no dia em que o seed rodar.
 * CPF, RG, CEP, telefone, matrícula e número da CNH vêm da factory (fictícios).
 */
class DemoDriverSeeder extends Seeder
{
    // O motorista da viagem que chega depois do vencimento da CNH (ver DemoTripSeeder)
    public const LICENSE_EXPIRING_SOON = 'Fernando Almeida';

    public function run(): void
    {
        $today = CarbonImmutable::now(config()->string('app.local_timezone'))->startOfDay();

        foreach ($this->drivers($today) as $driver) {
            Driver::factory()->create($driver);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function drivers(CarbonImmutable $today): array
    {
        return [
            // CNH em dia
            $this->driver('Carlos Vinícius Teixeira', 'carlos.teixeira', 'Rua Félix da Cunha', 'Pelotas', 'D', $today->addYears(3)),
            $this->driver('Marcos Antônio Pereira', 'marcos.pereira', 'Avenida Bento Gonçalves', 'Pelotas', 'E', $today->addYears(2)),
            $this->driver('Luciana Ferreira Dias', 'luciana.dias', 'Rua Marechal Deodoro', 'Pelotas', 'AD', $today->addYears(4)),
            $this->driver('Roberto Carlos Machado', 'roberto.machado', 'Rua Santos Dumont', 'Rio Grande', 'D', $today->addYears(1)->addMonths(3)),
            $this->driver('Jussara Medeiros Silva', 'jussara.silva', 'Avenida Rio Branco', 'Canguçu', 'E', $today->addMonths(14)),

            // CNH vencendo em 15 dias: dentro da janela de 30 dias do sino
            $this->driver(self::LICENSE_EXPIRING_SOON, 'fernando.almeida', 'Rua Gonçalves Chaves', 'Pelotas', 'D', $today->addDays(15)),

            // CNH vencida há dois meses
            $this->driver('Antônio Carlos Viana', 'antonio.viana', 'Rua Sete de Setembro', 'Pelotas', 'D', $today->subMonths(2)),

            // Sem CNH: não dirige nenhuma viagem
            [
                ...$this->driver('Patrícia Rocha Lemos', 'patricia.lemos', 'Rua Lobo da Costa', 'Pelotas'),
                'has_license' => false,
                'license_category' => null,
                'license_number' => null,
                'license_expires_at' => null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function driver(
        string $name,
        string $emailName,
        string $street,
        string $city,
        ?string $licenseCategory = null,
        ?CarbonImmutable $licenseExpiresAt = null,
    ): array {
        $driver = [
            'name' => $name,
            'email' => "{$emailName}@gentur.test",
            'street' => $street,
            'city' => $city,
            'state' => 'RS',
        ];

        if ($licenseCategory === null || $licenseExpiresAt === null) {
            return $driver;
        }

        return [
            ...$driver,
            'license_category' => $licenseCategory,
            'license_expires_at' => $licenseExpiresAt->toDateString(),
        ];
    }
}
