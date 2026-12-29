<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Page;
use App\Models\PortalRole;
use App\Models\User;
use App\Support\HomeContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomeContentTest extends TestCase
{
    use RefreshDatabase;

    private function homePage(): Page
    {
        return Page::create([
            'slug' => 'home', 'title' => 'Home', 'body' => 'Trust history', 'is_published' => true,
            'extra_data' => ['stats' => ['example']],
        ]);
    }

    private function user(string $role = 'staff'): User
    {
        $username = $role;
        if ($role === 'staff') {
            $role = PortalRole::factory()->create([
                'permissions' => ['dashboard' => 'full', 'cms' => 'full'],
            ])->id;
        }

        return User::factory()->create(['username' => $username, 'role' => $role, 'is_active' => true]);
    }

    public function test_staff_can_edit_home_photos_text_and_links_and_restore_the_default_image(): void
    {
        $disk = Storage::fake('public');
        $page = $this->homePage();
        $staff = $this->user();
        $url = route('admin.cms.home.update', 'hero');

        $this->actingAs($staff)->get('/admin/cms?tab=home')->assertOk()
            ->assertSee('Change or crop image')->assertSee('A HOME FILLED WITH');
        $this->post($url, [
            '_method' => 'PATCH',
            'heading_line_1' => 'Welcome <strong>home</strong>',
            'button_url' => '/gallery',
            'background_image' => UploadedFile::fake()->image('photo.jpg'),
        ])->assertOk();

        $path = $page->refresh()->extra_data['sections']['hero']['background_image'];
        $this->assertStringStartsWith('storage/home/', $path);
        $disk->assertExists(substr($path, 8));
        $this->assertSame($staff->id, $page->updated_by);
        $this->assertSame(['example'], $page->extra_data['stats']);

        $this->patchJson(route('admin.cms.home.update', 'slide_4'), [
            'title' => 'New slide', 'cta_url' => 'https://example.org/help',
        ])->assertOk();

        $this->get('/')->assertOk()->assertSee('New slide')->assertSee('https://example.org/help')
            ->assertSee('Welcome <strong>home</strong>')->assertDontSee('<strong>home</strong>', false)
            ->assertSee(asset($path))->assertSee('Trust history');

        $this->patchJson($url, ['restore_background_image' => true])->assertOk();
        $disk->assertMissing(substr($path, 8));
        $this->get('/')->assertOk()->assertSee('images/theme/hero-kanivu.jpg')->assertSee('Welcome <strong>home</strong>');
    }

    public function test_all_home_sections_accept_their_form_defaults_and_render_on_the_public_site(): void
    {
        $this->homePage();
        $this->actingAs($this->user('admin'));
        foreach (HomeContent::SECTIONS as $id => $section) {
            $fields = array_filter($section['fields'], fn (string $field): bool => ! str_ends_with($field, '_image'), ARRAY_FILTER_USE_KEY);
            $this->patchJson(route('admin.cms.home.update', $id), $fields)->assertOk();
        }

        $this->patchJson(route('admin.cms.home.update', 'footer'), ['email' => 'team@example.org'])->assertOk();
        $this->get('/')->assertOk()->assertSee('team@example.org')->assertSee('Daily Annadanam')->assertSee('45,000+');
        $this->post('/logout')->assertRedirect();
        $this->get('/login')->assertOk()->assertSee('team@example.org');
    }

    public function test_unsafe_links_invalid_images_and_unauthorized_changes_do_not_modify_the_home_page(): void
    {
        $page = $this->homePage();
        $url = route('admin.cms.home.update', 'hero');
        $this->actingAs($this->user('caretaker'))->patchJson($url, ['button' => 'Denied'])->assertForbidden();
        $this->actingAs($this->user())->patchJson($url, [
            'button_url' => 'javascript:alert(1)', 'background_image' => '/private.txt',
        ])->assertUnprocessable()->assertJsonValidationErrors(['button_url', 'background_image']);
        $this->patchJson($url, ['button_url' => '//other.example.org'])->assertUnprocessable();
        $this->patchJson(route('admin.cms.home.update', 'unknown'), ['text' => 'No'])->assertNotFound();

        $this->assertSame(['stats' => ['example']], $page->refresh()->extra_data);
    }

    public function test_editing_an_announcement_updates_the_news_without_creating_a_duplicate(): void
    {
        $this->homePage();
        $news = Announcement::create([
            'title' => 'Old news', 'summary' => 'Original summary', 'published_at' => today(), 'is_active' => true,
        ]);

        $this->actingAs($this->user())->patch(route('admin.cms.announcements.update', $news), [
            'title' => 'Updated news', 'summary' => 'Corrected summary', 'published_at' => today()->toDateString(),
        ])->assertRedirect(route('admin.cms.index', ['tab' => 'announcements']));

        $this->assertDatabaseCount('announcements', 1);
        $this->get('/')->assertOk()->assertSee('Updated news')->assertDontSee('Old news')->assertSee('Corrected summary');
    }
}
