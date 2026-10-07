<div>
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle mr-1"></i>{{ session('success') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle mr-1"></i>{{ session('error') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    <div class="row mb-3">
        <div class="col-sm-6 col-lg-3"><div class="small-box bg-info"><div class="inner"><h3>{{ $stats['total'] }}</h3><p>Total Users</p></div><div class="icon"><i class="fas fa-users"></i></div></div></div>
        <div class="col-sm-6 col-lg-3"><div class="small-box bg-primary"><div class="inner"><h3>{{ $stats['customers'] }}</h3><p>Customers</p></div><div class="icon"><i class="fas fa-user"></i></div></div></div>
        <div class="col-sm-6 col-lg-3"><div class="small-box bg-warning"><div class="inner"><h3>{{ $stats['trials'] }}</h3><p>Trial Users</p></div><div class="icon"><i class="fas fa-hourglass-half"></i></div></div></div>
        <div class="col-sm-6 col-lg-3"><div class="small-box bg-danger"><div class="inner"><h3>{{ $stats['admins'] }}</h3><p>Admins by Role</p></div><div class="icon"><i class="fas fa-user-shield"></i></div></div></div>
    </div>

    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">Users</h3>
            <div class="card-tools">
                <button class="btn btn-primary btn-sm" wire:click="createUser"><i class="fas fa-user-plus mr-1"></i>Add User</button>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-8 mb-2 mb-md-0">
                    <input type="text" class="form-control" wire:model.debounce.400ms="search" placeholder="Search name, username, email or mobile...">
                </div>
                <div class="col-md-4">
                    <select class="form-control" wire:model="roleFilter">
                        <option value="all">All roles</option>
                        <option value="customer">Customer</option>
                        <option value="trial">Trial</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead><tr><th>ID</th><th>User</th><th>Role</th><th>Devices</th><th>Joined</th><th class="text-right">Actions</th></tr></thead>
                    <tbody>
                    @forelse($users as $user)
                        @php
                            $effectiveAdmin = $user->isAdmin();
                            $storedRole = $user->role ?: 'customer';
                        @endphp
                        <tr>
                            <td>{{ $user->id }}</td>
                            <td>
                                <strong>{{ $user->name }}</strong>
                                @if($user->id === auth()->id()) <span class="badge badge-info">You</span> @endif
                                <div class="small text-muted">{{ $user->email }}</div>
                                @if($user->username)<div class="small text-muted">@{{ $user->username }}</div>@endif
                                @if($user->mobile)<div class="small text-muted">{{ $user->mobile }}</div>@endif
                            </td>
                            <td>
                                @if($effectiveAdmin && $storedRole !== 'admin')
                                    <span class="badge badge-danger">Admin (config)</span>
                                    <div class="small text-muted">Stored: {{ ucfirst($storedRole) }}</div>
                                @elseif($storedRole === 'admin')
                                    <span class="badge badge-danger">Admin</span>
                                @elseif($storedRole === 'trial')
                                    <span class="badge badge-warning">Trial</span>
                                @else
                                    <span class="badge badge-primary">Customer</span>
                                @endif
                            </td>
                            <td>{{ $user->device_limit ?? 3 }}</td>
                            <td>{{ optional($user->created_at)->format('d M Y') }}</td>
                            <td class="text-right text-nowrap">
                                <button class="btn btn-sm btn-warning" wire:click="editUser({{ $user->id }})" title="Edit"><i class="fas fa-edit"></i></button>
                                @if($user->id !== auth()->id())
                                    <button class="btn btn-sm btn-danger" wire:click="deleteUser({{ $user->id }})" onclick="return confirm('Delete this user? This cannot be undone.')" title="Delete"><i class="fas fa-trash"></i></button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No users found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($users->hasPages())<div class="card-footer">{{ $users->links() }}</div>@endif
    </div>

    @if($showForm)
    <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,.55);">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-user-cog mr-2"></i>{{ $editingUserId ? 'Edit User' : 'Add User' }}</h5>
                    <button type="button" class="close text-white" wire:click="closeForm"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 form-group"><label>Name</label><input class="form-control @error('name') is-invalid @enderror" wire:model.defer="name">@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-6 form-group"><label>Username <span class="text-muted font-weight-normal">(optional)</span></label><input class="form-control @error('username') is-invalid @enderror" wire:model.defer="username">@error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-6 form-group"><label>Email</label><input type="email" class="form-control @error('email') is-invalid @enderror" wire:model.defer="email">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-6 form-group"><label>Mobile <span class="text-muted font-weight-normal">(optional)</span></label><input class="form-control @error('mobile') is-invalid @enderror" wire:model.defer="mobile">@error('mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-6 form-group"><label>Role</label><select class="form-control @error('role') is-invalid @enderror" wire:model.defer="role"><option value="customer">Customer</option><option value="trial">Trial</option><option value="admin">Admin</option></select>@error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-6 form-group"><label>Device Limit</label><input type="number" min="1" max="20" class="form-control @error('deviceLimit') is-invalid @enderror" wire:model.defer="deviceLimit">@error('deviceLimit')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-6 form-group"><label>Password {{ $editingUserId ? '(leave blank to keep current)' : '' }}</label><input type="password" class="form-control @error('password') is-invalid @enderror" wire:model.defer="password">@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-6 form-group"><label>Confirm Password</label><input type="password" class="form-control @error('passwordConfirmation') is-invalid @enderror" wire:model.defer="passwordConfirmation">@error('passwordConfirmation')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    </div>
                    <div class="alert alert-light border mb-0 small">
                        <strong>Customer</strong> is stored compatibly with existing accounts (blank role). <strong>Trial</strong> and <strong>Admin</strong> use the existing role system. An email listed in the server's admin configuration remains an effective admin even if its stored role is changed.
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" wire:click="closeForm">Cancel</button>
                    <button class="btn btn-primary" wire:click="saveUser"><i class="fas fa-save mr-1"></i>{{ $editingUserId ? 'Save Changes' : 'Create User' }}</button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
