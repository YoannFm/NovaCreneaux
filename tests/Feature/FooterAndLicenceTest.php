<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FooterAndLicenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_licence_file_is_the_standard_mit_licence(): void
    {
        $licence = file_get_contents(base_path('LICENSE'));

        $this->assertStringStartsWith('MIT License', $licence);
        $this->assertStringContainsString('Copyright (c) 2026 LE BORGNE Yoann', $licence);
        // Texte MIT exact, sans ligne ajoutee : sinon GitHub ne reconnait pas la licence (badge "not identifiable")
        $this->assertStringNotContainsString('Date :', $licence);
        $this->assertStringContainsString('Permission is hereby granted, free of charge', $licence);
        $this->assertStringNotContainsString('Propriétaire', $licence);
        // Copie livree par les mises a jour (LICENSE, a la racine, n'est pas dans l'archive) : celle que montre le pied de page
        $this->assertFileEquals(base_path('LICENSE'), public_path('assets/vendor/licenses/novacreneaux.txt'));
    }

    public function test_both_footers_link_to_the_public_repository_and_show_the_licence_from_the_file(): void
    {
        $admin = User::factory()->create(['role_id' => Role::where('name', 'admin')->value('id'), 'is_admin' => true]);

        foreach ([route('reservations.index'), route('admin.dashboard')] as $url) {
            $page = $this->actingAs($admin)->get($url)->assertOk();
            $page->assertSee('https://github.com/' . config('nova.repo'), false)
                ->assertSee('Licence MIT')
                ->assertSee('Permission is hereby granted, free of charge', false)
                ->assertDontSee('Tous droits réservés')
                ->assertDontSee('Licence Propriétaire')
                ->assertDontSee('wiki.novadev.ovh/', false);
        }
    }

    public function test_the_support_window_offers_the_discord_an_email_with_the_site_and_version_and_the_repository(): void
    {
        $admin = User::factory()->create(['role_id' => Role::where('name', 'admin')->value('id'), 'is_admin' => true]);
        $url = \App\Support\SupportMail::url();

        $this->assertStringStartsWith('mailto:' . config('nova.support_email') . '?subject=', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $fields);
        $this->assertSame('Support NovaCreneaux ' . config('nova.version') . ' - NovaCreneaux', $fields['subject']);
        $this->assertStringContainsString('Version : ' . config('nova.version') . "\n", $fields['body']);
        $this->assertStringNotContainsString('+', $url, 'espaces en %20 : une messagerie afficherait les +');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('data-bs-target="#supportModal"', false)
            ->assertSee('id="supportModal"', false)
            ->assertSee(config('nova.support_discord'), false)
            ->assertSee('href="https://github.com/' . config('nova.repo') . '"', false)
            ->assertSee(e($url), false);
    }

    public function test_the_documentation_button_opens_the_pdf_joined_to_the_release_of_the_installed_version(): void
    {
        $admin = User::factory()->create(['role_id' => Role::where('name', 'admin')->value('id'), 'is_admin' => true]);
        $file = 'NovaCreneaux-documentation.pdf';

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('https://github.com/' . config('nova.repo') . '/releases/download/v' . config('nova.version') . '/' . $file, false);
        // Le workflow de publication joint ce fichier, sous ce nom, a chaque release
        $this->assertStringContainsString("dist/{$file}", file_get_contents(base_path('.github/workflows/release.yml')));
    }
}
