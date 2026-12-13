@php
    $fields = [
        'gender' => ['label' => 'Gender', 'type' => 'text'],
        'dob' => ['label' => 'Date of birth', 'type' => 'date'],
        'address' => ['label' => 'Address', 'type' => 'text'],
        'city' => ['label' => 'City', 'type' => 'text'],
        'state' => ['label' => 'State / region', 'type' => 'text'],
        'zip_code' => ['label' => 'Zip code', 'type' => 'text'],
        'country' => ['label' => 'Country', 'type' => 'text'],
        'latitude' => ['label' => 'Latitude', 'type' => 'number'],
        'longitude' => ['label' => 'Longitude', 'type' => 'number'],
    ];
@endphp

<div>
    <h3 class="mb-3 text-sm font-semibold text-white">Profile details</h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @foreach($fields as $field => $config)
            <div>
                <label for="{{ $mode }}_{{ $field }}" class="mb-2 block text-sm font-medium text-white/80">{{ $config['label'] }}</label>
                <input
                    id="{{ $mode }}_{{ $field }}"
                    type="{{ $config['type'] }}"
                    name="{{ $field }}"
                    @if($config['type'] === 'number') step="any" @endif
                    class="w-full rounded-lg border border-white/20 bg-white/5 px-4 py-2.5 text-white placeholder-white/40 focus:border-[var(--color-sage)] focus:outline-none focus:ring-1 focus:ring-[var(--color-sage)] @error($field) border-red-500 @enderror"
                    @if($mode === 'edit') v-model="editCustomer.{{ $field }}" @else value="{{ old('form_action') === 'create' ? old($field) : '' }}" @endif
                >
                @if(old('form_action') === $mode)
                    @error($field)
                        <p class="mt-1.5 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                @endif
            </div>
        @endforeach
    </div>
</div>
