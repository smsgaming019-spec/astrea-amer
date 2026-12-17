<?php

namespace Tests\Feature\Dashboard;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Media;
use App\Models\Page;
use App\Models\PageVersion;
use App\Models\User;
use App\Services\PageService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Phase 3: page editor — draft, links, uploads, publish, versions, tenant isolation. */
class PageEditorTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->business = Business::factory()->create();
        $this->owner = User::factory()->owner($this->business)->create();
        $this->actingAs($this->owner);
    }

    private function look(array $over = []): array
    {
        return array_replace_recursive([
            'headline_en' => 'Welcome', 'headline_ar' => 'أهلاً', 'intro_en' => 'Hi', 'intro_ar' => null,
            'colors' => ['background' => '#ffffff', 'text' => '#111111', 'accent' => '#d6001c'], 'show_contact' => '1',
        ], $over);
    }

    private function png(int $w = 40, int $h = 40): UploadedFile
    {
        $img = imagecreatetruecolor($w, $h);
        ob_start();
        imagepng($img);
        $bytes = ob_get_clean();

        return UploadedFile::fake()->createWithContent('logo.png', $bytes);
    }

    private function draft(): PageVersion
    {
        return $this->platform(fn () => PageVersion::with('links')->where('business_id', $this->business->id)->where('status', 'draft')->first());
    }

    public function test_draft_is_saved_but_nothing_is_public_until_published(): void
    {
        $this->put(route('dashboard.page.look'), $this->look())->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Welcome', $this->draft()->settings['headline_en']);

        $this->get(route('page.show', $this->business->slug))->assertNotFound();

        $this->post(route('dashboard.page.publish'))->assertRedirect();
        $this->get(route('page.show', $this->business->slug))->assertOk()->assertSee('Welcome');
        $this->assertTrue(AuditLog::where('action', 'page.published')->where('business_id', $this->business->id)->exists());
    }

    public function test_unreadable_colours_are_refused(): void
    {
        $this->put(route('dashboard.page.look'), $this->look(['colors' => ['text' => '#fafafa']]))->assertSessionHasErrors('colors.text');
        $this->put(route('dashboard.page.look'), $this->look(['colors' => ['accent' => '#f4f4f4']]))->assertSessionHasErrors('colors.accent');
        $this->put(route('dashboard.page.look'), $this->look(['colors' => ['text' => 'red']]))->assertSessionHasErrors('colors.text');
    }

    public function test_links_are_validated_ordered_and_empty_rows_skipped(): void
    {
        $this->put(route('dashboard.page.links'), ['links' => [
            ['type' => 'instagram', 'url' => 'https://instagram.com/x', 'label_en' => '', 'label_ar' => '', 'is_visible' => '1'],
            ['type' => 'custom', 'url' => '', 'label_en' => '', 'label_ar' => '', 'is_visible' => '1'],
            ['type' => 'menu', 'url' => 'https://example.com/menu', 'label_en' => 'Our menu', 'label_ar' => '', 'is_visible' => '0'],
        ]])->assertSessionHasNoErrors();

        $links = $this->draft()->links;
        $this->assertSame(['instagram', 'menu'], $links->pluck('type')->all());
        $this->assertFalse((bool) $links[1]->is_visible);

        foreach (['javascript:alert(1)', 'data:text/html,hi', 'not a url'] as $bad) {
            $this->put(route('dashboard.page.links'), ['links' => [['type' => 'custom', 'url' => $bad, 'is_visible' => '1']]])->assertSessionHasErrors('links.0.url');
        }
        $this->put(route('dashboard.page.links'), ['links' => array_fill(0, 13, ['type' => 'custom', 'url' => 'https://a.example', 'is_visible' => '1'])])->assertSessionHasErrors('links');
    }

    public function test_hidden_links_do_not_appear_on_the_public_page(): void
    {
        $this->put(route('dashboard.page.links'), ['links' => [
            ['type' => 'custom', 'url' => 'https://shown.example', 'label_en' => 'Shown', 'is_visible' => '1'],
            ['type' => 'custom', 'url' => 'https://hidden.example', 'label_en' => 'Hidden', 'is_visible' => '0'],
        ]]);
        $this->post(route('dashboard.page.publish'));
        $this->get(route('page.show', $this->business->slug))->assertSee('https://shown.example')->assertDontSee('https://hidden.example');
    }

    public function test_images_are_reencoded_and_served_privately_by_uuid(): void
    {
        $this->post(route('dashboard.page.upload'), ['purpose' => 'logo', 'file' => $this->png(1600, 1600)])->assertSessionHasNoErrors();

        $media = $this->platform(fn () => Media::first());
        $this->assertSame($this->business->id, $media->business_id);
        $this->assertSame('image/webp', $media->mime);
        $this->assertLessThanOrEqual(1024, $media->width);
        Storage::disk('local')->assertExists($media->path);
        $this->assertSame($media->uuid, $this->draft()->settings['logo']);

        $this->get(route('media.show', $media->uuid))->assertOk()->assertHeader('Content-Type', 'image/webp')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('media.show', '00000000-0000-0000-0000-000000000000'))->assertNotFound();
    }

    public function test_svg_and_disguised_files_are_refused(): void
    {
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->post(route('dashboard.page.upload'), ['purpose' => 'logo', 'file' => $svg])->assertSessionHasErrors('file');

        $fake = UploadedFile::fake()->createWithContent('logo.png', '<?php echo "x"; ?>');
        $this->post(route('dashboard.page.upload'), ['purpose' => 'logo', 'file' => $fake])->assertSessionHasErrors('file');

        $this->post(route('dashboard.page.upload'), ['purpose' => 'avatar', 'file' => $this->png()])->assertSessionHasErrors('purpose');
        $this->assertSame(0, $this->platform(fn () => Media::count()));
    }

    public function test_versions_restore_into_draft_without_going_live(): void
    {
        $this->put(route('dashboard.page.look'), $this->look(['headline_en' => 'First']));
        $this->post(route('dashboard.page.publish'));
        $this->put(route('dashboard.page.look'), $this->look(['headline_en' => 'Second']));
        $this->post(route('dashboard.page.publish'));

        $versions = $this->platform(fn () => PageVersion::where('business_id', $this->business->id)->where('status', '!=', 'draft')->orderBy('version_no')->get());
        $this->assertSame(['archived', 'published'], $versions->pluck('status')->all());

        $this->post(route('dashboard.page.restore', $versions[0]->id))->assertRedirect();
        $this->assertSame('First', $this->draft()->settings['headline_en']);
        $this->get(route('page.show', $this->business->slug))->assertSee('Second')->assertDontSee('First');
    }

    public function test_another_business_cannot_touch_this_page_or_its_versions(): void
    {
        $this->post(route('dashboard.page.publish'));
        $version = $this->platform(fn () => PageVersion::where('business_id', $this->business->id)->where('status', 'published')->first());

        $intruder = User::factory()->owner(Business::factory()->create())->create();
        $this->actingAs($intruder)->post(route('dashboard.page.restore', $version->id))->assertNotFound();
        $this->get(route('dashboard.page.edit'))->assertOk()->assertDontSee($this->business->slug);

        $pages = $this->platform(fn () => Page::count());
        $this->assertSame(2, $pages);
    }

    public function test_preview_shows_the_draft_with_a_flag(): void
    {
        $this->put(route('dashboard.page.look'), $this->look(['headline_en' => 'Draft only']));
        $this->get(route('dashboard.page.preview'))->assertOk()->assertSee('Draft only')->assertSee(__('page.public.preview_flag'));
    }
}
