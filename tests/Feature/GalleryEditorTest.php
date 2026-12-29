<?php

namespace Tests\Feature;

use App\Models\GalleryItem;
use App\Models\PortalRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryEditorTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        $role = PortalRole::factory()->create(['permissions' => ['dashboard' => 'full', 'cms' => 'full']]);

        return User::factory()->create(['username' => 'staff', 'role' => $role->id, 'is_active' => true]);
    }

    public function test_an_editor_can_upload_edit_and_replace_a_gallery_image(): void
    {
        $disk = Storage::fake('public');
        $staff = $this->editor();
        $this->actingAs($staff)->post(route('admin.cms.gallery.store'), [
            'title' => 'Garden',
            'category' => 'campus',
            'image' => UploadedFile::fake()->image('garden.jpg'),
            'is_featured' => true,
        ])->assertRedirect(route('admin.cms.index', ['tab' => 'gallery']));

        $photo = GalleryItem::sole();
        $original = $photo->image_path;
        $disk->assertExists($original);
        $this->assertSame($staff->id, $photo->uploaded_by);
        $this->assertTrue($photo->is_featured);

        $url = route('admin.cms.gallery.update', $photo);
        $this->patchJson($url, [
            'title' => "Today's garden",
            'category' => 'event',
            'event_date' => '2026-01-01',
            'caption' => 'Morning visit',
            'image_path' => 'images/other.jpg',
        ])->assertOk()->assertJsonPath('redirect', route('admin.cms.index', ['tab' => 'gallery']));

        $this->assertSame($original, $photo->refresh()->image_path);
        $this->assertFalse($photo->is_featured);
        $this->assertSame('Morning visit', $photo->caption);
        $this->assertSame('2026-01-01', $photo->event_date->toDateString());
        $this->get('/admin/cms?tab=gallery')->assertOk()->assertSee("Today's garden")->assertSee('Edit photo');

        $this->post($url, [
            '_method' => 'PATCH',
            'title' => 'Cropped',
            'category' => 'campus',
            'image' => UploadedFile::fake()->image('crop.png', 240, 240),
        ])->assertRedirect();
        $disk->assertMissing($original)->assertExists($photo->refresh()->image_path);

        $this->delete(route('admin.cms.gallery.destroy', $photo))->assertRedirect();
        $disk->assertMissing($photo->image_path);
        $this->assertModelMissing($photo);
    }

    public function test_invalid_uploads_do_not_replace_the_current_photo(): void
    {
        $disk = Storage::fake('public');
        $photo = GalleryItem::create(['title' => 'Original', 'category' => 'event', 'image_path' => 'gallery/photo.jpg']);
        $disk->put($photo->image_path, 'original');

        $this->actingAs($this->editor())->postJson(route('admin.cms.gallery.store'), [
            'title' => 'Empty', 'category' => 'event',
        ])->assertUnprocessable()->assertJsonValidationErrors('image');

        $this->patchJson(route('admin.cms.gallery.update', $photo), [
            'title' => 'Replacement', 'category' => 'event',
            'image' => UploadedFile::fake()->create('file.txt', 10, 'text/plain'),
        ])->assertUnprocessable()->assertJsonValidationErrors('image');

        $this->assertSame('Original', $photo->refresh()->title);
        $disk->assertExists('gallery/photo.jpg');
        $this->assertDatabaseCount('gallery_items', 1);
    }

    public function test_an_accountant_cannot_change_a_gallery_photo(): void
    {
        $user = User::factory()->create(['username' => 'accounts', 'role' => 'accountant', 'is_active' => true]);
        $photo = GalleryItem::create(['title' => 'Original', 'category' => 'event', 'image_path' => 'images/theme/food-seva.jpg']);

        $this->actingAs($user)->patch(route('admin.cms.gallery.update', $photo), [
            'title' => 'Updated', 'category' => 'campus',
        ])->assertForbidden();

        $this->assertSame('Original', $photo->refresh()->title);
    }
}
