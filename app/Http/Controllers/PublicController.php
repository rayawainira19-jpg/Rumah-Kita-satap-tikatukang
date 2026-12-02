<?php

namespace App\Http\Controllers;

use App\Models\Achievement;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\GalleryItem;
use App\Models\Post;
use App\Models\SchoolProfile;
use App\Models\Teacher;
use App\Support\PesanValidasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home(): View
    {
        return view('beranda', [
            'profile' => SchoolProfile::current(),
            'news' => Post::published('berita')->limit(3)->get(),
            'announcements' => Post::published('pengumuman')->limit(3)->get(),
            'events' => Event::upcoming()->limit(4)->get(),
            'achievements' => Achievement::where('is_published', true)->where('consent_confirmed', true)->orderByDesc('year')->limit(4)->get(),
            'gallery' => GalleryItem::where('is_published', true)->whereNotNull('image_path')->latest('id')->limit(4)->get(),
            'stats' => array_filter([
                'Guru dan staf di direktori' => Teacher::where('is_published', true)->count(),
                'Prestasi tercatat' => Achievement::where('is_published', true)->where('consent_confirmed', true)->count(),
            ]),
        ]);
    }

    public function profile(): View
    {
        return view('public.profil', ['profile' => SchoolProfile::current()]);
    }

    public function posts(Request $request): View
    {
        $type = $request->route()->defaults['type'];

        $posts = Post::published($type)
            ->when($request->query('cari'), function ($query, $cari) {
                $query->where(fn ($q) => $q->where('title', 'like', "%$cari%")->orWhere('body', 'like', "%$cari%"));
            })
            ->when($request->query('kategori'), fn ($q, $kategori) => $q->where('category', $kategori))
            ->paginate(9)
            ->withQueryString();

        $categories = Post::where('type', $type)->where('status', 'published')
            ->whereDate('published_at', '<=', today())
            ->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');

        return view('public.posts', compact('type', 'posts', 'categories'));
    }

    public function post(Request $request, string $slug): View
    {
        $type = $request->route()->defaults['type'];

        return view('public.post', ['post' => Post::published($type)->where('slug', $slug)->firstOrFail()]);
    }

    public function events(Request $request): View
    {
        $past = $request->boolean('lampau');

        $query = $past
            ? Event::whereDate('starts_on', '<', today())->orderByDesc('starts_on')
            : Event::upcoming();

        return view('public.agenda', ['events' => $query->paginate(20)->withQueryString(), 'past' => $past]);
    }

    public function event(Event $event): View
    {
        return view('public.agenda-detail', compact('event'));
    }

    public function gallery(): View
    {
        return view('public.galeri', ['items' => GalleryItem::where('is_published', true)->latest('id')->paginate(12)]);
    }

    public function achievements(): View
    {
        return view('public.prestasi', [
            'achievements' => Achievement::where('is_published', true)->where('consent_confirmed', true)->orderByDesc('year')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function teachers(): View
    {
        return view('public.guru', ['teachers' => Teacher::where('is_published', true)->orderBy('name')->paginate(12)]);
    }

    public function contact(): View
    {
        return view('public.kontak', ['profile' => SchoolProfile::current()]);
    }

    public function sendMessage(Request $request): RedirectResponse
    {
        // Kolom jebakan: manusia tidak melihatnya, bot cenderung mengisinya.
        if ($request->filled('website')) {
            return back();
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'contact' => ['required', 'string', 'max:100'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:3000'],
        ], PesanValidasi::SEMUA, ['name' => 'Nama', 'contact' => 'Email atau nomor HP', 'subject' => 'Perihal', 'message' => 'Pesan']);

        ContactMessage::create($data);

        return back()->with('status', 'Pesan terkirim. Terima kasih.');
    }
}
