<article class="pt-row">
    @if ($post->cover_path)
        <img src="{{ asset('storage/'.$post->cover_path) }}" alt="">
    @else
        <div class="ph"><img src="{{ asset('images/logo/logo-96.png') }}" alt=""></div>
    @endif
    <div>
        <h3><a href="{{ route($post->type.'.show', $post->slug) }}">{{ $post->title }}</a></h3>
        <small class="text-secondary">{{ $post->published_at->format('d-m-Y') }} @if ($post->category) | {{ $post->category }} @endif</small>
        <p class="mb-1 mt-1">{{ \Illuminate\Support\Str::limit(strip_tags($post->body), 160) }}</p>
        <a class="small" href="{{ route($post->type.'.show', $post->slug) }}">Selengkapnya</a>
    </div>
</article>
