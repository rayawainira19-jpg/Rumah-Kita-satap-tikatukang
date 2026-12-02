<article class="rk-card h-100">
    @if ($post->cover_path)
        <img class="rk-foto mb-2" src="{{ asset('storage/'.$post->cover_path) }}" alt="">
    @endif
    <small class="text-secondary">{{ $post->published_at->format('d-m-Y') }} @if ($post->category) | {{ $post->category }} @endif</small>
    <h3 class="h6 mt-1">
        <a class="text-reset" href="{{ route($post->type.'.show', $post->slug) }}">{{ $post->title }}</a>
    </h3>
    <p class="mb-0">{{ \Illuminate\Support\Str::limit($post->body, 110) }}</p>
</article>
