<?php

namespace App\Filament\Resources\Lecturers\Pages;

use App\Filament\Resources\Lecturers\LecturerResource;
use App\Filament\Support\NotifiesPhotoValidationErrors;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateLecturer extends CreateRecord
{
    use NotifiesPhotoValidationErrors;

    protected static string $resource = LecturerResource::class;

    /**
     * @var array<int, array<string, mixed>>
     */
    protected array $pendingPublications = [];

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingPublications = $data['pending_publications'] ?? [];
        unset($data['pending_publications']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $count = $this->record->syncScholarPublications($this->pendingPublications);

        if ($count > 0) {
            Notification::make()
                ->title($count.' publikasi ditambahkan dari Google Scholar')
                ->success()
                ->send();
        }
    }
}
