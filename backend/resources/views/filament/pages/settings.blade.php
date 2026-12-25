<x-filament-panels::page>
    <form wire:submit="save" class="max-w-2xl space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div>
            <label class="mb-1 block text-sm font-medium">Fenêtre de modification professeur (heures)</label>
            <input type="number" min="1" max="168" wire:model="attendanceEditWindowHours" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800">
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">Seuil d’alerte — heures non justifiées par matière</label>
            <input type="number" step="0.5" min="0" max="200" wire:model="maxUnjustifiedHoursPerSubject" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800">
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">Seuil du taux d’absence (%)</label>
            <input type="number" step="0.5" min="0" max="100" wire:model="maxAbsenceRatePercent" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800">
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">Nombre de retards équivalents à 1h d’absence (0 = désactivé)</label>
            <input type="number" min="0" max="20" wire:model="lateToAbsenceRatio" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800">
        </div>

        <x-filament::button type="submit" color="primary">
            Enregistrer les paramètres
        </x-filament::button>
    </form>
</x-filament-panels::page>
