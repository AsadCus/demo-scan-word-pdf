<?php

namespace App\Http\Controllers;

use App\Biodata\DocumentReader;
use App\Biodata\FormParser;
use App\Biodata\PhotoStore;
use App\Biodata\UnreadableDocument;
use App\Models\Biodata;
use App\Support\Visitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BiodataController extends Controller
{
    private const GUEST_HOURS = 24;

    private const GUEST_LIMIT = 20;

    public function index(Request $request): View
    {
        $visitor = $this->visitor($request);

        return view('biodata.index', [
            'visitor' => $visitor,
            'records' => Biodata::visibleTo($visitor)->orderByRaw('owner is null')->latest()->orderBy('id')->simplePaginate(20),
        ]);
    }

    public function store(Request $request, DocumentReader $reader, FormParser $parser, PhotoStore $photos): RedirectResponse
    {
        $visitor = $this->visitor($request);

        // Scans are read in the browser, which sends the recognised text instead of the file.
        $request->validate([
            'file' => 'required_without:ocr_text|file|max:10240|mimes:docx,xlsx,csv,txt,pdf',
            'ocr_text' => 'nullable|string|max:200000',
            'ocr_name' => 'nullable|string|max:200',
        ], ['file.mimes' => 'Choose a Word (.docx), Excel (.xlsx, .csv) or PDF file.', 'file.max' => 'The file may be at most 10 MB.', 'file.required_without' => 'Choose a file first.']);

        if ($visitor->isGuest && Biodata::where('owner', $visitor->owner)->count() >= self::GUEST_LIMIT) {
            throw ValidationException::withMessages(['file' => 'The demo keeps up to '.self::GUEST_LIMIT.' files per visitor. Delete one first.']);
        }

        try {
            if ($request->filled('ocr_text')) {
                [$text, $photo, $source, $name] = [$request->string('ocr_text')->value(), null, 'scan', $request->input('ocr_name') ?: 'Scan'];
            } else {
                $file = $request->file('file');
                $document = $reader->read($file->getPathname(), $file->extension());
                [$text, $photo, $source, $name] = [$document->text, $document->photo, $document->source, $file->getClientOriginalName()];
            }

            $data = $parser->parse($text);
        } catch (UnreadableDocument $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        $biodata = Biodata::create([
            'owner' => $visitor->owner,
            'source' => $source,
            'original_name' => mb_substr($name, 0, 200),
            'data' => $data,
            'photo_path' => $photo ? $photos->store($photo) : null,
            'expires_at' => $visitor->isGuest ? now()->addHours(self::GUEST_HOURS) : null,
        ]);

        return redirect()->route('biodata.show', $biodata);
    }

    public function show(Request $request, string $id): View
    {
        return view('biodata.show', ['visitor' => $this->visitor($request), 'record' => $this->find($request, $id)]);
    }

    public function photo(Request $request, string $id): StreamedResponse
    {
        $record = $this->find($request, $id);
        abort_unless($record->photo_path && Storage::disk('local')->exists($record->photo_path), 404);

        return Storage::disk('local')->response($record->photo_path, 'photo.jpg', ['Content-Type' => 'image/jpeg']);
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $record = $this->find($request, $id);
        abort_if($record->isSample(), 403);
        $record->delete();

        return redirect()->route('biodata.index')->with('status', 'The record is deleted.');
    }

    private function visitor(Request $request): Visitor
    {
        return $request->attributes->get('visitor');
    }

    /** Someone else's record looks the same as one that does not exist. */
    private function find(Request $request, string $id): Biodata
    {
        return Biodata::visibleTo($this->visitor($request))->findOrFail($id);
    }
}
