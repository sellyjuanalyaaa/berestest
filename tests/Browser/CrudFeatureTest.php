<?php

namespace Tests\Browser;

use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class CrudFeatureTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected $adminUser;
    protected $customerUser;

    public function setUp(): void
    {
        parent::setUp();
        //
        $this->artisan('db:seed');
        //
        $this->adminUser = User::where('email', 'admin@beresindong.com')->firstOrFail();
        //
        $this->customerUser = User::where('role', 'customer')->firstOrFail();
    }

    /**
     * Test Login (10 poin)
     * @group crud
     */
    public function test_admin_can_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/admin/login') //
                    
                    // --- PERBAIKAN ---
                    // Selector yang benar adalah 'data.email' dan 'data.password'
                    ->type('data.email', $this->adminUser->email) 
                    ->type('data.password', 'password') //
                    
                    ->press('Sign in')
                    ->assertPathIs('/admin'); //
        });
    }

    /**
     * Test Create Data (10 poin)
     * @group crud
     */
    public function test_admin_can_create_testimonial(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->adminUser)
                    ->visit('/admin/testimonials') //
                    ->press('New Testimonial')
                    ->waitForText('New Testimonial')
                    //
                    ->select('data.user_id', $this->customerUser->id)
                    ->type('data.comment', 'Layanan ini sangat memuaskan - Dibuat oleh Dusk') //
                    ->select('data.rating', 5)
                    ->press('Create')
                    ->waitForNotification()
                    ->assertNotificationSent('Created successfully');
            
            $browser->assertSee('Layanan ini sangat memuaskan');
        });
    }

    /**
     * Test Read Data (10 poin)
     * @group crud
     */
    public function test_admin_can_read_testimonial(): void
    {
        $testimonial = Testimonial::create([
            'user_id' => $this->customerUser->id,
            'comment' => 'Testimonial untuk dibaca', //
            'rating' => 4,
        ]);

        $this->browse(function (Browser $browser) use ($testimonial) {
            $browser->loginAs($this->adminUser)
                    ->visit('/admin/testimonials')
                    ->assertSee($testimonial->comment); 
        });
    }

    /**
     * Test Update Data (10 poin)
     * @group crud
     */
    public function test_admin_can_update_testimonial(): void
    {
        $testimonial = Testimonial::create([
            'user_id' => $this->customerUser->id,
            'comment' => 'Testimonial Awal', //
            'rating' => 3,
        ]);

        $this->browse(function (Browser $browser) use ($testimonial) {
            $browser->loginAs($this->adminUser)
                    ->visit('/admin/testimonials')
                    ->click("table [aria-label='Edit " . $testimonial->id . "']") //
                    ->waitForText('Edit Testimonial')
                    ->clear('data.comment') 
                    ->type('data.comment', 'Testimonial Sudah Diupdate oleh Dusk') //
                    ->select('data.rating', 1)
                    ->press('Save changes')
                    ->waitForNotification()
                    ->assertNotificationSent('Saved successfully');

            $browser->assertSee('Testimonial Sudah Diupdate')
                    ->assertDontSee('Testimonial Awal');
        });
    }

    /**
     * Test Delete Data (10 poin)
     * @group crud
     */
    public function test_admin_can_delete_testimonial(): void
    {
        $testimonial = Testimonial::create([
            'user_id' => $this->customerUser->id,
            'comment' => 'Testimonial Untuk Dihapus', //
            'rating' => 2,
        ]);

        $this->browse(function (Browser $browser) use ($testimonial) {
            $browser->loginAs($this->adminUser)
                    ->visit('/admin/testimonials')
                    ->assertSee('Testimonial Untuk Dihapus')
                    ->click("table [aria-label='Delete " . $testimonial->id . "']") //
                    ->waitForText('Are you sure you want to delete this?')
                    ->press('Confirm')
                    ->waitForNotification()
                    ->assertNotificationSent('Deleted successfully');

            $browser->assertDontSee('Testimonial Untuk Dihapus');
        });
    }
}