@extends('admin.layouts.app')

@section('title', 'Lojistik / barkod import')

@section('content')
    @include('admin.marketplace._nav')

    <div class="kg-card max-w-xl space-y-4 p-6">
        <p class="text-sm text-ink-600">
            CSV ayırıcı <code>;</code>. Zorunlu sütun: <code>sku</code>. Opsiyonel:
            <code>barcode</code>, <code>weight</code>, <code>width</code>, <code>height</code>, <code>length</code>.
        </p>

        @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
            <form method="POST" action="{{ route('admin.marketplace.logistics.import') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div>
                    <label class="kg-label">CSV dosyası</label>
                    <input type="file" name="csv_file" accept=".csv,text/csv,text/plain" class="kg-field" required>
                    @error('csv_file')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <button class="kg-btn-primary">İçe aktar</button>
            </form>
        @else
            <p class="text-sm text-ink-500">İçe aktarma için pazaryeri yönetme yetkisi gerekir.</p>
        @endcan
    </div>
@endsection
