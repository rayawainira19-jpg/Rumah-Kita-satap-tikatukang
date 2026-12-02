<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Models\AdministrativeDocument;
use App\Models\InventoryItem;
use App\Models\LibraryBook;
use App\Models\LibraryLoan;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdministrationController extends Controller
{
    private function canAdmin(Request $request): bool
    {
        return $request->user()->hasRole('super-admin','admin-sekolah','operator');
    }

    public function index(Request $request)
    {
        $query = LibraryBook::query()->when($request->string('q')->trim()->isNotEmpty(), function ($q) use ($request) {
            $term = '%'.$request->string('q')->trim().'%';
            $q->where(fn ($w) => $w->where('title','like',$term)->orWhere('author','like',$term)->orWhere('isbn','like',$term)->orWhere('category','like',$term));
        });
        $books = $query->orderBy('title')->paginate(20)->withQueryString();
        $staff = $this->canAdmin($request) || $request->user()->hasRole('pustakawan');
        return view('administration.index', [
            'books'=>$books,
            'allBooks'=>$staff ? LibraryBook::orderBy('title')->get(['id','title','stock_available']) : collect(),
            'loans'=>$staff ? LibraryLoan::with(['book','student'])->latest()->limit(100)->get() : collect(),
            'students'=>$staff ? Student::where('status','aktif')->orderBy('name')->get(['id','nis','name']) : collect(),
            'inventory'=>$this->canAdmin($request) ? InventoryItem::orderBy('name')->get() : collect(),
            'documents'=>($this->canAdmin($request) || $request->user()->hasRole('kepala-sekolah')) ? AdministrativeDocument::with('uploader')->latest()->get() : collect(),
            'canAdmin'=>$this->canAdmin($request), 'canLibrary'=>$staff,
        ]);
    }

    public function storeBook(Request $request)
    {
        abort_unless($this->canAdmin($request) || $request->user()->hasRole('pustakawan'),403);
        $data=$request->validate(['isbn'=>'nullable|string|max:30|unique:library_books,isbn','title'=>'required|string|max:200','author'=>'nullable|string|max:150','publisher'=>'nullable|string|max:150','category'=>'required|string|max:100','publication_year'=>'nullable|integer|between:1900,2100','stock_total'=>'required|integer|min:0|max:100000']);
        $data['stock_available']=$data['stock_total'];
        LibraryBook::create($data);
        return back()->with('status','Data buku berhasil ditambahkan.');
    }

    public function loanBook(Request $request)
    {
        abort_unless($this->canAdmin($request) || $request->user()->hasRole('pustakawan'),403);
        $data=$request->validate(['book_id'=>'required|integer|exists:library_books,id','student_id'=>'required|integer|exists:students,id','due_at'=>'required|date|after_or_equal:today']);
        DB::transaction(function () use ($data,$request) {
            $book=LibraryBook::whereKey($data['book_id'])->lockForUpdate()->firstOrFail();
            abort_if($book->stock_available<1,422,'Stok buku tidak tersedia.');
            $book->decrement('stock_available');
            LibraryLoan::create(['book_id'=>$book->id,'student_id'=>$data['student_id'],'issued_by'=>$request->user()->id,'loaned_at'=>today(),'due_at'=>$data['due_at'],'status'=>'dipinjam']);
        });
        return back()->with('status','Peminjaman berhasil dicatat.');
    }

    public function returnBook(Request $request, LibraryLoan $loan)
    {
        abort_unless($this->canAdmin($request) || $request->user()->hasRole('pustakawan'),403);
        DB::transaction(function () use ($loan,$request) {
            $locked=LibraryLoan::whereKey($loan->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->returned_at || $locked->status==='dikembalikan',422,'Buku sudah dikembalikan.');
            $book=LibraryBook::whereKey($locked->book_id)->lockForUpdate()->firstOrFail();
            $book->increment('stock_available');
            $locked->update(['returned_at'=>today(),'returned_to'=>$request->user()->id,'status'=>'dikembalikan']);
        });
        return back()->with('status','Pengembalian buku berhasil dicatat.');
    }

    public function storeInventory(Request $request)
    {
        abort_unless($this->canAdmin($request),403);
        $data=$request->validate(['asset_code'=>'required|string|max:50|unique:inventory_items,asset_code','name'=>'required|string|max:180','category'=>'required|string|max:100','location'=>'nullable|string|max:150','quantity'=>'required|integer|min:0|max:1000000','condition'=>['required',Rule::in(['baik','rusak-ringan','rusak-berat','perlu-perbaikan'])],'acquired_at'=>'nullable|date','notes'=>'nullable|string|max:3000']);
        InventoryItem::create($data);
        return back()->with('status','Inventaris berhasil ditambahkan.');
    }

    public function updateInventory(Request $request, InventoryItem $item)
    {
        abort_unless($this->canAdmin($request),403);
        $data=$request->validate(['name'=>'required|string|max:180','category'=>'required|string|max:100','location'=>'nullable|string|max:150','quantity'=>'required|integer|min:0|max:1000000','condition'=>['required',Rule::in(['baik','rusak-ringan','rusak-berat','perlu-perbaikan'])],'notes'=>'nullable|string|max:3000']);
        $item->update($data);
        return back()->with('status','Data inventaris diperbarui.');
    }

    public function storeDocument(Request $request)
    {
        abort_unless($this->canAdmin($request),403);
        $data=$request->validate(['title'=>'required|string|max:180','document_number'=>'nullable|string|max:100','category'=>'required|string|max:80','description'=>'nullable|string|max:3000','access_level'=>['required',Rule::in(['admin','pimpinan'])],'file'=>'required|file|max:20480|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png']);
        $file=$request->file('file'); $path=$file->store('administration/documents','local');
        AdministrativeDocument::create(['uploaded_by'=>$request->user()->id,'title'=>$data['title'],'document_number'=>$data['document_number']??null,'category'=>$data['category'],'description'=>$data['description']??null,'file_path'=>$path,'original_name'=>$file->getClientOriginalName(),'mime_type'=>$file->getMimeType(),'file_size'=>$file->getSize(),'access_level'=>$data['access_level']]);
        return back()->with('status','Dokumen disimpan di penyimpanan privat.');
    }

    public function downloadDocument(Request $request, AdministrativeDocument $document): StreamedResponse
    {
        $allowed=$this->canAdmin($request) || ($request->user()->hasRole('kepala-sekolah') && $document->access_level==='pimpinan');
        abort_unless($allowed,403);
        abort_unless(Storage::disk('local')->exists($document->file_path),404);
        return Storage::disk('local')->download($document->file_path,$document->original_name,['Content-Type'=>$document->mime_type]);
    }
}
