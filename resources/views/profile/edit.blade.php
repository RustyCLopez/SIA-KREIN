<x-app-layout>
    <x-slot name="header">
        <div class="profile-heading"><div class="page-eyebrow">ACCOUNT SETTINGS</div><h1 class="page-title">Profile</h1><p class="text-muted mb-0">Manage your account information and security.</p></div>
    </x-slot>

    <div class="profile-grid">
        <div class="panel profile-card">@include('profile.partials.update-profile-information-form')</div>
        <div class="panel profile-card">@include('profile.partials.update-password-form')</div>
        <div class="panel profile-card profile-danger">@include('profile.partials.delete-user-form')</div>
    </div>
</x-app-layout>
