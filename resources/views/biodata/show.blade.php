@php
    $d = $record->data;
    $join = fn (?array $list, string $none) => $list === null ? null : ($list ? implode(', ', $list) : $none);
    $groups = [
        'Personal information' => [
            'Date of birth' => $d['dob'], 'Age' => $d['age'], 'Place of birth' => $d['birth_place'],
            'Height' => $d['height'] ? $d['height'].' cm' : null, 'Weight' => $d['weight'] ? $d['weight'].' kg' : null,
            'Nationality' => $d['nationality'], 'Address' => $d['address'], 'Returns to' => $d['repatriation_to'],
            'Contact number' => $d['contact_number'], 'Religion' => $d['religion'], 'Education' => $d['education'],
            'Siblings' => $d['siblings'], 'Marital status' => $d['marital_status'], 'Children' => $d['children'],
            'Ages of children' => $join($d['children_ages'] ?: null, ''),
        ],
        'Health and food' => [
            'Allergies' => $d['allergies'], 'Illnesses' => $join($d['illnesses'], $d['illnesses_unclear'] ? 'None ticked clearly' : 'None ticked'),
            ...($d['illnesses_unclear'] ? ['Unclear, check the form' => implode(', ', $d['illnesses_unclear'])] : []),
            'Physical disabilities' => $d['disabilities'], 'Dietary restrictions' => $d['diet'],
            'Food handling' => $join($d['food'], 'None ticked'),
        ],
        'Other' => ['Rest days per month' => $d['rest_days'], 'Remarks' => $d['remarks']],
    ];
    $sections = ['skills' => 'Skills', 'employment' => 'Employment history', 'availability' => 'Availability for interview', 'other_remarks' => 'Other remarks'];
@endphp
<x-layout :title="$d['name'] ?? 'Record'" :visitor="$visitor">
    <p><a href="{{ route('biodata.index') }}">All records</a></p>
    <div class="paper record">
        <div class="photo">
            @if ($record->photo_path)
                <img src="{{ route('biodata.photo', $record) }}" alt="Photo from the form">
            @else
                <p class="nophoto">No photo taken from this file</p>
            @endif
        </div>
        <div>
            <h1>{{ $d['name'] ?? 'Name not found' }}</h1>
            <p class="note">{{ $record->isSample() ? 'A made-up example.' : 'Read from '.$record->original_name.'.' }} Check important answers against the original form.</p>
            @foreach ($groups as $heading => $fields)
                <section>
                    <h2>{{ $heading }}</h2>
                    <dl class="fields">
                        @foreach ($fields as $label => $value)
                            <div><dt>{{ $label }}</dt><dd @class(['empty' => $value === null])>{{ $value ?? (in_array($label, ['Illnesses', 'Food handling']) ? 'Tick boxes not readable, check the form' : 'Not found') }}</dd></div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
            @if ($d['sections'])
                <section>
                    <h2>Full text of the other parts</h2>
                    @foreach ($d['sections'] as $key => $text)
                        <details><summary>{{ $sections[$key] }}</summary><p>{{ $text }}</p></details>
                    @endforeach
                </section>
            @endif
            @unless ($record->isSample())
                <form class="foot" method="post" action="{{ route('biodata.destroy', $record) }}">
                    @csrf @method('delete')
                    @if ($record->expires_at) <span class="note">Deleted automatically on {{ $record->expires_at->format('j M Y, H:i') }} UTC.</span> @endif
                    <button class="button danger small">Delete this record</button>
                </form>
            @endunless
        </div>
    </div>
</x-layout>
