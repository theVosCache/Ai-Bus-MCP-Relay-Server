<?php

declare(strict_types=1);

use App\Actions\StyleGuide\ReadColourTokens;
use App\Models\User;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

it('sends guests to the sign-in page', function () {
    $this->get('/styleguide')->assertRedirect('/login');
});

it('shows every section of the style guide', function () {
    $this->actingAs(User::factory()->create())->get('/styleguide')
        ->assertOk()
        ->assertSeeInOrder(['Colour', 'Type', 'Space &amp; shape', 'Icons', 'Buttons', 'Forms', 'Labels', 'Callouts', 'Surfaces', 'Bus parts', 'Layout', 'Rules'], false);
});

it('reads the colour swatches from the Tailwind theme', function () {
    $tokens = app(ReadColourTokens::class)->execute();

    expect($tokens['bg'])->toBe('#0F172A')
        ->and($tokens['accent'])->toBe('#22C55E')
        ->and($tokens['muted'])->toBe('#A5B4C8');

    $this->actingAs(User::factory()->create())->get('/styleguide')
        ->assertSee('--color-surface-2')
        ->assertSee('#172033')
        ->assertSee('8.5:1 on bg');
});

it('lists every icon there is', function () {
    $page = $this->actingAs(User::factory()->create())->get('/styleguide');

    $icons = collect(File::files(resource_path('views/components/icons')))->map(fn ($file) => $file->getBasename('.blade.php'));
    expect($icons)->toHaveCount(27);
    $icons->each(fn (string $icon) => $page->assertSee("data-icon=\"{$icon}\"", false));
});

it('leaves out what the relay does not have yet', function () {
    $this->actingAs(User::factory()->create())->get('/styleguide')
        ->assertDontSee('Watching')
        ->assertDontSee('bus:read')
        ->assertDontSee('bus:write');
});

it('is not part of the production build', function () {
    app()->detectEnvironment(fn (): string => 'production');
    Route::setRoutes(new RouteCollection);

    require base_path('routes/web.php');
    Route::getRoutes()->refreshNameLookups();

    expect(Route::has('styleguide'))->toBeFalse()
        ->and(Route::has('dashboard'))->toBeTrue();
});
