<?php

namespace Tests\Feature\Documents;

use App\Documents\Design;
use App\Documents\DocumentData;
use App\Documents\DocumentDesigns;
use App\Documents\DocumentRenderer;
use App\Documents\DocumentTypes;
use App\Mail\AccountDeleted;
use App\Mail\ReservationCancelled;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\Slot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DocumentEngineTest extends TestCase
{
    use RefreshDatabase;

    private function type(string $key = 'mail.reservation_cancelled')
    {
        return app(DocumentTypes::class)->find($key);
    }

    private function reservation(string $name = 'Léa Dubois'): Reservation
    {
        $user = User::factory()->create(['name' => $name]);
        $resource = Resource::create(['name' => 'CDI', 'open_time' => '00:00', 'close_time' => '23:59', 'closed_days' => []]);
        $slot = Slot::create(['resource_id' => $resource->id, 'name' => 'Midi', 'start_time' => '12:00', 'end_time' => '13:00', 'max_capacity' => 5]);

        return Reservation::create(['user_id' => $user->id, 'slot_id' => $slot->id, 'reservation_date' => now()->addDay()->toDateString()]);
    }

    public function test_every_document_renders_its_default_design_and_its_sample(): void
    {
        foreach (app(DocumentTypes::class)->grouped() as $types) {
            foreach ($types as $type) {
                $design = $type->defaultDesign();
                $this->assertSame($design, Design::normalize($design, $type), "{$type->key} : la normalisation ne change pas un modele valide");
                $html = app(DocumentRenderer::class)->render($type, $design, $type->sample());
                if ($type->kind === \App\Documents\DocumentType::MAIL) {
                    $this->assertStringContainsString('merci de ne pas y répondre', $html, $type->key);
                }
                $this->assertDoesNotMatchRegularExpression('/\{\{/', $html, "{$type->key} : toutes les variables sont remplacees");
                $this->assertStringContainsString('data-block="0"', app(DocumentRenderer::class)->render($type, $design, $type->sample(), DocumentRenderer::EDIT));
            }
        }
    }

    public function test_variables_are_escaped_and_a_conditional_block_follows_its_variable(): void
    {
        $reservation = $this->reservation('<b>Léa</b>');

        $mail = new ReservationCancelled($reservation, false, null);
        $mail->assertSeeInHtml('&lt;b&gt;Léa&lt;/b&gt;', false)->assertDontSeeInHtml('<b>Léa</b>', false)->assertDontSeeInHtml('Motif');

        (new ReservationCancelled($reservation, true, 'Fermeture <i>exceptionnelle</i>'))
            ->assertSeeInHtml('annulée par un administrateur')->assertSeeInHtml('Fermeture &lt;i&gt;exceptionnelle&lt;/i&gt;', false);
        (new AccountDeleted('Léa', false))->assertSeeInHtml('à votre demande')->assertDontSeeInHtml('par un administrateur');
        (new AccountDeleted('Léa', true))->assertSeeInHtml('par un administrateur')->assertDontSeeInHtml('à votre demande');
    }

    public function test_a_saved_design_is_used_until_it_is_reset(): void
    {
        $type = $this->type();
        $design = $type->defaultDesign();
        $design['subject'] = 'Annulation : {{ ressource }}';
        $design['blocks'][] = ['type' => 'text', 'props' => ['html' => '<p>Texte <u>ajouté</u><script>alert(1)</script></p>', 'color' => '#ff0000']];

        $this->actingAs(User::factory()->create());
        app(DocumentDesigns::class)->save($type, $design);
        $mail = new ReservationCancelled($this->reservation());

        $this->assertSame('Annulation : CDI', $mail->envelope()->subject);
        $mail->assertSeeInHtml('Texte <u>ajouté</u>', false)->assertSeeInHtml('color:#ff0000', false)->assertDontSeeInHtml('alert(1)', false);
        $this->assertDatabaseHas('activity_logs', ['action' => 'Modèle modifié']);

        app(DocumentDesigns::class)->reset($type);
        $this->assertSame('Réservation annulée - NovaCreneaux', (new ReservationCancelled($this->reservation('Max')))->envelope()->subject);
    }

    public function test_the_default_design_is_used_when_the_table_cannot_be_read(): void
    {
        Schema::drop('document_designs');

        (new ReservationCancelled($this->reservation()))->assertSeeInHtml('Votre réservation a été annulée');
    }

    public function test_normalization_drops_unknown_blocks_and_invalid_values(): void
    {
        $design = Design::normalize(['subject' => '<b>Objet</b>', 'style' => ['primary' => 'red', 'width' => 5000], 'blocks' => [
            ['type' => 'inconnu', 'props' => []],
            ['type' => 'page_break', 'props' => []],
            ['type' => 'text', 'props' => ['html' => '<p onclick="x()">Bonjour</p>', 'color' => 'javascript:x', 'font_size' => 999, 'show_if' => 'inconnue']],
            ['type' => 'button', 'props' => ['label' => 'Ouvrir', 'url' => 'javascript:alert(1)']],
        ]], $this->type());

        $this->assertSame('Objet', $design['subject']);
        $this->assertSame(['primary', 900], [$design['style']['primary'], $design['style']['width']]);
        $this->assertSame(['text', 'button'], array_column($design['blocks'], 'type'), 'bloc inconnu et bloc reserve aux PDF retires');
        $text = $design['blocks'][0]['props'];
        $this->assertSame(['<p>Bonjour</p>', '', 72, ''], [$text['html'], $text['color'], $text['font_size'], $text['show_if']]);

        $html = app(DocumentRenderer::class)->render($this->type(), $design, new DocumentData());
        $this->assertStringNotContainsString('javascript:', $html, 'un bouton sans adresse sure n\'est pas affiche');
    }

    public function test_a_link_can_point_to_a_variable_but_only_to_a_safe_address(): void
    {
        $html = \App\Documents\RichText::clean('<p><a href="{{ lien }}">Ouvrir</a> <a href="javascript:x()">x</a></p>');
        $this->assertStringContainsString('href="{{ lien }}"', $html);
        $this->assertStringNotContainsString('javascript', $html);

        $this->assertStringContainsString('href="https://exemple.fr/?a=1&amp;b=2"', \App\Documents\RichText::fill($html, ['lien' => 'https://exemple.fr/?a=1&b=2']));
        $this->assertStringContainsString('href="#"', \App\Documents\RichText::fill($html, ['lien' => 'javascript:alert(1)']));
    }

    public function test_a_value_is_never_read_again_as_a_variable(): void
    {
        $html = \App\Documents\RichText::clean('<p><a href="{{ lien }}">x</a> {{ nom }}</p>');

        $filled = \App\Documents\RichText::fill($html, ['lien' => 'https://exemple.fr/{{ nom }}', 'nom' => '{{ lien }}']);

        $this->assertStringContainsString('href="https://exemple.fr/{{ nom }}"', $filled);
        $this->assertStringContainsString('</a> {{ lien }}</p>', $filled);
    }

    public function test_a_document_key_is_taken_once_and_declarations_are_checked(): void
    {
        $make = fn (array $variables = [], mixed $datasets = [], ?\Closure $sample = null, string $key = 'x.y') => new \App\Documents\DocumentType($key, 'mail',
            'X', 'X', 'X', $variables, $datasets, fn () => [], $sample ?? fn () => new DocumentData());

        $refused = function (\Closure $declare): void {
            try {
                $declare();
                $this->fail('déclaration acceptée');
            } catch (\LogicException) {
                $this->addToAssertionCount(1);
            }
        };
        $refused(fn () => app(DocumentTypes::class)->register($make(key: 'mail.test')));
        $refused(fn () => app(DocumentTypes::class)->register($make(key: 'mail.test'), site: false)); // extension nommee « mail »
        $refused(fn () => $make(['nom avec espace' => ['A', 'a']]));
        $refused(fn () => $make(['nom' => 'pas un tableau']));
        $refused(fn () => $make(['nom' => ['seulement le libellé']]));

        $type = $make([], fn () => ['ok' => ['label' => 'Liste', 'kind' => 'details'], 'sans_genre' => ['label' => 'X'],
            'colonnes' => ['label' => 'T', 'kind' => 'table', 'columns' => ['a' => ['pas un texte']]], 'Majuscule' => ['label' => 'X', 'kind' => 'details']],
            fn () => 'pas des données');
        $this->assertSame(['ok'], array_keys($type->datasets()), 'données mal formées ignorées');
        $this->assertEquals(new DocumentData(), $type->sample());
    }
}
