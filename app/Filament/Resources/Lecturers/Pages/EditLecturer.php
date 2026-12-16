<?php

namespace App\Filament\Resources\Lecturers\Pages;

use App\Filament\Resources\Lecturers\LecturerResource;
use App\Filament\Support\NotifiesPhotoValidationErrors;
use App\Services\Scholar\ScholarException;
use App\Services\Scholar\ScholarService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditLecturer extends EditRecord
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
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingPublications = $data['pending_publications'] ?? [];
        unset($data['pending_publications']);

        return $data;
    }

    protected function afterSave(): void
    {
        $count = $this->record->syncScholarPublications($this->pendingPublications);

        if ($count > 0) {
            Notification::make()
                ->title($count.' publikasi ditambahkan dari Google Scholar')
                ->success()
                ->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refreshScholar')
                ->label('Refresh Scholar')
                ->icon('heroicon-o-arrow-path')
                ->visible(fn (): bool => filled($this->record->scholar_url) && filled(config('services.serpapi.key')))
                ->requiresConfirmation()
                ->modalDescription('Ambil ulang data dari Google Scholar dan perbarui sitasi, h-index, serta publikasi baru.')
                ->action(function (): void {
                    try {
                        $profile = app(ScholarService::class)->fetch($this->record->scholar_url, force: true);

                        $this->record->applyScholarProfile($profile);
                        $count = $this->record->syncScholarPublications($profile->toPublicationRows());

                        Notification::make()
                            ->title('Data Scholar diperbarui')
                            ->body($count.' publikasi baru ditambahkan.')
                            ->success()
                            ->send();
                    } catch (ScholarException $e) {
                        Notification::make()
                            ->title('Gagal refresh data Scholar')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
