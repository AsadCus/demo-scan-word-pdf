@php($sources = ['word' => 'Word', 'sheet' => 'Excel', 'pdf' => 'PDF', 'scan' => 'Scan'])
<x-layout title="Records" :visitor="$visitor">
    <div class="paper">
        <h1>Read a biodata form</h1>
        <form class="upload" method="post" action="{{ route('biodata.store') }}" enctype="multipart/form-data" data-upload data-ocr="{{ asset('build/ocr') }}">
            @csrf
            <input type="hidden" name="ocr_text"><input type="hidden" name="ocr_name">
            <label class="pick">
                <span class="button quiet">Choose a file</span>
                <span data-name>Word, Excel, PDF or a photo, up to 10 MB</span>
                <input type="file" name="file" accept=".docx,.xlsx,.csv,.pdf,.png,.jpg,.jpeg,.webp" required>
            </label>
            <button class="button">Read the file</button>
            <p data-status role="status" @class(['error' => $errors->any()])>{{ $errors->first() }}</p>
        </form>
        <p class="note">No form at hand? Download a made-up one: <a href="{{ asset('samples/biodata-form.docx') }}" download>Word</a>, <a href="{{ asset('samples/biodata-form.pdf') }}" download>PDF</a> or <a href="{{ asset('samples/biodata-scan.pdf') }}" download>scanned PDF</a>. The file itself is not kept. Scans are read on your own device.</p>
    </div>

    <div class="heading">
        <h2>Records</h2>
        @if ($visitor->isGuest) <span class="note">Your uploads are deleted after 24 hours.</span> @endif
    </div>
    <ul class="records">
        @foreach ($records as $record)
            <li><a href="{{ route('biodata.show', $record) }}">
                <strong>{{ $record->data['name'] ?? 'Name not found' }}</strong>
                <span>{{ $record->isSample() ? 'Made-up example' : $record->created_at->format('j M Y, H:i').' UTC' }}</span>
                <span>{{ $sources[$record->source] }}: {{ $record->original_name }}</span>
            </a></li>
        @endforeach
    </ul>
    {{ $records->links('biodata.pages') }}
</x-layout>
