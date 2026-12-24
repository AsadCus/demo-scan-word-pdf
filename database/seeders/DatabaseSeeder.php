<?php

namespace Database\Seeders;

use App\Biodata\FormParser;
use App\Biodata\PhotoStore;
use App\Models\Biodata;
use Illuminate\Database\Seeder;

/** Three made-up people, visible to every visitor. Running it again replaces them. */
class DatabaseSeeder extends Seeder
{
    public function run(FormParser $parser, PhotoStore $photos): void
    {
        Biodata::whereNull('owner')->get()->each->delete();

        $people = [
            ['DEWI CONTOH', '14/02/1994', 32, 'MALANG', 156, 52, 'INDONESIAN', 'JALAN CONTOH NO. 12, MALANG', 'SURABAYA', 'MUSLIM', 'SENIOR HIGH SCHOOL', '2 OF 4', 'MARRIED', '5, 9', 'SEAFOOD', 'Asthma', 'NO PORK', 'No pork', 4, 'CAN SWIM', 'pdf'],
            ['MARIA HALIMBAWA', '03/09/1990', 36, 'ILOILO', 160, 58, 'FILIPINO', '45 SAMPLE STREET, ILOILO', 'MANILA', 'CATHOLIC', 'COLLEGE', '1 OF 3', 'SINGLE', '', 'NONE', '', 'NONE', '', 2, 'HAS A FIRST AID CERTIFICATE', 'word'],
            ['MA NAMUNA', '21/11/1997', 29, 'BAGO', 152, 49, 'MYANMAR', '7 EXAMPLE ROAD, BAGO', 'YANGON', 'BUDDHIST', 'HIGH SCHOOL', '3 OF 5', 'WIDOWED', '7', 'DUST', '', 'NO BEEF', 'No beef', 1, 'SPEAKS BASIC ENGLISH', 'scan'],
        ];

        foreach ($people as $i => [$name, $dob, $age, $born, $cm, $kg, $nation, $address, $port, $religion, $school, $siblings, $marital, $ages, $allergy, $ill, $diet, $food, $rest, $remarks, $source]) {
            $children = $ages === '' ? 0 : substr_count($ages, ',') + 1;
            $boxes = collect(['Mental illness', 'Epilepsy', 'Asthma', 'Diabetes', 'Hypertension', 'Tuberculosis', 'Heart disease', 'Malaria', 'Operations'])
                ->map(fn ($x) => $x.($x === $ill ? ' ☒ ☐' : ' ☐ ☒'))->implode("\n");
            $foods = collect(['No pork', 'No beef'])->map(fn ($x) => ($x === $food ? '☒ ' : '☐ ').$x)->implode(' ');

            $text = <<<TEXT
                (A) PROFILE OF FDW
                1. Name: {$name}
                2. Date of birth: {$dob} Age: {$age}
                3. Place of birth: {$born}
                4. Height & weight: {$cm} cm {$kg} kg
                5. Nationality: {$nation}
                6. Residential address in home country: {$address}
                7. Name of port / airport to be repatriated to: {$port}
                8. Contact number in home country: 0000 0000 0000
                9. Religion: {$religion}
                10. Education level: {$school}
                11. Number of siblings: {$siblings}
                12. Marital status: {$marital}
                13. Number of children: {$children}
                Age(s) of children (if any): {$ages}
                A2 Medical History/Dietary Restrictions
                14. Allergies (if any): {$allergy}
                15. Past and existing illnesses: Yes No
                {$boxes}
                16. Physical disabilities: NONE
                17. Dietary restrictions: {$diet}
                18. Food handling preferences: {$foods}
                A3 Others
                19. Preference for rest day: {$rest} rest day(s) per month.
                20. Any other remarks: {$remarks}
                (B) SKILLS OF FDW
                General housework and cooking: yes, 5 years.
                (C) EMPLOYMENT HISTORY
                Five years with one family in Singapore.
                (D) AVAILABILITY
                Can be interviewed by video conference.
                (E) OTHER REMARKS
                This person does not exist.
                TEXT;

            Biodata::create([
                'source' => $source,
                'original_name' => 'example-'.($i + 1).['pdf' => '.pdf', 'word' => '.docx', 'scan' => '.pdf'][$source],
                'data' => $parser->parse($text),
                'photo_path' => $photos->store(file_get_contents(__DIR__.'/photos/'.($i + 1).'.jpg')),
            ]);
        }
    }
}
