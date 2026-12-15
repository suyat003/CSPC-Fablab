<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CustomDesign;
use App\Models\Product;
use App\Models\User;
use App\Support\ImageUrl;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Uploads on this server or in an S3 bucket (ICTU suggestions #8):
 * the UPLOADS_STORAGE switch, the /files route that passes bucket files
 * through, and `uploads:copy-to-s3`, which fills the bucket before the move.
 */
class UploadsStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploads_stay_on_this_server_unless_switched(): void
    {
        $config = $this->filesystemsConfigWith(null);

        $this->assertSame('local', $config['uploads_storage']);
        $this->assertSame('local', $config['disks']['uploads']['driver']);
        $this->assertSame(storage_path('app/public'), $config['disks']['uploads']['root']);
        $this->assertSame('local', $config['disks']['documents']['driver']);
        $this->assertSame(storage_path('app/private'), $config['disks']['documents']['root']);
    }

    public function test_the_switch_puts_both_disks_in_the_bucket(): void
    {
        $config = $this->filesystemsConfigWith('s3');

        $this->assertSame('s3', $config['uploads_storage']);
        $this->assertSame('s3', $config['disks']['uploads']['driver']);
        $this->assertSame('public', $config['disks']['uploads']['root']);
        $this->assertSame('s3', $config['disks']['documents']['driver']);
        $this->assertSame('private', $config['disks']['documents']['root']);
        $this->assertTrue($config['disks']['uploads']['throw'], 'A bucket that cannot be reached must fail loudly.');

        // The copy command's disks are the bucket either way.
        $local = $this->filesystemsConfigWith(null);
        $this->assertSame('s3', $local['disks']['s3-uploads']['driver']);
        $this->assertSame('private', $local['disks']['s3-documents']['root']);
    }

    public function test_links_follow_the_switch(): void
    {
        $this->assertSame('/storage/products/a.jpg', ImageUrl::path('products/a.jpg'));
        $this->assertSame(asset('storage/products/a.jpg'), ImageUrl::for('products/a.jpg'));

        config(['filesystems.uploads_storage' => 's3']);

        $this->assertSame('/files/products/a.jpg', ImageUrl::path('products/a.jpg'));
        $this->assertSame(asset('files/products/a.jpg'), ImageUrl::for('products/a.jpg'));
        $this->assertSame('/files/designs/prints/7.png', (new CustomDesign(['print_image' => 'designs/prints/7.png']))->print_image_url);

        // Old rows that still hold the image itself pass straight through.
        $this->assertSame('data:image/png;base64,AAA', ImageUrl::for('data:image/png;base64,AAA'));
    }

    public function test_the_files_route_passes_an_upload_through(): void
    {
        Storage::fake('uploads');
        Storage::disk('uploads')->put('products/shirt.png', 'PNGBYTES');

        $response = $this->get('/files/products/shirt.png');

        $response->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame('PNGBYTES', $response->streamedContent());
        $this->assertStringContainsString('max-age=604800', $response->headers->get('Cache-Control'));
        // Outside the web group: no session, so no cookie.
        $this->assertEmpty($response->headers->getCookies());
    }

    public function test_a_design_print_is_checked_again_each_time(): void
    {
        Storage::fake('uploads');
        Storage::disk('uploads')->put('designs/prints/3.png', 'PNGBYTES');

        $response = $this->get('/files/designs/prints/3.png')->assertOk();

        $this->assertStringContainsString('no-cache', $response->headers->get('Cache-Control'));
    }

    public function test_the_files_route_serves_only_images_in_the_upload_folders(): void
    {
        Storage::fake('uploads');
        Storage::disk('uploads')->put('products/note.php', '<?php echo 1;');
        Storage::disk('uploads')->put('secret/a.png', 'PNGBYTES');

        $this->get('/files/products/missing.png')->assertNotFound();
        $this->get('/files/products/note.php')->assertNotFound();
        $this->get('/files/secret/a.png')->assertNotFound();
        $this->get('/files/orders/1/noa.pdf')->assertNotFound();
        $this->get('/files/products/../secret/a.png')->assertNotFound();
    }

    public function test_a_studio_save_survives_a_bucket_that_cannot_be_reached(): void
    {
        Log::spy();
        $failing = \Mockery::mock(Filesystem::class);
        $failing->shouldReceive('put')->andThrow(new \RuntimeException('bucket unreachable'));
        Storage::set('uploads', $failing);

        $customer = User::create([
            'fullname' => 'Customer', 'email' => 'c@example.test', 'password' => 'password',
            'role' => 'customer', 'contact_number' => '09123456789', 'phone_verified' => true,
        ]);
        $category = Category::create(['name' => 'Cat', 'description' => 'x']);
        $product = Product::create([
            'sku' => 'P-1', 'name' => 'Shirt', 'price' => 100, 'stock' => 20, 'unit' => 'pcs',
            'category_id' => $category->category_id, 'status' => 'active', 'low_stock_threshold' => 2,
            'is_customizable' => true, 'print_area_cm2' => 2400,
        ]);
        Sanctum::actingAs($customer);

        $this->postJson(route('customer.customize.save'), [
            'product_id' => $product->product_id,
            'custom_recipe' => json_encode(['base_style' => 't-shirt', 'size' => 'large', 'elements' => []]),
            'custom_snapshot' => 'data:image/png;base64,AAA',
            'custom_print' => $this->yellowPrint(),
            'custom_print_area' => 0.5,
        ])->assertOk()->assertJson(['success' => true]);

        $design = CustomDesign::sole();
        $this->assertNull($design->print_image, 'No path to a print that was never written.');
        $this->assertNotNull($design->ink_coverage, 'The ink is still measured from the print.');
        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message) => str_contains($message, 'its print could not be stored: bucket unreachable'))
            ->once();
    }

    public function test_the_copy_command_reports_a_file_the_bucket_refused(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        config(['filesystems.disks.s3-uploads.bucket' => 'fablab-test']);
        Storage::disk('public')->put('products/a.jpg', 'A');

        $bucket = \Mockery::mock(Filesystem::class);
        $bucket->shouldReceive('size')->andThrow(new \RuntimeException('not there'));
        $bucket->shouldReceive('writeStream')->andReturn(false);
        Storage::set('s3-uploads', $bucket);
        Storage::set('s3-documents', $bucket);

        $this->artisan('uploads:copy-to-s3')
            ->expectsOutputToContain('FAILED products/a.jpg: the bucket did not accept it')
            ->expectsOutputToContain('Copied 0 file(s), 0.0 MB. 0 already in the bucket. 1 failed.')
            ->assertFailed();
    }

    public function test_the_copy_command_fills_the_bucket_and_can_run_again(): void
    {
        foreach (['public', 'local', 's3-uploads', 's3-documents'] as $disk) {
            Storage::fake($disk);
        }
        config(['filesystems.disks.s3-uploads.bucket' => 'fablab-test']);

        Storage::disk('public')->put('products/a.jpg', 'A');
        Storage::disk('public')->put('designs/prints/1.png', 'PRINT');
        Storage::disk('public')->put('products/.gitignore', '*');
        Storage::disk('public')->put('elsewhere/b.jpg', 'B');
        Storage::disk('local')->put('orders/5/noa.pdf', 'NOA');
        Storage::disk('local')->put('livewire-tmp/x.txt', 'X');

        $this->artisan('uploads:copy-to-s3', ['--dry-run' => true])->assertSuccessful();
        Storage::disk('s3-uploads')->assertMissing('products/a.jpg');

        $this->artisan('uploads:copy-to-s3')
            ->expectsOutputToContain('Copied 3 file(s)')
            ->assertSuccessful();

        Storage::disk('s3-uploads')->assertExists('products/a.jpg');
        Storage::disk('s3-uploads')->assertExists('designs/prints/1.png');
        Storage::disk('s3-documents')->assertExists('orders/5/noa.pdf');
        Storage::disk('s3-uploads')->assertMissing('products/.gitignore');
        Storage::disk('s3-uploads')->assertMissing('elsewhere/b.jpg');
        Storage::disk('s3-documents')->assertMissing('livewire-tmp/x.txt');
        $this->assertSame('NOA', Storage::disk('s3-documents')->get('orders/5/noa.pdf'));

        // Again: everything is there already, and a new upload is picked up.
        Storage::disk('public')->put('textures/t.png', 'T');
        $this->artisan('uploads:copy-to-s3')
            ->expectsOutputToContain('Copied 1 file(s), 0.0 MB. 3 already in the bucket. 0 failed.')
            ->assertSuccessful();
        Storage::disk('s3-uploads')->assertExists('textures/t.png');
    }

    public function test_the_copy_command_needs_a_bucket(): void
    {
        config(['filesystems.disks.s3-uploads.bucket' => null]);

        $this->artisan('uploads:copy-to-s3')
            ->expectsOutputToContain('AWS_BUCKET is not set')
            ->assertFailed();
    }

    /**
     * config/filesystems.php as it reads with UPLOADS_STORAGE set to $value
     * ($_SERVER is read before the .env and phpunit.xml values).
     *
     * @return array<string, mixed>
     */
    private function filesystemsConfigWith(?string $value): array
    {
        $before = $_SERVER['UPLOADS_STORAGE'] ?? null;
        $_SERVER['UPLOADS_STORAGE'] = $value ?? 'local';

        try {
            return require config_path('filesystems.php');
        } finally {
            if ($before === null) {
                unset($_SERVER['UPLOADS_STORAGE']);
            } else {
                $_SERVER['UPLOADS_STORAGE'] = $before;
            }
        }
    }

    private function yellowPrint(): string
    {
        $image = imagecreatetruecolor(64, 64);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 0));
        ob_start();
        imagepng($image);
        $bytes = ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,' . base64_encode($bytes);
    }
}
