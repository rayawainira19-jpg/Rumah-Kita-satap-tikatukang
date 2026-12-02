<?php

namespace App\Http\Controllers\Elearning;

use App\Http\Controllers\Controller;
use App\Models\CbtAnswer;
use App\Models\CbtAttempt;
use App\Models\CbtExam;
use App\Models\LearningMaterial;
use App\Models\LearningTask;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\TaskSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ElearningController extends Controller
{
    private function student(Request $request): Student
    {
        $student = Student::where('user_id', $request->user()->id)->firstOrFail();
        abort_unless($student->status === 'aktif', 403);
        return $student;
    }

    private function assignmentForTeacher(Request $request, int $id)
    {
        $assignment = \App\Models\TeachingAssignment::with(['classroom','subject','teacher'])->findOrFail($id);
        abort_unless($request->user()->hasRole('super-admin','admin-sekolah','operator') || $assignment->teacher?->user_id === $request->user()->id, 403);
        return $assignment;
    }

    private function studentAssignmentIds(Student $student)
    {
        return $student->histories()->whereNull('left_at')->with('classroom.teachingAssignments')->get()
            ->flatMap(fn ($history) => $history->classroom?->teachingAssignments?->pluck('id') ?? collect())->unique();
    }

    public function index(Request $request)
    {
        if ($request->user()->hasRole('siswa')) {
            $student = $this->student($request);
            $ids = $this->studentAssignmentIds($student);
            $materials = LearningMaterial::with('assignment.subject','assignment.classroom')->whereIn('teaching_assignment_id',$ids)->whereNotNull('published_at')->latest()->get();
            $tasks = LearningTask::with(['assignment.subject','assignment.classroom','submissions'=>fn($q)=>$q->where('student_id',$student->id)])->whereIn('teaching_assignment_id',$ids)->whereNotNull('published_at')->latest()->get();
            $exams = CbtExam::with('assignment.subject')->whereIn('teaching_assignment_id',$ids)->where('is_published',true)->where('ends_at','>=',now())->latest()->get();
        } else {
            $materials = LearningMaterial::with('assignment.subject','assignment.classroom')->where('created_by',$request->user()->id)->latest()->get();
            $tasks = LearningTask::with('assignment.subject','assignment.classroom')->where('created_by',$request->user()->id)->latest()->get();
            $exams = CbtExam::with('assignment.subject')->where('created_by',$request->user()->id)->latest()->get();
        }
        return view('elearning.index', compact('materials','tasks','exams'));
    }

    public function storeMaterial(Request $request)
    {
        $data = $request->validate(['teaching_assignment_id'=>'required|integer','title'=>'required|string|max:180','description'=>'nullable|string','file'=>'nullable|file|max:10240|mimes:pdf,doc,docx,ppt,pptx']);
        $assignment = $this->assignmentForTeacher($request,(int)$data['teaching_assignment_id']);
        $path = $request->file('file')?->store('elearning/materials','local');
        LearningMaterial::create(['teaching_assignment_id'=>$assignment->id,'created_by'=>$request->user()->id,'title'=>$data['title'],'description'=>$data['description']??null,'file_path'=>$path,'published_at'=>$request->boolean('publish')?now():null]);
        return back()->with('success','Materi berhasil disimpan.');
    }

    public function storeTask(Request $request)
    {
        $data = $request->validate(['teaching_assignment_id'=>'required|integer','title'=>'required|string|max:180','instructions'=>'required|string','due_at'=>'nullable|date|after:now','max_score'=>'required|numeric|min:1|max:100']);
        $assignment = $this->assignmentForTeacher($request,(int)$data['teaching_assignment_id']);
        LearningTask::create([...$data,'created_by'=>$request->user()->id,'published_at'=>$request->boolean('publish')?now():null]);
        return back()->with('success','Tugas berhasil disimpan.');
    }

    public function submitTask(Request $request, LearningTask $task)
    {
        $student=$this->student($request); $ids=$this->studentAssignmentIds($student);
        abort_unless($ids->contains($task->teaching_assignment_id) && $task->published_at && (!$task->due_at || now()->lte($task->due_at)),403);
        $data=$request->validate(['answer_text'=>'nullable|string|max:10000','file'=>'nullable|file|max:10240|mimes:pdf,doc,docx,jpg,jpeg,png']);
        if (empty($data['answer_text']) && !$request->hasFile('file')) return back()->withErrors(['answer_text'=>'Isi jawaban atau unggah berkas.']);
        $path=$request->file('file')?->store('elearning/submissions','local');
        $submission=TaskSubmission::firstOrNew(['learning_task_id'=>$task->id,'student_id'=>$student->id]);
        if($submission->file_path && $path) Storage::disk('local')->delete($submission->file_path);
        $submission->fill(['answer_text'=>$data['answer_text']??null,'file_path'=>$path??$submission->file_path,'submitted_at'=>now()])->save();
        return back()->with('success','Tugas berhasil dikumpulkan.');
    }

    public function storeQuestion(Request $request)
    {
        $data=$request->validate(['teaching_assignment_id'=>'required|integer','question_text'=>'required|string','options'=>'required|array|min:2|max:5','options.*'=>'required|string|max:500','correct_option'=>'required|string','points'=>'required|numeric|min:0.1|max:100']);
        $assignment=$this->assignmentForTeacher($request,(int)$data['teaching_assignment_id']);
        abort_unless(array_key_exists($data['correct_option'],$data['options']),422);
        QuestionBank::create([...$data,'created_by'=>$request->user()->id]);
        return back()->with('success','Soal berhasil ditambahkan ke bank soal.');
    }

    public function storeExam(Request $request)
    {
        $data=$request->validate(['teaching_assignment_id'=>'required|integer','title'=>'required|string|max:180','instructions'=>'nullable|string','starts_at'=>'required|date|after:now','ends_at'=>'required|date|after:starts_at','duration_minutes'=>'required|integer|min:1|max:300','question_ids'=>'required|array|min:1','question_ids.*'=>'integer']);
        $assignment=$this->assignmentForTeacher($request,(int)$data['teaching_assignment_id']);
        $questions=QuestionBank::whereIn('id',$data['question_ids'])->where('teaching_assignment_id',$assignment->id)->get();
        abort_unless($questions->count()===count(array_unique($data['question_ids'])),422,'Soal harus berasal dari penugasan yang sama.');
        DB::transaction(function() use($data,$questions,$request,$assignment){
            $exam=CbtExam::create(['teaching_assignment_id'=>$assignment->id,'created_by'=>$request->user()->id,'title'=>$data['title'],'instructions'=>$data['instructions']??null,'starts_at'=>$data['starts_at'],'ends_at'=>$data['ends_at'],'duration_minutes'=>$data['duration_minutes'],'is_published'=>$request->boolean('publish')]);
            foreach($questions as $i=>$question) $exam->questions()->create(['question_bank_id'=>$question->id,'position'=>$i+1]);
        });
        return back()->with('success','Ujian CBT berhasil dibuat.');
    }

    public function startExam(Request $request, CbtExam $exam)
    {
        $student=$this->student($request); $ids=$this->studentAssignmentIds($student);
        abort_unless($ids->contains($exam->teaching_assignment_id) && $exam->is_published && now()->between($exam->starts_at,$exam->ends_at),403);
        $attempt=CbtAttempt::firstOrCreate(['cbt_exam_id'=>$exam->id,'student_id'=>$student->id],['started_at'=>now()]);
        abort_if($attempt->submitted_at,403,'Ujian sudah dikumpulkan.');
        abort_if(now()->gt($attempt->started_at->copy()->addMinutes($exam->duration_minutes)),403,'Waktu ujian telah habis.');
        $exam->load('questions.question');
        return view('elearning.exam',compact('exam','attempt'));
    }

    public function submitExam(Request $request, CbtExam $exam)
    {
        $student=$this->student($request); $attempt=CbtAttempt::where('cbt_exam_id',$exam->id)->where('student_id',$student->id)->firstOrFail();
        abort_if($attempt->submitted_at,403);
        abort_if(now()->gt($attempt->started_at->copy()->addMinutes($exam->duration_minutes)) || now()->gt($exam->ends_at),403,'Waktu ujian telah habis.');
        $data=$request->validate(['answers'=>'nullable|array','answers.*'=>'nullable|string|max:8']);
        $questions=$exam->questions()->with('question')->get(); $score=0;
        DB::transaction(function() use($questions,$data,$attempt,&$score){
            foreach($questions as $item){$q=$item->question;$selected=$data['answers'][$q->id]??null;$correct=$selected!==null && $selected===$q->correct_option;$earned=$correct?(float)$q->points:0;$score+=$earned;CbtAnswer::updateOrCreate(['cbt_attempt_id'=>$attempt->id,'question_bank_id'=>$q->id],['selected_option'=>$selected,'is_correct'=>$correct,'earned_points'=>$earned]);}
            $attempt->update(['score'=>$score,'submitted_at'=>now()]);
        });
        return redirect()->route('elearning.index')->with('success','Ujian dikumpulkan. Nilai otomatis: '.$score);
    }
}
