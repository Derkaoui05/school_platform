<x-filament-panels::page>
    <div class="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="mb-1 block text-sm font-medium">Classe</label>
                <select wire:model="classId" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800">
                    <option value="">Toutes les classes</option>
                    @foreach ($this->classes as $class)
                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium">Matière</label>
                <select wire:model="subjectId" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800">
                    <option value="">Toutes les matières</option>
                    @foreach ($this->subjects as $subject)
                        <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium">Du</label>
                <input type="date" wire:model="from" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium">Au</label>
                <input type="date" wire:model="to" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800">
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <x-filament::button wire:click="exportPdf" color="primary" icon="heroicon-o-document-arrow-down">
                Télécharger PDF
            </x-filament::button>

            <x-filament::button wire:click="exportXlsx" color="success" icon="heroicon-o-table-cells">
                Télécharger Excel (.xlsx)
            </x-filament::button>
        </div>
    </div>
</x-filament-panels::page>
