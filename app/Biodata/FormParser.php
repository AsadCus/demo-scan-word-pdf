<?php

namespace App\Biodata;

/**
 * Finds the answers in the text of a domestic worker biodata form.
 *
 * The questions always come in the same order, so each answer is the text between its own
 * question and the next one that is found. Spaces inside a question are optional, because
 * some PDF files lose them.
 */
class FormParser
{
    /** key => [question number on the form, pattern]. In the order of the form. */
    private const QUESTIONS = [
        'name' => [1, 'Name\s*:'],
        'dob' => [2, 'Date of birth\s*:?'],
        'age' => [null, '\bAge\s*:'],
        'birth_place' => [3, 'Place of birth\s*:?'],
        'size' => [4, 'Height(?: & weight)?\s*:?'],
        'nationality' => [5, 'Nationality\s*:?'],
        'address' => [6, '(?:Residential )?address(?: in home country)?\s*:'],
        'repatriation_to' => [7, 'Name of port ?/ ?airport(?: to be repatriated to)?\s*:?'],
        'contact_number' => [8, 'Contact number(?: in home country)?\s*:?'],
        'religion' => [9, 'Religion\s*:?'],
        'education' => [10, 'Education(?: level)?\s*:?'],
        'siblings' => [11, 'Number of siblings\s*:?'],
        'marital_status' => [12, 'Marital status\s*:?'],
        'children' => [13, 'Number of children\s*:?'],
        'children_ages' => [null, 'Age ?\(s\) of children(?: \(if any\))?\s*:?'],
        '_photo' => [null, 'Photo Profile'],
        '_medical' => [null, '(?:A2 )?Medical History'],
        'allergies' => [14, 'Allergies(?: \(if any\))?\s*:?'],
        'illnesses' => [15, 'Past and existing illnesses(?: \([^)]*\))?\s*:?'],
        'disabilities' => [16, 'Physical disabilities\s*:?'],
        'diet' => [17, 'Dietary restrictions\s*:?'],
        'food' => [18, 'Food handling preferences\s*:?'],
        '_others' => [null, 'A3 Others'],
        'rest_days' => [19, 'Preference for rest day\s*:?'],
        'remarks' => [20, 'Any other remarks\s*:?'],
        '_skills' => [null, '\(B\)'],
    ];

    private const ILLNESSES = [
        'Mental illness', 'Epilepsy', 'Asthma', 'Diabetes', 'Hypertension',
        'Tuberculosis', 'Heart disease', 'Malaria', 'Operations',
    ];

    private const TICKED = '[☒☑]|(?<![A-Za-z])[xX](?![A-Za-z])';

    /** @return array<string, mixed> */
    public function parse(string $raw): array
    {
        $text = $this->normalize($raw);
        $answers = $this->answers($text);

        if (count(array_filter($answers, fn ($a) => $a !== '')) < 4) {
            throw new UnreadableDocument('This does not look like a domestic worker biodata form: its questions were not found.');
        }

        $clean = fn (string $key) => $this->clean($answers[$key] ?? '');
        [$height, $weight] = $this->size($answers['size'] ?? '');
        [$illnesses, $unclear] = $this->illnesses($answers['illnesses'] ?? '');

        return [
            'name' => $clean('name'),
            'dob' => $clean('dob'),
            'age' => $this->number($answers['age'] ?? ''),
            'birth_place' => $clean('birth_place'),
            'height' => $height,
            'weight' => $weight,
            'nationality' => $clean('nationality'),
            'address' => $clean('address'),
            'repatriation_to' => $clean('repatriation_to'),
            'contact_number' => $clean('contact_number'),
            'religion' => $clean('religion'),
            'education' => $clean('education'),
            'siblings' => $clean('siblings'),
            'marital_status' => $clean('marital_status'),
            'children' => $clean('children'),
            'children_ages' => array_map('intval', $this->numbers($answers['children_ages'] ?? '')),
            'allergies' => $clean('allergies'),
            'illnesses' => $illnesses,
            'illnesses_unclear' => $unclear,
            'disabilities' => $clean('disabilities'),
            'diet' => $clean('diet'),
            'food' => $this->food($answers['food'] ?? ''),
            'rest_days' => $this->number($answers['rest_days'] ?? ''),
            'remarks' => $clean('remarks'),
            'sections' => $this->sections($text),
        ];
    }

