<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => $this->canDeleteRecord()),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($this->record->id === auth()->id()) && (($data['is_active'] ?? true) === false)) {
            throw ValidationException::withMessages([
                'data.is_active' => 'You cannot deactivate your own account.',
            ]);
        }

        if (
            $this->record->role === 'admin' &&
            $this->record->is_active &&
            (($data['is_active'] ?? true) === false) &&
            (! User::query()
                ->where('role', 'admin')
                ->where('is_active', true)
                ->whereKeyNot($this->record->id)
                ->exists())
        ) {
            throw ValidationException::withMessages([
                'data.is_active' => 'You cannot deactivate the last active admin user.',
            ]);
        }

        return $data;
    }

    protected function canDeleteRecord(): bool
    {
        if ($this->record->id === auth()->id()) {
            return false;
        }

        if (! $this->record->is_active || $this->record->role !== 'admin') {
            return true;
        }

        return User::query()
            ->where('role', 'admin')
            ->where('is_active', true)
            ->whereKeyNot($this->record->id)
            ->exists();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
