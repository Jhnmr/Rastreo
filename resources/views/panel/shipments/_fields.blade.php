{{-- Datos del cliente y la dirección. Variables: $shipment, $zoneOptions --}}
<div class="row g-2">
    <div class="col-md-6"><x-field name="customer_name" :label="__('Cliente')" :value="$shipment->customer_name" maxlength="120" required /></div>
    <div class="col-md-3"><x-field name="customer_phone" :label="__('Teléfono')" :value="$shipment->customer_phone" maxlength="30" :help="__('Con código de país, para WhatsApp.')" /></div>
    <div class="col-md-3"><x-field name="customer_email" type="email" :label="__('Correo (opcional)')" :value="$shipment->customer_email" maxlength="255" /></div>
    <div class="col-md-6"><x-field name="address" :label="__('Dirección')" :value="$shipment->address" maxlength="255" required /></div>
    <div class="col-md-3"><x-field name="city" :label="__('Ciudad o cantón')" :value="$shipment->city" maxlength="120" /></div>
    <div class="col-md-3"><x-field name="region" :label="__('Provincia o departamento')" :value="$shipment->region" maxlength="120" /></div>
    <div class="col-md-6"><x-field name="address_reference" :label="__('Señas')" :value="$shipment->address_reference" maxlength="255" /></div>
    <div class="col-md-3"><x-select name="zone_id" :label="__('Zona')" :options="$zoneOptions" :value="$shipment->zone_id" :placeholder="__('Automática (por la ciudad)')" /></div>
    <div class="col-md-3"><x-field name="external_reference" :label="__('N.º de pedido (opcional)')" :value="$shipment->external_reference" maxlength="60" /></div>
    <div class="col-md-3"><x-select name="locale" :label="__('Idioma del cliente')" :options="config('rastreo.locales')" :value="$shipment->locale ?? config('app.locale')" /></div>
    <div class="col-md-3"><x-select name="package_size" :label="__('Tamaño del paquete')" :options="collect(\App\Models\Shipment::SIZES)->map(fn ($label) => __($label))" :value="$shipment->package_size ?? 'small'" /></div>
    <div class="col-md-3"><x-field name="cod_amount" type="number" step="0.01" min="0" :label="__('Cobrar al entregar')" :value="$shipment->cod_amount" :help="__('Vacío si ya está pagado.')" /></div>
    <div class="col-md-3"><x-field name="currency" :label="__('Moneda')" :value="$shipment->currency" maxlength="3" placeholder="CRC" class="text-uppercase" /></div>
    <div class="col-12"><x-field name="notes" type="textarea" rows="2" :label="__('Notas para el transportista')" :value="$shipment->notes" maxlength="1000" /></div>
</div>
