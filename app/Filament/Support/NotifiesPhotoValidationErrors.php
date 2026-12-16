<?php

namespace App\Filament\Support;

use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

trait NotifiesPhotoValidationErrors
{
    protected function onValidationError(ValidationException $exception): void
    {
        parent::onValidationError($exception);

        $messages = collect($exception->errors())
            ->filter(fn (array $messages, string $key): bool => str_contains($key, 'foto_path'))
            ->flatten();

        if ($messages->isEmpty()) {
            return;
        }

        Notification::make()
            ->title('Foto ditolak')
            ->body($messages->first())
            ->danger()
            ->send();
    }
}
