<x-layout title="برگه ترخیص">
    <x-page-heading title="برگه ترخیص" :subtitle="$encounter->patient->fullName()" :back="route('encounters.show', $encounter)" back-label="پرونده بالینی">
        <x-slot:actions><button type="button" data-print class="button outline"><x-icon name="print"/> چاپ یا ذخیره PDF</button></x-slot:actions>
    </x-page-heading>
    <div class="columns">
        <section class="panel">
            <div class="panel-head"><h2>خلاصه ترخیص و پیگیری</h2></div>
            <div class="panel-body preserve-lines">{{ $encounter->summary }}</div>
        </section>
        <x-encounter-summary :encounter="$encounter"/>
    </div>
</x-layout>
