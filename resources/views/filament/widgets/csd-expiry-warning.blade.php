<x-filament-widgets::widget>
    @if($this->expiringCsd)
        <x-filament::callout
            icon="heroicon-o-exclamation-triangle"
            color="warning"
        >
            <x-slot name="heading">
                El certificado de sello digital
                <span class="font-bold">{{ $this->expiringCsd->no_certificado }}</span>
                vence en
                <span class="font-bold">{{ $this->daysRemaining }}</span>
                {{ $this->daysRemaining === 1 ? 'día' : 'días' }}.
            </x-slot>

            <x-slot name="description">
                Fecha de vencimiento: {{ $this->expiringCsd->fecha_fin->format('d/m/Y') }}.
                Suba un nuevo CSD antes de que expire para evitar interrupciones en el timbrado.
            </x-slot>
        </x-filament::callout>
    @endif
</x-filament-widgets::widget>
