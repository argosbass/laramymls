@php
    use Illuminate\Support\Str;
@endphp

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js@10.2.0/public/assets/styles/choices.min.css"/>

    <style>
        .choices {
            margin-bottom: 0 !important;
        }

        .choices__inner {
            background-color: white !important;
            border: 1px solid rgb(209 213 219) !important;
            border-radius: 0.375rem !important;
            box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05) !important;
            font-size: 0.875rem !important;
            min-height: 42px !important;
            padding: 0.3rem 0.75rem !important;
        }

        .choices[data-type*=select-one]::after {
            right: 15.5px;
        }
    </style>
@endpush

<div class="space-y-6 w-full">

    <div class="space-y-4">

        {{-- FILTROS --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

            <div wire:ignore>
                <label class="block text-sm font-medium mb-1">Listing Company</label>

                <select id="company-select"
                        class="block w-full rounded-md border border-gray-300 shadow-sm">
                    <option value="">-- All --</option>

                    @foreach($companies as $company)
                        <option value="{{ $company->id }}" @selected((string) $companyId === (string) $company->id)>
                            {{ $company->company_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div wire:ignore>
                <label class="block text-sm font-medium mb-1">Property Status</label>

                <select id="status-select"
                        class="block w-full rounded-md border border-gray-300 shadow-sm">
                    <option value="">-- All --</option>

                    @foreach($statuses as $status)
                        <option value="{{ $status->id }}" @selected((string) $statusId === (string) $status->id)>
                            {{ $status->status_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Reference URL</label>

                <input
                    type="text"
                    wire:model="referenceLink"
                    wire:keydown.enter.prevent="search"
                    placeholder="https://..."
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:ring focus:ring-primary-300 focus:border-primary-300">
            </div>

        </div>

        {{-- BOTONES --}}
        <div class="flex justify-end gap-2">

            <button type="button"
                    wire:click="search"
                    wire:loading.attr="disabled"
                    wire:target="search"
                    class="inline-flex items-center gap-2 bg-primary-600 text-white px-4 py-2 rounded shadow hover:bg-primary-700 transition disabled:opacity-60">

                <svg wire:loading
                     wire:target="search"
                     class="animate-spin h-4 w-4"
                     viewBox="0 0 24 24"
                     fill="none">
                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"/>
                    <path d="M4 12a8 8 0 018-8" stroke="currentColor" stroke-width="4" class="opacity-75"/>
                </svg>

                <span>Search</span>
            </button>

            @if( auth()->user()?->hasAnyRole(['Super Admin', 'Data Entry', 'Data Entry Reviewer']) )
                <button type="button"
                        wire:click="downloadExcel"
                        wire:loading.attr="disabled"
                        wire:target="downloadExcel"
                        style="background-color:#16a34a;color:#fff;"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded shadow hover:opacity-90 transition disabled:opacity-60">
                    <x-heroicon-o-arrow-down-tray class="w-4 h-4"/>
                    <span>Export to Excel</span>
                </button>
            @endif

            <button type="button"
                    onclick="resetFilters()"
                    class="bg-gray-400 text-white px-4 py-2 rounded-md shadow hover:bg-red-600 transition">
                Reset
            </button>

        </div>

        <div class="mt-4">
            {{ $results->links() }}
        </div>

        <table class="w-full table-auto text-sm text-left border border-gray-300">
            <thead>
            <tr class="bg-gray-100">
                <th class="border px-3 py-2 text-left">Listing Company</th>
                <th class="border px-3 py-2 text-left">Property Title</th>
                <th class="border px-3 py-2 text-left">Added Date</th>
                <th class="border px-3 py-2 text-left">Property Status</th>
                <th class="border px-3 py-2 text-left">Reference Link</th>
                <th class="border px-3 py-2 text-left">Operations</th>
            </tr>
            </thead>

            <tbody>
            @forelse ($results as $competitor)
                <tr>
                    <td class="border px-3 py-2">
                        {{ $competitor->company->company_name ?? '-' }}
                    </td>

                    <td class="border px-3 py-2">
                        @if($competitor->property)
                            <a href="{{ $competitor->property->slug
                                ? route('property.public.show', ['slug' => $competitor->property->slug])
                                : route('property.public.showById', ['id' => $competitor->property->id]) }}"
                               class="text-primary-600 hover:underline font-semibold">
                                {{ $competitor->property->property_title }}
                            </a>
                        @else
                            -
                        @endif
                    </td>

                    <td class="border px-3 py-2">
                        @if($competitor->property?->property_added_date)
                            {{ \Carbon\Carbon::parse($competitor->property->property_added_date)->format('Y-m-d') }}
                        @else
                            -
                        @endif
                    </td>

                    <td class="border px-3 py-2">
                        {{ $competitor->property?->status?->status_name ?? '-' }}
                    </td>

                    <td class="border px-3 py-2">
                        @if ($competitor->competitor_property_link)
                            <a href="{{ $competitor->competitor_property_link }}"
                               target="_blank"
                               class="text-blue-600 hover:underline">
                                {{ Str::limit($competitor->competitor_property_link, 40) }}
                            </a>
                        @else
                            -
                        @endif
                    </td>

                    <td class="border px-3 py-2 space-x-2">
                        @if($competitor->property)
                            <a target="_blank"
                               href="{{ route('filament.admin.resources.properties.view', ['record' => $competitor->property->id]) }}"
                               class="fi-link group/link relative inline-flex items-center justify-center outline-none fi-size-sm fi-link-size-sm gap-1 fi-color-custom fi-color-primary fi-ac-action fi-ac-link-action">
                                <x-heroicon-o-eye class="w-5 h-5"/>
                                View
                            </a>

                            <a target="_blank"
                               href="{{ route('filament.admin.resources.properties.edit', ['record' => $competitor->property->id]) }}"
                               class="fi-link group/link relative inline-flex items-center justify-center outline-none fi-size-sm fi-link-size-sm gap-1 fi-color-custom fi-color-primary fi-ac-action fi-ac-link-action">
                                <x-heroicon-o-pencil class="w-5 h-5"/>
                                Edit
                            </a>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="border px-3 py-2 text-center text-gray-500">
                        No results
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>

        <div class="mt-4">
            {{ $results->links() }}
        </div>

    </div>

</div>

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/choices.js@10.2.0/public/assets/scripts/choices.min.js"></script>

    <script>
        let companySelect = null;
        let statusSelect = null;

        document.addEventListener('livewire:init', function () {
            initChoices();
        });

        function initChoices() {
            const companyElement = document.getElementById('company-select');
            const statusElement = document.getElementById('status-select');

            if (!companyElement || !statusElement) {
                return;
            }

            if (!companySelect) {
                companySelect = new Choices(companyElement, {
                    searchEnabled: true,
                    placeholder: false,
                    allowHTML: false,
                    shouldSort: false
                });

                companyElement.addEventListener('change', function () {
                @this.set('companyId', this.value, false);
                });
            }

            if (!statusSelect) {
                statusSelect = new Choices(statusElement, {
                    searchEnabled: true,
                    placeholder: false,
                    allowHTML: false,
                    shouldSort: false
                });

                statusElement.addEventListener('change', function () {
                @this.set('statusId', this.value, false);
                });
            }
        }

        function resetFilters() {
            if (companySelect) {
                companySelect.setChoiceByValue('');
            }

            if (statusSelect) {
                statusSelect.setChoiceByValue('');
            }

        @this.call('resetFilters');
        }
    </script>
@endpush
