@push('scripts')
<script>
    window.AdminVuePage = () => ({
        formOpen: @js($errors->any()),
        editing: @js(old('form_action') === 'edit'),
        form: {
            id: @js(old('edit_id')),
            name: @js(old('name', '')),
            displayname: @js(old('displayname', '')),
            description: @js(old('description', '')),
            active: @js((bool) old('active', true)),
            relationIds: @js(collect(old($relationIdsField, []))->map(fn ($id) => (int) $id)->all()),
        },
        storeAction: @js(route('admin.'.$routeName.'.store')),
        updateAction: @js(route('admin.'.$routeName.'.update', ['__ID__'])),
        get formAction() {
            return this.editing ? this.updateAction.replace('__ID__', this.form.id) : this.storeAction;
        },
        openCreate() {
            this.editing = false;
            this.form = { id: null, name: '', displayname: '', description: '', active: true, relationIds: [] };
            this.formOpen = true;
        },
        openEdit(record) {
            this.editing = true;
            this.form = { ...record, relationIds: record.relationIds || [] };
            this.formOpen = true;
        },
    });
</script>
@endpush

<div>
    <div class="page-header animate-in">
        <div class="page-header-content flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="heading-serif mb-1 text-3xl font-semibold text-white">{{ $singular }} Management</h1>
                <p style="color: var(--color-sage-light); opacity: 0.9;">Manage {{ strtolower($plural) }} used across menu items.</p>
            </div>
            <button type="button" class="btn-primary btn-forest btn" @click.stop="openCreate()">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-6-6h12" /></svg>
                New {{ $singular }}
            </button>
        </div>
    </div>

    <div class="users-table-container animate-in animate-delay-1 overflow-x-auto">
        <table class="users-table">
            <thead><tr><th>Name</th><th>Display name</th><th>Description</th><th>{{ $relationLabel }}</th><th>Active</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($records as $record)
                    <tr>
                        <td><div class="user-name">{{ $record->name }}</div><div class="user-meta">ID {{ $record->id }}</div></td>
                        <td>{{ $record->displayname }}</td>
                        <td><span class="user-meta">{{ $record->description ? \Illuminate\Support\Str::limit($record->description, 90) : 'No description' }}</span></td>
                        <td><span class="role-badge user">{{ $record->{$relationName}->count() }}</span></td>
                        <td><span class="role-badge {{ $record->active ? 'user' : '' }}">{{ $record->active ? 'Active' : 'Inactive' }}</span></td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <button type="button" class="action-btn edit" title="Edit {{ $singular }}" aria-label="Edit {{ $record->displayname }}" @click.stop="openEdit(@js([
                                    'id' => $record->id,
                                    'name' => $record->name,
                                    'displayname' => $record->displayname,
                                    'description' => $record->description ?? '',
                                    'active' => $record->active,
                                    'relationIds' => $record->{$relationName}->pluck('id')->all(),
                                ]))">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                </button>
                                <form method="POST" action="{{ route('admin.'.$routeName.'.destroy', $record) }}" class="inline" onsubmit="return confirm('Delete this {{ strtolower($singular) }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="action-btn delete" title="Delete {{ $singular }}" aria-label="Delete {{ $record->displayname }}">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><h3 class="empty-state-title">No {{ strtolower($plural) }} yet</h3><p class="empty-state-text">Create the first {{ strtolower($singular) }} to get started.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($records->hasPages())
        <div class="pagination-wrapper animate-in animate-delay-2">{{ $records->links('admin.partials.pagination') }}</div>
    @endif

    <teleport to="body">
        <div v-show="formOpen" v-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="catalog-form-title">
            <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="formOpen = false"></div>
                <span class="hidden sm:inline-block sm:h-screen sm:align-middle" aria-hidden="true">&#8203;</span>
                <div class="relative inline-block w-full max-w-lg transform overflow-hidden rounded-2xl bg-white text-left align-bottom shadow-xl sm:my-8 sm:align-middle" @click.stop>
                    <form method="POST" :action="formAction">
                        @csrf
                        <input v-if="editing" type="hidden" name="_method" value="PUT">
                        <input type="hidden" name="form_action" :value="editing ? 'edit' : 'create'">
                        <input v-if="editing" type="hidden" name="edit_id" :value="form.id">
                        <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                            <h2 id="catalog-form-title" class="text-xl font-semibold text-gray-900" v-text="(editing ? 'Edit' : 'Create') + ' {{ $singular }}'"></h2>
                            <button type="button" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100" aria-label="Close" @click="formOpen = false">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                            
                        </div>
                        <div class="space-y-5 px-6 py-5">
                            @if($errors->any())
                                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                            @endif
                            <div><label for="catalog-name" class="mb-2 block text-sm font-medium text-gray-900">Name</label><input id="catalog-name" name="name" type="text" maxlength="255" v-model="form.name" required class="w-full rounded-lg border border-gray-300 px-4 py-2.5"></div>
                            <div><label for="catalog-displayname" class="mb-2 block text-sm font-medium text-gray-900">Display name</label><input id="catalog-displayname" name="displayname" type="text" maxlength="255" v-model="form.displayname" required class="w-full rounded-lg border border-gray-300 px-4 py-2.5"></div>
                            <div><label for="catalog-description" class="mb-2 block text-sm font-medium text-gray-900">Description</label><textarea id="catalog-description" name="description" rows="3" v-model="form.description" class="w-full rounded-lg border border-gray-300 px-4 py-2.5"></textarea></div>
                            <div>
                                <span class="mb-2 block text-sm font-medium text-gray-900">{{ $relationLabel }}</span>
                                <div class="max-h-36 overflow-y-auto rounded-lg border border-gray-300 p-3">
                                    @forelse($choices as $choice)
                                        <label class="flex items-center gap-2 py-1 text-sm text-gray-700"><input type="checkbox" name="{{ $relationIdsField }}[]" value="{{ $choice->id }}" v-model="form.relationIds" class="rounded border-gray-300 text-[var(--color-sage)]"><span>{{ $choice->displayname }}</span></label>
                                    @empty
                                        <p class="text-sm text-gray-500">No {{ strtolower($relationLabel) }} available.</p>
                                    @endforelse
                                </div>
                            </div>
                            <label class="flex items-center gap-2 text-sm font-medium text-gray-900"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" v-model="form.active" class="rounded border-gray-300 text-[var(--color-sage)]">Active</label>
                        </div>
                        <div class="flex justify-end gap-3 border-t border-gray-200 px-6 py-4"><button type="button" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm" @click="formOpen = false">Cancel</button><button type="submit" class="rounded-lg bg-[var(--color-forest)] px-5 py-2.5 text-sm font-medium text-white" v-text="editing ? 'Save Changes' : 'Create {{ $singular }}'"></button></div>
                    </form>
                </div>
            </div>
        </div>
    </teleport>
</div>
