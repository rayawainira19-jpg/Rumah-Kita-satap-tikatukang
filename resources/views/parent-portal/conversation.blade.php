@extends('layouts.app')
@section('title', 'Pesan Orang Tua/Wali')
@section('content')
<div class="container py-4"><a href="{{ route('parent-portal.index') }}" class="small">&larr; Kembali ke portal</a><h1 class="h4 mt-3">{{ $conversation->subject }}</h1><p class="text-muted small">Siswa: {{ $conversation->student->name }} · Orang tua: {{ $conversation->parent->name }}</p>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="card mb-3"><div class="card-body">
@foreach($conversation->messages as $message)<div class="mb-3 {{ $message->sender_id === auth()->id() ? 'text-end' : '' }}"><div class="small text-muted">{{ $message->sender->name }} · {{ $message->created_at->format('d/m/Y H:i') }}</div><div class="d-inline-block text-start border rounded p-3" style="max-width:85%;white-space:pre-wrap">{{ $message->body }}</div></div>@endforeach
</div></div>
@if($conversation->status !== 'closed')<form method="post" action="{{ route('parent-portal.conversation.reply', $conversation) }}">@csrf<div class="mb-2"><textarea name="body" class="form-control" rows="3" maxlength="5000" placeholder="Tulis balasan..." required></textarea></div><button class="btn btn-primary">Kirim balasan</button></form>@else<div class="alert alert-secondary">Percakapan ini sudah ditutup.</div>@endif
</div>
@endsection
