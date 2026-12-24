<?php

namespace Tests\Unit;

use App\Biodata\FormParser;
use App\Biodata\UnreadableDocument;
use PHPUnit\Framework\TestCase;

/** The layouts are the ones real forms arrive in; every person is made up. */
class FormParserTest extends TestCase
{
    private function parse(string $text): array
    {
        return (new FormParser)->parse($text);
    }

    public function test_a_form_with_one_box_per_illness(): void
    {
        $d = $this->parse("BIO-DATA\n(A)PROFILE OF FDW\nPersonal Information\nName: SITI CONTOH\nDate of birth: 12/3/90\nPlace of birth: KENDAL\nHeight: 155 cm & Weight: 50 kg\nNationality: INDONESIAN\nAddress: JALAN SATU NO. 7\nName of port / airport to be repatriated to: SEMARANG\nContact number in home country: 0812000\nReligion: MUSLIM\nEducation Level: SMA\nNumber of siblings: 3\nMarital status: MARRIED\nNumber of children: 2Age(s) of children (if any): 5, 8\nPhoto Profile\nMedical History/Dietary Restrictions\nAllergies (if any) : DUST\nPast and existing illnesses (including chronic ailments and illnesses requiring medication):\nMental illness☐\nEpilepsy☐\nAsthma☒\nDiabetes☐\nHypertension☐\nTuberculosis☐\nHearth disease☒\nMalaria☐\nOperations☐\nOthers: MIGRAINE\nPhysical disabilities: NONE\nDietary restrictions: NONE\nFood handling preferences: ☒ No pork☐ No beef☒ Others: NO LAMB\nPreference for rest day: 4 rest day(s) per month.\nAny other remarks: CAN DRIVE\n(B)SKILLS OF FDW\nCooking\n(C) HISTORY\nOne family");

        $this->assertSame('SITI CONTOH', $d['name']);
        $this->assertSame('12/3/90', $d['dob']);
        $this->assertNull($d['age']);
        $this->assertSame([155, 50], [$d['height'], $d['weight']]);
        $this->assertSame('JALAN SATU NO. 7', $d['address']);
        $this->assertSame('SMA', $d['education']);
        $this->assertSame('2', $d['children']);
        $this->assertSame([5, 8], $d['children_ages']);
        $this->assertSame(['Asthma', 'Heart disease', 'MIGRAINE'], $d['illnesses']);
        $this->assertSame(['No pork', 'NO LAMB'], $d['food']);
        $this->assertSame(4, $d['rest_days']);
        $this->assertSame('CAN DRIVE', $d['remarks']);
        $this->assertSame('Cooking', $d['sections']['skills']);
    }

    public function test_a_numbered_form_with_yes_and_no_columns(): void
    {
        $d = $this->parse("(A) PROFILE OF FDW\n1. Name: MARIA HALIMBAWA\n2. Date of birth: 3 SEPT 1990 Age: 36 YEARS OLD\n3. Place of birth: ILOILO\n4. Height & weight : 160 cm 58 KG\n5. Nationality: FILIPINO\n6. Residential address in home country: BLOCK 12.\nSAMPLE STREET 45\n7. Name of port / airport to be repatriated to: MANILA\n10. Education level: COLLEGE\n11. Number of siblings: 2 OF 5\n13. Number of children: -\n- Age(s) of children (if any): -\n14. Allergies (if any):NO -\n15. Past and existing illnesses (including chronic ailments and illnesses requiring medication):\nYes No Yes No\ni. Mental illness ☐ ☒ vi. Tuberculosis ☒ ☐\nii. Epilepsy ☐ ☒ vii. Heart disease ☐ ☒\nv. Hypertension ☐ ☒ x. Others:\n16. Physical disabilities: NO\n18. Food handling preferences: ☐ No pork ☐ No beef ☒ Others:\nA3 Others\n19. Preference for rest day: 2 rest day(s) per month.\n20. Any other remarks:\n(B) SKILLS");

        $this->assertSame(['3 SEPT 1990', 36], [$d['dob'], $d['age']]);
        $this->assertSame('BLOCK 12. SAMPLE STREET 45', $d['address']);
        $this->assertSame('2 OF 5', $d['siblings']);
        $this->assertNull($d['children']);
        $this->assertSame([], $d['children_ages']);
        $this->assertSame('NO', $d['allergies']);
        $this->assertSame(['Tuberculosis'], $d['illnesses']);
        $this->assertSame(['Others'], $d['food']);
        $this->assertNull($d['remarks']);
    }

    public function test_a_pdf_that_lost_its_spaces(): void
    {
        $d = $this->parse("(A) PROFILEOFFDW\nName:MANAMUNA\nDateofbirth:21-11-97 Age:29YO\nPlaceofbirth:BAGO\nHeight&weight:152cm,49kg\nNationality:MYANMAR\nAddress:7EXAMPLEROAD\nNameofport/airporttoberepatriatedto:YANGON\nContactnumberinhomecountry:000\nReligion:BUDDHIST\nNumberofchildren:1\nAge(s)ofchildren(ifany):7\nPastandexistingillnesses(includingchronicailments):\nYes No Yes No\ni.Mentalillness ☐ ☒ vi.Tuberculosis ☐ ☒\nPhysicaldisabilities:NO");

        $this->assertSame('MANAMUNA', $d['name']);
        $this->assertSame([152, 49, 29], [$d['height'], $d['weight'], $d['age']]);
        $this->assertSame('YANGON', $d['repatriation_to']);
        $this->assertSame([], $d['illnesses']);
    }

    public function test_illnesses_are_never_guessed_when_the_boxes_are_missing(): void
    {
        $form = "(A)\nName: A\nReligion: B\nNationality: C\nMarital status: D\nPast and existing illnesses:\nYes\nNo\ni. Mental illness %s\nii. Asthma\nPhysical disabilities: NO";

        $this->assertNull($this->parse(sprintf($form, ''))['illnesses']);

        $one = $this->parse(sprintf($form, 'X'));
        $this->assertNull($one['illnesses']);
        $this->assertSame(['Mental illness'], $one['illnesses_unclear']);
    }

    public function test_word_table_cells_keep_their_column(): void
    {
        $d = $this->parse("(A)\nName: A\nReligion: B\nNationality: C\nMarital status: D\nPast and existing illnesses:\n | Yes | No | | Yes | No | \nEpilepsy | | X | Malaria | X | | \nPhysical disabilities: NO");

        $this->assertSame(['Malaria'], $d['illnesses']);
    }

    public function test_another_kind_of_document_is_refused(): void
    {
        $this->expectException(UnreadableDocument::class);
        $this->parse('Invoice number 12. Please pay the total within thirty days. Name: ACME');
    }
}
