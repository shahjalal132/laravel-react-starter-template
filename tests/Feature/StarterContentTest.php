<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Support\StarterContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StarterContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_starter_content_file_is_valid(): void
    {
        $this->assertNotEmpty(StarterContent::get('app.name'));
        $this->assertNotEmpty(StarterContent::get('welcome.en.title.line1'));
    }

    public function test_defaults_are_shared_when_nothing_is_saved(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<title inertia>'.e(StarterContent::get('app.name')).'</title>', false)
            ->assertInertia(fn (Assert $page) => $page
                ->where('settings.general.app_name', StarterContent::get('app.name'))
                ->where('settings.seo.meta_description', StarterContent::get('seo.meta_description')));
    }

    public function test_saved_settings_override_the_defaults(): void
    {
        Setting::setValue('app_name', 'Acme', 'general');

        $this->get('/')
            ->assertSee('<title inertia>Acme</title>', false)
            ->assertInertia(fn (Assert $page) => $page
                ->where('settings.general.app_name', 'Acme'));
    }
}
