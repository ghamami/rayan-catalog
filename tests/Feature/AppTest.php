<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PriceBatch;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function admin(): static
    {
        return $this->actingAs(User::create(['name' => 'm', 'email' => 'm@x.test', 'password' => 'secret-pass']));
    }

    private function product(array $extra = []): Product
    {
        return Product::create($extra + ['name' => 'چای', 'price' => 100000, 'unit' => 'بسته', 'sort_order' => 1]);
    }

    private function invoice(array $extra = [], int $price = 100000, int $qty = 1): Invoice
    {
        $this->post('/admin/invoices', $extra + [
            'customer_name' => 'علی', 'invoice_date' => '۱۴۰۵/۰۹/۰۱',
            'items' => [['description' => 'چای', 'quantity' => $qty, 'unit_price' => number_format($price)]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        return Invoice::latest('id')->first();
    }

    public function test_admin_area_requires_login_and_old_api_is_gone(): void
    {
        foreach (['/admin', '/admin/products', '/admin/invoices', '/admin/customers', '/admin/settings'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->get('/api/invoices')->assertNotFound();
        $this->post('/admin/products', ['name' => 'x', 'price' => 1])->assertRedirect('/login');
    }

    public function test_login_is_throttled(): void
    {
        User::create(['name' => 'm', 'email' => 'm@x.test', 'password' => 'secret-pass']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'm@x.test', 'password' => 'wrong']);
        }
        $this->post('/login', ['email' => 'm@x.test', 'password' => 'secret-pass'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_setup_is_hidden_without_key_and_creates_admin_with_it(): void
    {
        $this->get('/setup')->assertNotFound();
        config(['app.setup_key' => 'a-very-long-setup-key']);
        $data = ['name' => 'م', 'email' => 'a@x.test', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass'];
        $this->post('/setup', $data + ['key' => 'wrong'])->assertSessionHasErrors('key');
        $this->post('/setup', $data + ['key' => 'a-very-long-setup-key'])->assertRedirect('/login');
        $this->post('/login', ['email' => 'a@x.test', 'password' => 'secret-pass'])->assertRedirect('/admin');
    }

    public function test_every_admin_page_renders_with_data(): void
    {
        $this->admin();
        $category = Category::create(['name' => 'نوشیدنی']);
        $product = $this->product(['category_id' => $category->id]);
        $invoice = $this->invoice();
        $customer = $invoice->customer;
        $this->post("/admin/customers/{$customer->id}/payments", ['amount' => 1000, 'method' => 'cheque', 'paid_on' => '1405/09/02', 'due_on' => '1405/10/02']);

        $urls = ['/', '/admin', '/admin/products', '/admin/products/create', "/admin/products/{$product->id}/edit", '/admin/categories',
            '/admin/prices', '/admin/prices?category=all&direction=up&type=percent&value=10&round=1000', '/admin/invoices', '/admin/invoices?state=open&q=علی',
            '/admin/invoices/create', "/admin/invoices/{$invoice->id}", "/admin/invoices/{$invoice->id}/edit", '/admin/customers', '/admin/customers?filter=debtor',
            '/admin/customers/create', "/admin/customers/{$customer->id}", "/admin/customers/{$customer->id}/edit", '/admin/settings'];
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_user_text_is_escaped(): void
    {
        $this->product(['name' => '<script>alert(1)</script>']);
        $this->get('/')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        $this->admin()->get('/admin/invoices/create')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_images_of_any_supported_format_become_webp_and_are_removed(): void
    {
        $this->admin();
        foreach (['jpg' => 'imagejpeg', 'png' => 'imagepng', 'gif' => 'imagegif', 'bmp' => 'imagebmp', 'webp' => 'imagewebp'] as $ext => $writer) {
            $file = tempnam(sys_get_temp_dir(), 'img');
            $writer(imagecreatetruecolor(2400, 1200), $file);
            $this->post('/admin/products', ['name' => $ext, 'price' => '۱۲,۰۰۰', 'unit' => 'عدد', 'image' => new UploadedFile($file, "a.$ext", null, null, true)])
                ->assertSessionHasNoErrors();
            $p = Product::where('name', $ext)->first();
            $this->assertStringEndsWith('.webp', $p->image_path);
            $info = getimagesizefromstring(Storage::disk('public')->get($p->image_path));
            $this->assertSame([1600, 800, IMAGETYPE_WEBP], [$info[0], $info[1], $info[2]]);
            $this->assertSame(480, getimagesizefromstring(Storage::disk('public')->get($p->thumb_path))[0]);
            $this->assertSame(12000.0, $p->price);
        }
        $p = Product::first();
        $this->put("/admin/products/{$p->id}", ['name' => 'x', 'price' => 1, 'unit' => 'عدد', 'remove_image' => 1])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing([$p->image_path, $p->thumb_path]);
        $this->assertNull($p->fresh()->image_path);

        $this->post('/admin/products', ['name' => 'bad', 'price' => 1, 'unit' => 'عدد', 'image' => UploadedFile::fake()->createWithContent('x.jpg', 'not an image')])
            ->assertSessionHasErrors('image');
    }

    public function test_invoice_date_totals_and_custom_columns_are_saved(): void
    {
        $this->admin();
        $product = $this->product();
        $invoice = $this->invoice(['discount' => '20,000', 'vat_percent' => '10', 'invoice_date' => '1405/07/15', 'items' => [
            ['product_id' => $product->id, 'description' => 'چای', 'quantity' => '۳', 'unit_price' => '100,000', 'custom_fields' => ['رنگ' => 'سبز']],
            ['description' => '', 'quantity' => 1, 'unit_price' => ''],
        ]]);
        $this->assertSame('2026-10-07', $invoice->invoice_date->format('Y-m-d'));
        $this->assertSame(308000.0, $invoice->total_amount);
        $this->assertCount(1, $invoice->items);
        // ستونی که در تنظیمات نیست، باز هم چاپ می‌شود
        $this->get("/admin/invoices/{$invoice->id}")->assertSee('رنگ')->assertSee('سبز');
    }

    public function test_ledger_allocates_payments_and_cheques(): void
    {
        $this->admin();
        $first = $this->invoice(price: 100000);
        $second = $this->invoice(['invoice_date' => '1405/09/05'], price: 50000);
        $customer = Customer::sole();
        $customer->update(['opening_balance' => 30000]);
        $pay = fn (array $d) => $this->post("/admin/customers/{$customer->id}/payments", $d + ['paid_on' => '1405/09/10', 'method' => 'cash'])->assertSessionHasNoErrors();

        $pay(['amount' => '80,000']);
        $this->assertSame([50000.0, 0.0], [$first->fresh()->paid_amount, $second->fresh()->paid_amount]);

        $pay(['amount' => 60000, 'method' => 'cheque', 'due_on' => '1405/10/10']);
        $this->assertSame('pending', $first->fresh()->state());
        $this->assertSame(100000.0, Customer::withBalance()->sole()->balance);

        $this->post('/admin/payments/'.$customer->payments()->where('method', 'cheque')->value('id').'/clear');
        $this->assertSame(['paid', 'partial'], [$first->fresh()->state(), $second->fresh()->state()]);
        $this->assertSame(40000.0, Customer::withBalance()->sole()->balance);

        $this->delete("/admin/invoices/{$first->id}");
        $this->assertSame('paid', $second->fresh()->state());
        $this->assertSame(-60000.0, Customer::withBalance()->sole()->balance);
        $this->delete("/admin/customers/{$customer->id}")->assertSessionHasErrors('customer');
    }

    public function test_moving_an_invoice_to_another_customer_moves_its_payment(): void
    {
        $this->admin();
        $invoice = $this->invoice();
        $old = $invoice->customer;
        $this->post("/admin/customers/{$old->id}/payments", ['amount' => 100000, 'method' => 'cash', 'paid_on' => '1405/09/10', 'invoice_id' => $invoice->id]);
        $this->put("/admin/invoices/{$invoice->id}", ['customer_name' => 'رضا', 'invoice_date' => '1405/09/01', 'items' => [['description' => 'چای', 'quantity' => 1, 'unit_price' => 100000]]])
            ->assertSessionHasNoErrors();
        $this->assertSame(0, $old->payments()->count());
        $this->assertSame('paid', $invoice->fresh()->state());
    }

    public function test_bulk_price_change_by_category_and_undo(): void
    {
        $this->admin();
        $category = Category::create(['name' => 'الف']);
        $in = $this->product(['category_id' => $category->id, 'price' => 99999]);
        $out = $this->product(['price' => 5000]);
        $rule = ['category' => (string) $category->id, 'direction' => 'up', 'type' => 'percent', 'value' => '۱۰', 'round' => 1000];
        $this->post('/admin/prices', $rule)->assertSessionHasNoErrors();
        $this->assertSame([110000.0, 5000.0], [$in->fresh()->price, $out->fresh()->price]);
        $this->post('/admin/prices/'.PriceBatch::sole()->id.'/undo');
        $this->assertSame(99999.0, $in->fresh()->price);
    }

    public function test_reorder_and_catalog_visibility_and_settings(): void
    {
        $this->admin();
        $a = $this->product(['name' => 'الف']);
        $b = $this->product(['name' => 'ب', 'sort_order' => 2]);
        $this->postJson('/admin/products/reorder', ['order' => [$b->id, $a->id]])->assertOk();
        $this->assertSame(['ب', 'الف'], Product::orderBy('sort_order')->pluck('name')->all());
        $a->update(['is_active' => false]);
        $this->get('/')->assertViewHas('products', fn ($p) => $p->count() === 1);

        $this->post('/admin/settings', ['company_name' => 'ش', 'whatsapp' => '۰۹۱۲۰۰۰۰۰۰۰', 'columns' => [['name' => 'رنگ', 'type' => 'text'], ['name' => '', 'type' => 'text']]])
            ->assertSessionHasNoErrors();
        $map = Setting::map();
        $this->assertSame(['989120000000', '0', 1], [$map['whatsapp'], $map['show_prices'], count($map['custom_columns'])]);
        $this->get('/')->assertDontSee('100٬000');
    }

    public function test_slogan_messengers_and_info_page(): void
    {
        $this->product(['name' => 'چای']);
        $this->get('/')->assertDontSee('data-add', false);
        $this->admin()->post('/admin/settings', [
            'company_name' => 'ش', 'contact_info' => 'نشانی-محرمانه', 'slogan' => 'شعار-ما', 'bale' => 'https://ble.ir/my_shop', 'rubika' => '@my_shop2',
            'info_title' => 'عنوان-معرفی', 'info_features' => "ارسال سریع\n\nقیمت عمده", 'info_button' => 'دیدن کالاها',
            'cover' => UploadedFile::fake()->image('c.jpg', 800, 400),
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $map = Setting::map();
        $this->assertSame(['my_shop', 'my_shop2'], [$map['bale'], $map['rubika']]);
        $this->assertStringEndsWith('.webp', $map['cover_path']);
        $this->get('/')->assertSee('شعار-ما')->assertDontSee('نشانی-محرمانه')->assertSee('https://ble.ir/my_shop')
            ->assertSee('https://rubika.ir/my_shop2')->assertDontSee('wa.me')->assertSee('data-add', false)->assertSee(route('info'));
        $this->get('/info')->assertOk()->assertSee('عنوان-معرفی')->assertSee('قیمت عمده')->assertSee('دیدن کالاها')
            ->assertSee('نشانی-محرمانه')->assertSee('og:image', false)->assertSee('href="'.route('catalog').'"', false);
        $this->actingAs(User::sole())->post('/admin/settings', ['company_name' => 'ش', 'bale' => 'bad id!'])->assertSessionHasErrors('bale');
    }

    public function test_old_images_in_storage_folder_are_converted(): void
    {
        $this->admin();
        @mkdir(storage_path('app/public/products'), 0777, true);
        imagepng(imagecreatetruecolor(900, 900), storage_path('app/public/products/legacy-test.png'));
        $p = $this->product(['image_path' => 'products/legacy-test.png']);
        $this->post('/admin/settings/convert-images');
        $this->assertStringEndsWith('.webp', $p->fresh()->image_path);
        @unlink(storage_path('app/public/products/legacy-test.png'));
    }
}
