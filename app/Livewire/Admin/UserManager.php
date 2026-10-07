<?php

namespace App\Livewire\Admin;

use App\Livewire\AdminComponent;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\WithPagination;

class UserManager extends AdminComponent
{
    use WithPagination;

    public $search = '';
    public $roleFilter = 'all';
    public $showForm = false;
    public $editingUserId = null;

    public $name = '';
    public $username = '';
    public $email = '';
    public $mobile = '';
    public $role = 'customer';
    public $deviceLimit = 3;
    public $password = '';
    public $passwordConfirmation = '';

    protected string $pageTitle = 'User Management';
    protected string $pageHeader = 'User Management';

    protected $queryString = ['search', 'roleFilter'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingRoleFilter(): void
    {
        $this->resetPage();
    }

    public function createUser(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function editUser(int $id): void
    {
        $user = User::findOrFail($id);

        $this->editingUserId = $user->id;
        $this->name = $user->name ?? '';
        $this->username = $user->username ?? '';
        $this->email = $user->email ?? '';
        $this->mobile = $user->mobile ?? '';
        $this->role = $user->role ?: 'customer';
        $this->deviceLimit = $user->device_limit ?: 3;
        $this->password = '';
        $this->passwordConfirmation = '';
        $this->resetErrorBag();
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function saveUser(): void
    {
        $userId = $this->editingUserId;
        $isEditing = (bool) $userId;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:255', Rule::unique('users', 'username')->ignore($userId)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'mobile' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(['customer', 'trial', 'admin'])],
            'deviceLimit' => ['required', 'integer', 'min:1', 'max:20'],
            'passwordConfirmation' => [$isEditing ? 'nullable' : 'required', 'same:password'],
        ];

        $rules['password'] = $isEditing
            ? ['nullable', 'string', 'min:8']
            : ['required', 'string', 'min:8'];

        $this->validate($rules, [
            'passwordConfirmation.same' => 'The password confirmation does not match.',
        ]);

        if ($isEditing) {
            $user = User::findOrFail($userId);

            if ($user->id === auth()->id() && $user->role === 'admin' && $this->role !== 'admin') {
                $this->addError('role', 'You cannot remove your own admin role while logged in.');
                return;
            }
        } else {
            $user = new User();
        }

        $user->name = trim($this->name);
        $user->username = trim($this->username) !== '' ? trim($this->username) : null;
        $user->email = trim($this->email);
        $user->mobile = trim($this->mobile) !== '' ? trim($this->mobile) : null;
        $user->role = $this->role === 'customer' ? null : $this->role;
        $user->device_limit = (int) $this->deviceLimit;

        if ($this->password !== '') {
            $user->password = $this->password;
        }

        $user->save();

        $message = $isEditing ? 'User updated successfully.' : 'User created successfully.';
        $this->closeForm();
        session()->flash('success', $message);
    }

    public function deleteUser(int $id): void
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            session()->flash('error', 'You cannot delete the account you are currently using.');
            return;
        }

        $name = $user->name;
        $user->delete();
        session()->flash('success', "User \"{$name}\" has been deleted.");
    }

    protected function resetForm(): void
    {
        $this->editingUserId = null;
        $this->name = '';
        $this->username = '';
        $this->email = '';
        $this->mobile = '';
        $this->role = 'customer';
        $this->deviceLimit = 3;
        $this->password = '';
        $this->passwordConfirmation = '';
        $this->resetErrorBag();
    }

    protected function getViewData(): array
    {
        $users = User::query()
            ->when($this->search, function ($query) {
                $term = '%' . trim($this->search) . '%';
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('username', 'like', $term)
                        ->orWhere('mobile', 'like', $term);
                });
            })
            ->when($this->roleFilter !== 'all', function ($query) {
                if ($this->roleFilter === 'customer') {
                    $query->where(function ($q) {
                        $q->whereNull('role')->orWhere('role', '')->orWhere('role', 'customer');
                    });
                } else {
                    $query->where('role', $this->roleFilter);
                }
            })
            ->latest()
            ->paginate(20);

        return [
            'users' => $users,
            'stats' => [
                'total' => User::count(),
                'admins' => User::where('role', 'admin')->count(),
                'trials' => User::where('role', 'trial')->count(),
                'customers' => User::whereNull('role')->orWhere('role', '')->orWhere('role', 'customer')->count(),
            ],
        ];
    }
}
