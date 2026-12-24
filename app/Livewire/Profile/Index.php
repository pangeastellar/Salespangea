<?php

namespace App\Livewire\Profile;

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Index extends Component
{
    use WithFileUploads;

    public string $first_name = '';

    public string $last_name = '';

    public string $email = '';

    public string $phone = '';

    public mixed $photo = null;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?string $profileStatus = null;

    public ?string $passwordStatus = null;

    public function mount(): void
    {
        $user = auth()->user();
        [$this->first_name, $this->last_name] = $user->nameParts();
        $this->email = $user->email;
        $this->phone = $user->phone ?: '';
    }

    public function saveProfile(): void
    {
        $user = auth()->user();

        $this->phone = filled($this->phone) ? trim($this->phone) : '';

        $phoneRules = ['nullable', 'string', 'max:30'];
        if ($this->phone !== '') {
            $phoneRules[] = Rule::unique('users', 'phone')->ignore($user->id);
        }

        $this->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'phone' => $phoneRules,
            'photo' => 'nullable|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'phone.unique' => 'A user with this phone number already exists.',
        ]);

        $payload = [
            'first_name' => trim($this->first_name),
            'last_name' => trim($this->last_name),
            'phone' => $this->phone !== '' ? $this->phone : null,
        ];

        if ($this->photo instanceof TemporaryUploadedFile) {
            $path = $this->photo->store('avatars', 'public');
            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }
            $payload['profile_photo_path'] = $path;
            $this->photo = null;
        }

        $user->update($payload);
        session()->flash('status', 'Profile saved.');
        $this->redirect(route('profile.index'), navigate: true);
    }

    public function updatePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ]);

        auth()->user()->update(['password' => $this->password]);
        $this->reset('current_password', 'password', 'password_confirmation');
        $this->passwordStatus = 'Password updated.';
        $this->profileStatus = null;
        session()->flash('status', 'Password updated.');
    }

    public function render()
    {
        $user = auth()->user()->fresh()->load('roles', 'permissions');

        return view('livewire.profile.index', [
            'user' => $user,
            'extraPermissions' => $user->getDirectPermissions()->pluck('name')->sort()->values(),
        ])->layout('components.layouts.app');
    }
}