    private function normalize(string $text): string
    {
        $text = mb_scrub($text, 'UTF-8');
        // Tick boxes from Word's symbol fonts, and invisible characters.
        $text = strtr($text, [
            "\u{F0A8}" => '☐', "\u{F06F}" => '☐', "\u{F071}" => '☐', "\u{F072}" => '☐', '□' => '☐',
            "\u{F0FD}" => '☒', "\u{F078}" => '☒', "\u{F054}" => '☒', "\u{F0FE}" => '☑', "\u{F052}" => '☑', "\u{F0FC}" => '☑', '✓' => '☑', '✔' => '☑',
            "\u{A0}" => ' ', "\u{200B}" => '', "\u{FEFF}" => '', "\r\n" => "\n", "\r" => "\n", '：' => ':',
        ]);
        $text = preg_replace('/^\s*A-\d+\s*$/m', '', $text); // page numbers
        $text = preg_replace('/[^\S\n]+/u', ' ', $text);

        return trim(preg_replace('/ ?\n\s*/u', "\n", $text));
    }

    /** @return array<string, string> */
    private function answers(string $text): array
    {
        $found = [];
        $cursor = 0;
        if (preg_match('/\(A\)/', $text, $m, PREG_OFFSET_CAPTURE)) {
            $cursor = $m[0][1];
        }

        foreach (self::QUESTIONS as $key => [$number, $pattern]) {
            $pattern = '~'.str_replace(' ', '\s*', $pattern).'~iu';
            if (preg_match($pattern, $text, $m, PREG_OFFSET_CAPTURE, $cursor)) {
                $found[$key] = ['start' => $m[0][1], 'end' => $m[0][1] + strlen($m[0][0]), 'number' => $number];
                $cursor = $found[$key]['end'];
            }
        }

        $answers = [];
        $keys = array_keys($found);
        foreach ($keys as $i => $key) {
            $next = $found[$keys[$i + 1] ?? ''] ?? null;
            $answer = substr($text, $found[$key]['end'], ($next['start'] ?? strlen($text)) - $found[$key]['end']);
            if ($next && $next['number']) {
                $answer = preg_replace('/(?<!\d)'.$next['number'].'\s*\.\s*$/', '', $answer);
            }
            if (! str_starts_with($key, '_')) {
                $answers[$key] = trim($answer);
            }
        }

        // The last answer has no next question to stop at.
        if ($keys && ($last = end($keys)) !== '_skills' && isset($answers[$last])) {
            $answers[$last] = strtok($answers[$last], "\n") ?: '';
        }

        return $answers;
    }

    private function clean(string $answer): ?string
    {
        $answer = preg_replace('/\bA[123]\s*$/', '', $answer);
        $answer = trim(preg_replace('/[\s|]+/u', ' ', $answer), " :-–_.,\t");

        return $answer === '' ? null : mb_substr($answer, 0, 500);
    }

    /** @return list<string> */
    private function numbers(string $answer): array
    {
        preg_match_all('/\d{1,3}/', $answer, $m);

        return $m[0];
    }

    private function number(string $answer): ?int
    {
        $numbers = $this->numbers($answer);

        return $numbers ? (int) $numbers[0] : null;
    }

    /** @return array{?int, ?int} height in cm and weight in kg */
    private function size(string $answer): array
    {
        $height = preg_match('/(\d{2,3})(?:[.,]\d+)?\s*cm/i', $answer, $h) ? (int) $h[1] : null;
        $weight = preg_match('/(\d{2,3})(?:[.,]\d+)?\s*kg/i', $answer, $w) ? (int) $w[1] : null;
        $numbers = $this->numbers($answer);

        return [$height ?? (isset($numbers[0]) ? (int) $numbers[0] : null), $weight ?? (isset($numbers[1]) ? (int) $numbers[1] : null)];
    }

