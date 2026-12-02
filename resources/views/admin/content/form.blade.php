@extends('layouts.app')

@section('title', ($item->exists ? 'Edit ' : 'Tambah ').$config['label'])

@section('content')
    @include('admin.partials.menu')

    <h1 class="h4">{{ $item->exists ? 'Edit' : 'Tambah' }} {{ $config['label'] }}</h1>

    <form class="rk-card" method="post" enctype="multipart/form-data"
          action="{{ $item->exists ? route('admin.content.update', [$jenis, $item->id]) : route('admin.content.store', $jenis) }}">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        @foreach ($config['fields'] as $name => $field)
            @php
                $value = old($name, $item->$name);
                if ($value instanceof \DateTimeInterface) {
                    $value = $value->format('Y-m-d');
                }
                $invalid = $errors->has($name) ? 'is-invalid' : '';
            @endphp

            <div class="mb-3">
                @if ($field['type'] === 'checkbox')
                    <input type="hidden" name="{{ $name }}" value="0">
                    <div class="form-check">
                        <input class="form-check-input {{ $invalid }}" type="checkbox" id="{{ $name }}" name="{{ $name }}" value="1" @checked($value)>
                        <label class="form-check-label" for="{{ $name }}">{{ $field['label'] }}</label>
                    </div>
                @else
                    <label class="form-label" for="{{ $name }}">{{ $field['label'] }}</label>

                    @if ($field['type'] === 'textarea')
                        <textarea class="form-control {{ $invalid }}" id="{{ $name }}" name="{{ $name }}" rows="6">{{ $value }}</textarea>
                    @elseif ($field['type'] === 'select')
                        <select class="form-select {{ $invalid }}" id="{{ $name }}" name="{{ $name }}">
                            @foreach ($field['options'] as $option => $text)
                                <option value="{{ $option }}" @selected($value === $option)>{{ $text }}</option>
                            @endforeach
                        </select>
                    @elseif ($field['type'] === 'image')
                        <input class="form-control {{ $invalid }}" type="file" id="{{ $name }}" name="{{ $name }}" accept=".jpg,.jpeg,.png,.webp">
                        <div class="form-text">JPG, PNG, atau WEBP, maksimal 2 MB.</div>
                        @if ($item->$name)
                            <img class="mt-2 rounded" width="160" src="{{ asset('storage/'.$item->$name) }}" alt="Gambar saat ini">
                        @endif
                    @else
                        <input class="form-control {{ $invalid }}" type="{{ $field['type'] }}" id="{{ $name }}" name="{{ $name }}" value="{{ $value }}">
                    @endif
                @endif

                @error($name) <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
        @endforeach

        <button class="btn rk-btn">Simpan</button>
        <a class="btn btn-link" href="{{ route('admin.content.index', $jenis) }}">Batal</a>
    </form>
@endsection
