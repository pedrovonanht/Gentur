<?php

namespace App\Services\Drivers;

use App\Enums\LicenseCategory;
use App\Enums\LicenseStatus;
use App\Models\Driver;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DriverService
{
    private const PER_PAGE = 15;

    private const PHOTO_FOLDER = 'drivers/photos';

    private const PHOTO_DISK = 'public';

    /**
     * @return LengthAwarePaginator<int, Driver>
     */
    public function list(string $search = '', ?LicenseCategory $licenseCategory = null, ?LicenseStatus $licenseStatus = null): LengthAwarePaginator
    {
        return Driver::query()
            ->when($search !== '', fn (Builder $query) => $this->filterBySearch($query, $search))
            ->when($licenseCategory, fn (Builder $query, LicenseCategory $category) => $query->where('license_category', $category))
            ->when($licenseStatus, fn (Builder $query, LicenseStatus $status) => $this->filterByLicenseStatus($query, $status))
            ->orderBy('name')
            ->paginate(self::PER_PAGE);
    }

    /**
     * @param  array<string, mixed>  $data  Dados já validados pelo DriverRequest, sem a foto
     */
    public function create(array $data, ?UploadedFile $photo): Driver
    {
        if ($photo !== null) {
            $data['photo_path'] = $this->storePhoto($photo);
        }

        return Driver::create($data);
    }

    /**
     * Sem foto nova, a foto atual fica como está.
     *
     * @param  array<string, mixed>  $data  Dados já validados pelo DriverRequest, sem a foto
     */
    public function update(Driver $driver, array $data, ?UploadedFile $photo): void
    {
        $oldPhotoPath = $driver->photo_path;

        if ($photo !== null) {
            $data['photo_path'] = $this->storePhoto($photo);
        }

        $driver->update($data);

        // O arquivo antigo só é apagado depois que o banco já aponta para o novo
        if ($photo !== null) {
            $this->deletePhotoFile($oldPhotoPath);
        }
    }

    public function replacePhoto(Driver $driver, UploadedFile $photo): void
    {
        $oldPhotoPath = $driver->photo_path;

        $driver->update(['photo_path' => $this->storePhoto($photo)]);

        $this->deletePhotoFile($oldPhotoPath);
    }

    /**
     * Motorista com viagens não é deletado (o banco também impede, com a chave estrangeira "restrict").
     * A foto fica intacta nesse caso.
     */
    public function delete(Driver $driver): DeleteDriverResult
    {
        if ($driver->trips()->exists()) {
            return DeleteDriverResult::HasTrips;
        }

        $photoPath = $driver->photo_path;

        $driver->delete();

        $this->deletePhotoFile($photoPath);

        return DeleteDriverResult::Deleted;
    }

    /**
     * Procura o texto no nome, no e-mail, na matrícula ou no CPF.
     * O grupo (where com função) mantém o OR dentro dos parênteses e não atrapalha os filtros.
     *
     * @param  Builder<Driver>  $query
     */
    private function filterBySearch(Builder $query, string $search): void
    {
        $query->where(function (Builder $group) use ($search) {
            // whereLike no Postgres ignora maiúsculas e minúsculas (vira ILIKE)
            $group->whereLike('name', "%{$search}%")
                ->orWhereLike('email', "%{$search}%")
                ->orWhereLike('registration_number', "%{$search}%")
                ->orWhereLike('cpf', "%{$search}%");
        });
    }

    /**
     * A CNH vale até o fim do dia da validade: quem vence hoje ainda está com a CNH válida.
     *
     * @param  Builder<Driver>  $query
     */
    private function filterByLicenseStatus(Builder $query, LicenseStatus $status): void
    {
        $today = today()->toDateString();

        match ($status) {
            LicenseStatus::Valid => $query->where('license_expires_at', '>=', $today),
            LicenseStatus::Expired => $query->where('license_expires_at', '<', $today),
            LicenseStatus::None => $query->where('has_license', false),
        };
    }

    /**
     * Guarda a foto no disco público e devolve o caminho dela, para salvar no banco.
     */
    private function storePhoto(UploadedFile $photo): string
    {
        $photoPath = $photo->store(self::PHOTO_FOLDER, self::PHOTO_DISK);

        if ($photoPath === false) {
            throw new RuntimeException('Não foi possível guardar a foto do motorista.');
        }

        return $photoPath;
    }

    private function deletePhotoFile(?string $photoPath): void
    {
        if ($photoPath === null) {
            return;
        }

        Storage::disk(self::PHOTO_DISK)->delete($photoPath);
    }
}
