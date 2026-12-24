<?php

namespace Tests\Feature;

use App\Models\Biodata;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;
use ZipArchive;

class BiodataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    private function sample(string $name): UploadedFile
    {
        return new UploadedFile(public_path("samples/{$name}"), $name, null, null, true);
    }

    private function asGuest(string $id = 'one'): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withSession(['guest_id' => $id]);
    }

    public function test_nothing_is_readable_without_a_visit(): void
    {
        $this->seed();
        $id = Biodata::first()->id;

        foreach (['/biodata', "/biodata/{$id}", "/biodata/{$id}/photo"] as $url) {
            $this->get($url)->assertRedirect('/');
        }
        $this->post('/biodata', ['file' => $this->sample('biodata-form.docx')])->assertRedirect('/');
        $this->assertSame(3, Biodata::count());
        $this->get('/demo/list')->assertNotFound();
        $this->get('/phpinfo')->assertNotFound();
    }

    public function test_a_word_file_is_read(): void
    {
        $this->asGuest()->post('/biodata', ['file' => $this->sample('biodata-form.docx')])->assertSessionHasNoErrors();
        $record = Biodata::sole();

        $this->assertSampleWasRead($record);
        $this->assertSame(['skills', 'employment', 'availability', 'other_remarks'], array_keys($record->data['sections']));
        Storage::disk('local')->assertExists($record->photo_path);
        $this->get("/biodata/{$record->id}")->assertOk()->assertSee('DEWI CONTOH')->assertSee('Asthma');
        $this->get("/biodata/{$record->id}/photo")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_a_pdf_file_is_read(): void
    {
        $this->asGuest()->post('/biodata', ['file' => $this->sample('biodata-form.pdf')])->assertSessionHasNoErrors();
        $this->assertSampleWasRead(Biodata::sole());
    }

    public function test_an_excel_file_is_read(): void
    {
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray([
            ['(A) PROFILE OF FDW'], ['Name:', 'DEWI CONTOH'], ['Date of birth:', '14/02/1994', 'Age:', 32],
            ['Height & weight:', '156 cm', '52 kg'], ['Nationality:', 'INDONESIAN'], ['Religion:', 'MUSLIM'],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'x').'.xlsx';
        (new Xlsx($book))->save($path);

        $this->asGuest()->post('/biodata', ['file' => new UploadedFile($path, 'a.xlsx', null, null, true)])->assertSessionHasNoErrors();
        $this->assertSame(['DEWI CONTOH', 156, 52, 'MUSLIM'], array_values(array_intersect_key(Biodata::sole()->data, array_flip(['name', 'height', 'weight', 'religion']))));
    }

    public function test_text_from_a_scan_is_read_and_shown_as_text(): void
    {
        $text = "(A)\nName: <script>alert(1)</script>\nNationality: C\nReligion: B\nMarital status: D";
        $this->asGuest()->post('/biodata', ['ocr_text' => $text, 'ocr_name' => 'scan.pdf']);

        $this->get('/biodata/'.Biodata::sole()->id)->assertOk()->assertDontSee('<script>alert(1)', false)->assertSee('<script>alert(1)');
    }

    public function test_bad_files_get_a_clear_message(): void
    {
        $this->asGuest();
        $bomb = tempnam(sys_get_temp_dir(), 'b').'.docx';
        copy(public_path('samples/biodata-form.docx'), $bomb);
        $zip = new ZipArchive;
        $zip->open($bomb);
        $zip->addFromString('word/big.xml', str_repeat('0', 61 * 1024 * 1024));
        $zip->close();

        $files = [
            UploadedFile::fake()->create('a.php', 1, 'text/x-php'),
            UploadedFile::fake()->create('big.pdf', 10241, 'application/pdf'),
            UploadedFile::fake()->createWithContent('broken.pdf', "%PDF-1.4\nbroken"),
            $this->sample('biodata-scan.pdf'),
            new UploadedFile($bomb, 'bomb.docx', null, null, true),
        ];
        foreach ($files as $file) {
            $this->post('/biodata', ['file' => $file])->assertSessionHasErrors('file');
        }
        $this->post('/biodata')->assertSessionHasErrors('file');
        $this->assertSame(0, Biodata::count());
    }

    public function test_visitors_and_the_admin_only_see_their_own_uploads(): void
    {
        $this->seed();
        $this->asGuest('one')->post('/biodata', ['file' => $this->sample('biodata-form.docx')]);
        $record = Biodata::whereNotNull('owner')->sole();
        $url = "/biodata/{$record->id}";
        $this->get('/biodata')->assertSee($url)->assertSee('MARIA HALIMBAWA');

        $this->asGuest('two')->get('/biodata')->assertDontSee($url);
        foreach ([$url, "{$url}/photo"] as $page) {
            $this->get($page)->assertNotFound();
        }
        $this->delete($url)->assertNotFound();

        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->assertNotNull($record->fresh());
    }

    public function test_examples_cannot_be_deleted(): void
    {
        $this->seed();
        $this->asGuest()->delete('/biodata/'.Biodata::first()->id)->assertForbidden();
    }

    public function test_guest_uploads_expire_with_their_photo_and_admin_uploads_stay(): void
    {
        $this->asGuest()->post('/biodata', ['file' => $this->sample('biodata-form.docx')]);
        $guest = Biodata::sole();
        $this->actingAs(User::factory()->create())->post('/biodata', ['file' => $this->sample('biodata-form.docx')]);

        $this->travel(25)->hours();
        $this->asGuest()->get("/biodata/{$guest->id}")->assertNotFound();
        $this->artisan('biodata:prune')->assertSuccessful();

        $this->assertStringStartsWith('user:', Biodata::sole()->owner);
        Storage::disk('local')->assertMissing($guest->photo_path);
    }

    public function test_leaving_deletes_the_uploads_of_a_guest(): void
    {
        $this->asGuest()->post('/biodata', ['file' => $this->sample('biodata-form.docx')]);
        $photo = Biodata::sole()->photo_path;
        $this->post('/leave')->assertRedirect('/');

        $this->assertSame(0, Biodata::count());
        Storage::disk('local')->assertMissing($photo);
    }

    public function test_answers_are_encrypted_in_the_database(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertStringNotContainsString('DEWI', DB::table('biodata')->get()->toJson());
    }

    public function test_a_guest_can_keep_twenty_files(): void
    {
        $row = ['owner' => 'guest:one', 'source' => 'word', 'original_name' => 'a', 'data' => ['name' => 'A']];
        for ($i = 0; $i < 20; $i++) {
            Biodata::create($row);
        }
        $this->asGuest()->post('/biodata', ['file' => $this->sample('biodata-form.docx')])->assertSessionHasErrors('file');
    }

    private function assertSampleWasRead(Biodata $record): void
    {
        $expected = [
            'name' => 'DEWI CONTOH', 'dob' => '14/02/1994', 'age' => 32, 'birth_place' => 'MALANG', 'height' => 156, 'weight' => 52,
            'nationality' => 'INDONESIAN', 'address' => 'JALAN CONTOH NO. 12, MALANG', 'repatriation_to' => 'SURABAYA',
            'contact_number' => '0000 0000 0000', 'religion' => 'MUSLIM', 'education' => 'SENIOR HIGH SCHOOL', 'siblings' => '2 OF 4',
            'marital_status' => 'MARRIED', 'children' => '2', 'children_ages' => [5, 9], 'allergies' => 'SEAFOOD', 'illnesses' => ['Asthma'],
            'illnesses_unclear' => [], 'disabilities' => 'NONE', 'diet' => 'NO PORK', 'food' => ['No pork'], 'rest_days' => 4, 'remarks' => 'CAN SWIM',
        ];
        $this->assertSame($expected, array_intersect_key($record->data, $expected));
    }
}
