<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use SensitiveParameter;

/**
 * "Profilo" of the gestionale: Nome and Cognome (required) instead of the single
 * "name" of Filament, which has no column in the users table. They are saved in
 * the site profile and in Collaboratori (User::updateFullName()).
 */
class EditProfile extends BaseEditProfile
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('first_name')->label('Nome')->required()->maxLength(255)->autofocus(),
            TextInput::make('last_name')->label('Cognome')->required()->maxLength(255),
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
            $this->getCurrentPasswordFormComponent(),
        ]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $user */
        $user = $this->getUser();

        return [...$data, 'first_name' => $user->firstName(), 'last_name' => $user->lastName()];
    }

    protected function handleRecordUpdate(Model $record, #[SensitiveParameter] array $data): Model
    {
        /** @var User $record */
        $record->updateFullName($data['first_name'], $data['last_name']);
        unset($data['first_name'], $data['last_name']);

        return parent::handleRecordUpdate($record, $data);
    }
}
