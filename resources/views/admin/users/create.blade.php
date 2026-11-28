@extends('layouts.admin')
@section('title', 'Tambah Pengguna')
@section('page-title', 'Tambah Pengguna')
@section('page-subtitle', 'Buat akun baru untuk Admin, Kepala Sekolah, Guru, atau Staf')

@section('content')
<div class="max-w-xl">
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
                @csrf
                @include('admin.users._form')
                <div class="flex items-center gap-2 pt-2">
                    <button type="submit" class="btn-primary">Simpan Pengguna</button>
                    <a href="{{ route('admin.users.index') }}" class="btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
