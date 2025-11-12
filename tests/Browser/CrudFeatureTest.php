<?php

namespace Tests\Browser;

use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class CrudFeatureTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected $adminUser;

    public function setUp(): void
    {
        parent::setUp();
        
        // Menjalankan seeder yang relevan
        $this->artisan('db:seed', ['--class' => 'UserSeeder']);
        $this->artisan('db:seed', ['--class' => 'ServiceCategorySeeder']);

        // Ambil admin user
        //
        $this->adminUser = User::where('email', 'admin@beresindong.com')->firstOrFail();
    }

    /**
     * Test Login (10 poin)
     * @group crud-category
     */
    public function test_admin_can_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/admin/login') //
                    ->type('data.email', $this->adminUser->email)
                    ->type('data.password', 'password') //
                    ->press('Sign in')
                    ->assertPathIs('/admin'); //
        });
    }

    /**
     * Test Create Data (10 poin)
     * @group crud-category
     */
    public function test_admin_can_create_category(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->adminUser)
                    ->visit('/admin/service-categories') //
                    ->press('New Service category')
                    ->waitForText('New Service category')
                    
                    // Isi form
                    ->type('data.name', 'Kategori Dusk Baru')
                    ->type('data.slug', 'kategori-dusk-baru')
                    ->press('Create')

                    // Verifikasi notifikasi Filament
                    ->waitForNotification()
                    ->assertNotificationSent('Created successfully');
            
            // Verifikasi 'assertSee' sesuai instruksi
            $browser->assertSee('Kategori Dusk Baru');
        });
    }

    /**
     * Test Read Data (10 poin)
     * @group crud-category
     */
    public function test_admin_can_read_category(): void
    {
        // Data 'Cleaning' dibuat oleh ServiceCategorySeeder
        //
        
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->adminUser)
                    ->visit('/admin/service-categories')
                    ->assertSee('Cleaning'); // Memastikan data dari seeder tampil
        });
    }

    /**
     * Test Update Data (10 poin)
     * @group crud-category
     */
    public function test_admin_can_update_category(): void
    {
        // Buat data untuk di-edit
        $category = ServiceCategory::create(['name' => 'Data Awal', 'slug' => 'data-awal']);

        $this->browse(function (Browser $browser) use ($category) {
            $browser->loginAs($this->adminUser)
                    ->visit('/admin/service-categories')
                    // Klik tombol Edit
                    ->click("table [aria-label='Edit " . $category->name . "']")
                    ->waitForText('Edit Service category')
                    
                    ->clear('data.name')
                    ->type('data.name', 'Kategori Sudah Diupdate')
                    ->press('Save changes')

                    // Verifikasi notifikasi
                    ->waitForNotification()
                    ->assertNotificationSent('Saved successfully');

            // Verifikasi 'assertSee' sesuai instruksi
            $browser->assertSee('Kategori Sudah Diupdate')
                    ->assertDontSee('Data Awal');
        });
    }

    /**
     * Test Delete Data (10 poin)
     * @group crud-category
     */
    public function test_admin_can_delete_category(): void
    {
        // Buat data untuk di-hapus
        $category = ServiceCategory::create(['name' => 'Data Untuk Dihapus', 'slug' => 'data-untuk-dihapus']);

        $this->browse(function (Browser $browser) use ($category) {
            $browser->loginAs($this->adminUser)
                    ->visit('/admin/service-categories')
                    ->assertSee('Data Untuk Dihapus') // Pastikan data ada
                    
                    // Klik tombol Delete
                    ->click("table [aria-label='Delete " . $category->name . "']")
                    
                    ->waitForText('Are you sure you want to delete this?')
                    ->press('Confirm') // Klik tombol konfirmasi

                    // Verifikasi notifikasi
                    ->waitForNotification()
                    ->assertNotificationSent('Deleted successfully');

            // Verifikasi 'assertDontSee' sesuai instruksi
            $browser->assertDontSee('Data Untuk Dihapus');
        });
    }
}