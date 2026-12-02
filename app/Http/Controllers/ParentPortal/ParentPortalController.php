<?php

namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Controller;
use App\Models\ParentConversation;
use App\Models\ParentMessage;
use App\Models\Student;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ParentPortalController extends Controller
{
    private function parentChildren(Request $request)
    {
        return $request->user()->children()->whereNotNull('parent_student.verified_at')->whereNull('students.deleted_at');
    }

    private function conversationForUser(Request $request, ParentConversation $conversation): ParentConversation
    {
        $isParent = $conversation->parent_user_id === $request->user()->id;
        $isStaff = $request->user()->hasRole('super-admin', 'admin-sekolah', 'operator', 'kepala-sekolah');
        abort_unless($isParent || $isStaff, 403);
        if ($isParent) {
            abort_unless($this->parentChildren($request)->where('students.id', $conversation->student_id)->exists(), 403);
        }
        return $conversation;
    }

    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->hasRole('orang-tua')) {
            $children = $this->parentChildren($request)->with(['histories' => fn ($q) => $q->whereNull('left_at')->with('classroom'), 'attendances' => fn ($q) => $q->with('session.schedule.assignment.subject')->latest()->limit(10)])->with(['grades' => fn ($q) => $q->whereNotNull('published_at')->with('assignment.subject')->latest()->limit(10), 'reportCards' => fn ($q) => $q->whereNotNull('published_at')->with('semester')])->get();
            $children->each(function ($child) {
                $classroomId = $child->histories->first()?->classroom_id;
                $child->portalSchedules = $classroomId ? Schedule::with('assignment.subject')->whereHas('assignment', fn ($q) => $q->where('classroom_id', $classroomId))->orderBy('day')->orderBy('starts_at')->get() : collect();
            });
            $conversations = ParentConversation::with('student')->where('parent_user_id', $user->id)->latest('last_message_at')->get();
            return view('parent-portal.index', compact('children', 'conversations'));
        }

        $conversations = ParentConversation::with(['student', 'parent'])->latest('last_message_at')->paginate(20);
        $children = collect();
        $parentAccounts = User::whereHas('roles', fn ($q) => $q->where('slug', 'orang-tua'))->orderBy('name')->get(['id', 'name', 'username']);
        $studentOptions = Student::where('status', 'aktif')->orderBy('name')->get(['id', 'name', 'nis', 'nisn']);
        return view('parent-portal.index', compact('children', 'conversations', 'parentAccounts', 'studentOptions'));
    }

    public function linkChild(Request $request)
    {
        abort_unless($request->user()->hasRole('super-admin', 'admin-sekolah', 'operator'), 403);
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'relationship' => ['required', 'in:ayah,ibu,wali'],
        ]);
        $parent = User::with('roles')->findOrFail($data['user_id']);
        abort_unless($parent->hasRole('orang-tua'), 422, 'Akun yang dipilih harus memiliki role Orang Tua/Wali.');
        DB::table('parent_student')->updateOrInsert(
            ['user_id' => $parent->id, 'student_id' => $data['student_id']],
            ['relationship' => $data['relationship'], 'linked_by' => $request->user()->id, 'verified_at' => now(), 'updated_at' => now(), 'created_at' => now()]
        );
        return back()->with('success', 'Akun orang tua berhasil ditautkan ke siswa.');
    }

    public function unlinkChild(Request $request, User $parent, Student $student)
    {
        abort_unless($request->user()->hasRole('super-admin', 'admin-sekolah', 'operator'), 403);
        DB::table('parent_student')->where('user_id', $parent->id)->where('student_id', $student->id)->delete();
        return back()->with('success', 'Hubungan akun orang tua dan siswa dihapus.');
    }

    public function startConversation(Request $request)
    {
        abort_unless($request->user()->hasRole('orang-tua'), 403);
        $data = $request->validate(['student_id' => ['required', 'integer'], 'subject' => ['required', 'string', 'max:180'], 'body' => ['required', 'string', 'max:5000']]);
        abort_unless($this->parentChildren($request)->where('students.id', $data['student_id'])->exists(), 403);
        $conversation = DB::transaction(function () use ($request, $data) {
            $conversation = ParentConversation::create(['student_id' => $data['student_id'], 'parent_user_id' => $request->user()->id, 'subject' => $data['subject'], 'last_message_at' => now()]);
            $conversation->messages()->create(['sender_id' => $request->user()->id, 'body' => $data['body']]);
            return $conversation;
        });
        return redirect()->route('parent-portal.conversation.show', $conversation)->with('success', 'Pesan berhasil dikirim.');
    }

    public function showConversation(Request $request, ParentConversation $conversation)
    {
        $conversation = $this->conversationForUser($request, $conversation);
        $conversation->load(['student', 'parent', 'messages.sender']);
        if ($conversation->parent_user_id === $request->user()->id) {
            $conversation->messages()->whereNull('read_at')->where('sender_id', '!=', $request->user()->id)->update(['read_at' => now()]);
        }
        return view('parent-portal.conversation', compact('conversation'));
    }

    public function reply(Request $request, ParentConversation $conversation)
    {
        $conversation = $this->conversationForUser($request, $conversation);
        abort_if($conversation->status === 'closed', 403, 'Percakapan sudah ditutup.');
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        DB::transaction(function () use ($request, $conversation, $data) {
            $conversation->messages()->create(['sender_id' => $request->user()->id, 'body' => $data['body']]);
            $conversation->update(['last_message_at' => now()]);
        });
        return back()->with('success', 'Balasan berhasil dikirim.');
    }
}
