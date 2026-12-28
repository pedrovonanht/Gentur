<?php

namespace Database\Seeders;

use App\Models\Driver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Oito motoristas: cinco com CNH em dia e um para cada caso que o sistema avisa (vencida, vencendo e sem CNH).
 * As datas da CNH são relativas a hoje, para o sino sempre ter avisos no dia em que o seed rodar.
 * CPF, RG, CEP, telefone, matrícula e número da CNH vêm da factory (fictícios).
 * As fotos de perfil são imagens genéricas de galeria, na pasta profile_pics ao lado deste arquivo.
 */
class DemoDriverSeeder extends Seeder
{
    // O motorista da viagem que chega depois do vencimento da CNH (ver DemoTripSeeder)
    public const LICENSE_EXPIRING_SOON = 'Fernando Almeida';

    // A mesma pasta e o mesmo disco em que o DriverService guarda as fotos enviadas pelo formulário
    private const PHOTO_FOLDER = 'drivers/photos';

    private const PHOTO_DISK = 'public';

    // A foto de cada motorista, na pasta profile_pics; casadas pelo gênero do nome
    private const PHOTOS = [
        'Carlos Vinícius Teixeira' => 'ashwin-santiago.jpeg',
        'Marcos Antônio Pereira' => 'kari-rasmussen.jpeg',
        'Luciana Ferreira Dias' => 'brianna-ware.jpeg',
        'Roberto Carlos Machado' => 'loki-bright.jpeg',
        'Jussara Medeiros Silva' => 'nala-goins.jpeg',
        self::LICENSE_EXPIRING_SOON => 'lyle-kauffman.jpeg',
        'Antônio Carlos Viana' => 'noah-pierre.jpeg',
        'Patrícia Rocha Lemos' => 'pippa-wilkinson.jpeg',
    ];

    public function run(): void
    {
        $today = CarbonImmutable::now(config()->string('app.local_timezone'))->startOfDay();

        foreach ($this->drivers($today) as $driver) {
            Driver::factory()->create([
                ...$driver,
                'photo_path' => $this->storePhoto(self::PHOTOS[$driver['name']]),
            ]);
        }
    }

    /**
     * Copia a foto para o disco público, com o nome começando em demo- (um arquivo por motorista, para excluir
     * um não apagar a foto de outro), e devolve o caminho. Rodar o seed de novo sobrescreve o mesmo arquivo.
     */
    private function storePhoto(string $fileName): string
    {
        $source = new File(database_path("seeders/profile_pics/{$fileName}"));

        return Storage::disk(self::PHOTO_DISK)->putFileAs(self::PHOTO_FOLDER, $source, "demo-{$fileName}")
            ?: throw new RuntimeException("Não foi possível copiar a foto {$fileName}.");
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
