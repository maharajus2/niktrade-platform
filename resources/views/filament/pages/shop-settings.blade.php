<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}
        <x-filament::button type="submit">Сохранить настройки</x-filament::button>
    </form>

    <form wire:submit="saveBranding" class="space-y-6">
        {{ $this->brandingForm }}
        <x-filament::button type="submit">Сохранить логотип и иконку</x-filament::button>
    </form>

    <form wire:submit="saveProduction" class="space-y-6">
        {{ $this->productionForm }}
        <x-filament::button type="submit">Сохранить описание производства</x-filament::button>
    </form>

    <form wire:submit="saveCompany" class="space-y-6">
        {{ $this->companyForm }}
        <x-filament::button type="submit">Сохранить страницу компании</x-filament::button>
    </form>
</x-filament-panels::page>
