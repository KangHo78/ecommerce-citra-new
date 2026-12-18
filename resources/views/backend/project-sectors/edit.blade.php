@extends('layouts.app')

@section('title', 'Edit Bidang Proyek')

@section('content')
    <main class="flex-1 p-4 sm:p-6 mt-6">
        <div class="mb-6">
            <a href="{{ route('project-sectors.index') }}" class="mb-4 inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-blue-600">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Kembali ke daftar
            </a>
            <h1 class="text-2xl font-bold text-slate-800 dark:text-white">Edit Bidang Proyek</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Perubahan langsung terlihat di bagian Bantuan Proyek pada beranda.</p>
        </div>

        <form action="{{ route('project-sectors.update', $sector) }}" method="POST"
            class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-6 space-y-6">
            @csrf
            @method('PUT')

            @include('backend.project-sectors.partials.form')

            <div class="flex justify-end gap-3">
                <a href="{{ route('project-sectors.index') }}"
                    class="px-4 py-2.5 text-sm font-semibold border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                    Batal
                </a>
                <button type="submit"
                    class="px-4 py-2.5 text-sm font-semibold bg-blue-600 hover:bg-blue-700 text-white rounded-xl transition-colors">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </main>
@endsection
