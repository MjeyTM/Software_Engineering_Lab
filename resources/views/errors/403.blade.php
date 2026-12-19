<x-layout title="دسترسی محدود">
    <section class="content">
        <x-page-heading title="دسترسی به این صفحه مجاز نیست" subtitle="برای انجام این عملیات، به نقش یا تخصیص پرونده دسترسی لازم را ندارید.">
            <x-slot:actions><a href="{{ route('dashboard') }}" class="button primary">بازگشت به پیشخوان</a></x-slot:actions>
        </x-page-heading>
    </section>
</x-layout>
