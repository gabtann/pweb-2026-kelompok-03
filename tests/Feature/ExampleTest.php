<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The landing page exposes the catalog guidebooks.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->withoutVite();
        $event = Event::factory()->create(['link_guidebook' => 'https://example.test/guidebook.pdf']);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('LandingPage')
            ->where('guidebooks.0.nama_event', $event->nama_event)
            ->where('guidebooks.0.link_guidebook', 'https://example.test/guidebook.pdf'));
    }
}