    /**
     * Reads the yes and no columns. A single cross without its column cannot be trusted, so that
     * illness is reported as unclear instead of guessed.
     *
     * @return array{?list<string>, list<string>} illnesses ticked "yes" (null when no box could be read), and unclear ones
     */
    private function illnesses(string $answer): array
    {
        $twoColumns = (bool) preg_match('/Yes[\s|]*No/i', $answer);
        $yes = $unclear = [];
        $read = false;

        foreach (self::ILLNESSES as $illness) {
            $name = str_replace([' ', 'Heart'], ['\s*', 'Hearth?'], $illness);
            if (! preg_match('~'.$name.'((?:[\s|]|☐|'.self::TICKED.')*)~iu', $answer, $m)) {
                continue;
            }

            if (str_contains($m[1], '|')) {
                $cells = array_map('trim', explode('|', $m[1]));
                $marks = [$this->isTicked($cells[1] ?? ''), $this->isTicked($cells[2] ?? '')];
                if ($marks[0] || $marks[1] || str_contains($m[1], '☐')) {
                    $read = true;
                    if ($marks[0]) {
                        $yes[] = $illness;
                    }
                }

                continue;
            }

            preg_match_all('~☐|'.self::TICKED.'~u', $m[1], $marks);
            $marks = $marks[0];
            if ($twoColumns && count($marks) === 1) {
                $unclear[] = $illness;
            } elseif ($marks) {
                $read = true;
                if ($this->isTicked($marks[0])) {
                    $yes[] = $illness;
                }
            }
        }

        $other = preg_match('/Others\s*:(.*)$/isu', $answer, $m) ? $this->clean(preg_replace('~[☐☒☑]~u', '', $m[1])) : null;
        if ($other && ! preg_match('/^(no|nil|none|n\/?a|x|yes no)$/i', $other)) {
            $yes[] = $other;
            $read = true;
        }

        return [$read ? $yes : null, $unclear];
    }

    /** @return list<string>|null null when no box could be read */
    private function food(string $answer): ?array
    {
        $box = '☐|'.self::TICKED;
        $options = ['No pork', 'No beef', 'Others'];
        preg_match_all("~{$box}~u", $answer, $all);

        $beside = preg_match("~(?:{$box})[\\s|]*(?:No\\s*pork|No\\s*beef|Others)~iu", $answer);
        if (! $beside && count($all[0]) !== 3) {
            return null;
        }

        $chosen = [];
        foreach ($options as $i => $option) {
            if ($beside) {
                $pattern = "~({$box})[\\s|]*".str_replace(' ', '\s*', $option).'\s*:?([^☐☒☑|]*)~iu';
                [$mark, $rest] = preg_match($pattern, $answer, $m) ? [$m[1], $this->clean($m[2])] : ['', null];
            } else {
                [$mark, $rest] = [$all[0][$i], null]; // Some PDF files list the three boxes after the three options.
            }

            if ($this->isTicked($mark)) {
                $chosen[] = $option === 'Others' ? ($rest ?? 'Others') : $option;
            }
        }

        return $chosen;
    }

    private function isTicked(string $mark): bool
    {
        return (bool) preg_match('~'.self::TICKED.'~u', $mark);
    }

    /** @return array<string, string> the long parts of the form, kept as text */
    private function sections(string $text): array
    {
        $sections = [];
        foreach (['skills' => ['B', 'C'], 'employment' => ['C', 'D'], 'availability' => ['D', 'E'], 'other_remarks' => ['E', null]] as $key => [$from, $to]) {
            $end = $to ? "\\({$to}\\)" : 'FDW Name|I have gone|$';
            if (preg_match("/\\({$from}\\)(.*?)(?:{$end})/s", $text, $m) && ($body = trim(preg_replace('/^\s*(?:SKILLS|EMPLOYMENT|AVAILABILITY|OTHER REMARKS)[^\n]*/i', '', $m[1]))) !== '') {
                $sections[$key] = mb_substr($body, 0, 6000);
            }
        }

        return $sections;
    }
}
