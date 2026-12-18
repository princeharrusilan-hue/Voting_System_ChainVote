<x-layouts.panel title="Staff accounts">
    <x-page-header eyebrow="Administration" title="Staff accounts" subtitle="Administrators and COMELEC officers.">
        <x-slot:actions><x-button :href="route('admin.users.create')">Add staff</x-button></x-slot:actions>
    </x-page-header>
    <div class="mt-8 overflow-x-auto rounded-xl border border-hairline">
        <table class="table">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td class="font-semibold">{{ $user->name }}@if ($user->is(auth()->user())) <span class="text-muted">(you)</span>@endif</td>
                        <td class="text-body">{{ $user->email }}</td>
                        <td><x-badge>{{ $user->role->label() }}</x-badge></td>
                        <td>{{ $user->is_active ? 'Active' : 'Inactive' }}</td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route('admin.users.edit', $user) }}" class="btn-text text-sm">Edit</a>
                            @unless ($user->is(auth()->user()))
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="ml-3 inline" data-confirm-title="Delete staff account?" data-confirm-message="{{ $user->name }} will lose access to this staff account." data-confirm-action="Delete account" data-destructive>
                                    @csrf @method('DELETE')<button data-confirm-trigger disabled class="text-sm font-semibold text-tampered hover:underline">Delete</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</x-layouts.panel>
