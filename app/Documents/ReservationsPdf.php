<?php

namespace App\Documents;

use App\Documents\MailFrame as F;
use App\Models\Reservation;
use App\Models\Resource;
use App\Support\Customization;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * PDF des reservations d'un jour (Admin > Reservations, export PDF) : un modele par mise en page, chacun
 * personnalisable. Les lignes sont classees par ressource, horaire puis nom.
 */
final class ReservationsPdf
{
    /** mise en page => [cle du document, libelle] */
    public const LAYOUTS = [
        'list' => ['pdf.reservations_list', 'Une seule liste'],
        'slots' => ['pdf.reservations_slots', 'Un bloc par créneau'],
        'pages' => ['pdf.reservations_pages', 'Une page par créneau'],
    ];
    private const GROUP = 'PDF du site';
    private const DATASET = 'reservations';

    /** @return list<DocumentType> */
    public static function types(): array
    {
        $variables = [
            'date' => ['Date', 'lundi 30 novembre 2026'],
            'ressource' => ['Ressource choisie (ou « Toutes les ressources »)', 'Toutes les ressources'],
            'nombre' => ['Nombre de réservations', '5 réservations'],
        ];
        $datasets = fn () => [self::DATASET => ['label' => 'Réservations', 'kind' => 'table', 'columns' => [
            'horaire' => 'Horaire', 'creneau' => 'Créneau', 'ressource' => 'Ressource', 'nom' => 'Nom',
            'classe' => Customization::get('group_label'), 'reserve_le' => 'Réservé le',
        ]]];
        $descriptions = [
            'list' => 'Export PDF du planning : toutes les réservations du jour, par ressource.',
            'slots' => 'Export PDF du planning : un bloc par créneau, avec les places prises.',
            'pages' => 'Export PDF du planning : une page par créneau avec une case « Présent ».',
        ];
        $columns = ['list' => ['horaire', 'creneau', 'nom', 'classe', 'reserve_le'], 'slots' => ['nom', 'classe', 'reserve_le'], 'pages' => ['nom', 'classe']];

        $types = [];
        foreach (self::LAYOUTS as $layout => [$key, $label]) {
            $types[] = new DocumentType($key, DocumentType::PDF, 'Réservations : ' . mb_strtolower($label), self::GROUP, $descriptions[$layout],
                $variables, $datasets, fn () => self::design($columns[$layout], $layout === 'pages'), fn () => self::sample($layout));
        }

        return $types;
    }

    public static function key(string $layout): string
    {
        return self::LAYOUTS[$layout][0];
    }

    /** @param  Collection<int, Reservation>  $reservations  du jour (avec user et slot.resource) */
    public static function data(Collection $reservations, Carbon $date, ?Resource $resource, string $layout): DocumentData
    {
        $count = $reservations->count();
        $hours = fn ($slot) => substr($slot->start_time, 0, 5) . ' - ' . substr($slot->end_time, 0, 5);
        $row = fn (Reservation $r) => [
            'horaire' => $hours($r->slot), 'creneau' => $r->slot->name, 'ressource' => $r->slot->resource->name, 'nom' => $r->user->name,
            'classe' => $r->user->classe ?? '-', 'reserve_le' => $r->created_at->format('d/m H:i'),
        ];
        $day = ucfirst($date->isoFormat('dddd D MMMM YYYY'));

        $byResource = $reservations->groupBy(fn (Reservation $r) => $r->slot->resource->name);
        $groups = $layout === 'list'
            ? $byResource->map(fn ($rows, $name) => ['title' => $name, 'subtitle' => "({$rows->count()})", 'rows' => $rows->map($row)->all()])->values()->all()
            : $byResource->flatMap(fn ($rows) => $rows->groupBy('slot_id')->values())->map(function ($rows) use ($row, $hours, $layout, $day) {
                $slot = $rows->first()->slot;

                return [
                    'title' => "{$slot->resource->name} - {$hours($slot)} - {$slot->name}",
                    'subtitle' => ($layout === 'pages' ? "{$day}, " : '') . "{$rows->count()} / {$slot->max_capacity} places",
                    'rows' => $rows->map($row)->all(),
                    'page_break' => $layout === 'pages',
                ];
            })->values()->all();

        return new DocumentData([
            'date' => $date->isoFormat('dddd D MMMM YYYY'),
            'ressource' => $resource?->name ?? 'Toutes les ressources',
            'nombre' => $count === 0 ? 'Aucune réservation' : $count . ' réservation' . ($count > 1 ? 's' : ''),
        ], [self::DATASET => ['groups' => $groups]]);
    }

    private static function design(array $columns, bool $attendance): array
    {
        return [
            'style' => DocumentStyle::PDF_DEFAULTS,
            'blocks' => [
                F::block('text', ['html' => '{{ site }}', 'font_size' => 11, 'uppercase' => true, 'letter_spacing' => 1, 'color' => '#6b7280', 'margin_bottom' => 2]),
                F::block('heading', ['html' => 'Réservations du {{ date }}', 'font_size' => 22, 'margin_bottom' => 4]),
                F::block('text', ['html' => '{{ ressource }} - {{ nombre }}', 'color' => '#4b5563', 'margin_bottom' => 16]),
                F::block('table', ['dataset' => self::DATASET, 'columns' => $columns, 'header_color' => '#4b5563', 'check_column' => $attendance,
                    'line_color' => '#d1d5db', 'cell_padding' => 6, 'group_color' => '#1f2933']),
            ],
        ];
    }

    private static function sample(string $layout): DocumentData
    {
        $people = [['Léa Dubois', '2nde A'], ['Noah Martin', '1re G1'], ['Inès Petit', 'Tle G2']];
        $make = fn (string $start, string $end, string $slot, array $who) => array_map(fn ($p) => [
            'horaire' => "{$start} - {$end}", 'creneau' => $slot, 'ressource' => 'CDI', 'nom' => $p[0], 'classe' => $p[1], 'reserve_le' => '27/11 18:42',
        ], $who);
        $groups = $layout === 'list'
            ? [['title' => 'CDI', 'subtitle' => '(5)', 'rows' => [...$make('10:00', '11:00', 'Matin', $people), ...$make('12:00', '13:00', 'Midi', array_slice($people, 0, 2))]]]
            : [
                ['title' => 'CDI - 10:00 - 11:00 - Matin', 'subtitle' => ($layout === 'pages' ? 'Lundi 30 novembre 2026, ' : '') . '3 / 20 places',
                    'rows' => $make('10:00', '11:00', 'Matin', $people), 'page_break' => $layout === 'pages'],
                ['title' => 'CDI - 12:00 - 13:00 - Midi', 'subtitle' => ($layout === 'pages' ? 'Lundi 30 novembre 2026, ' : '') . '2 / 20 places',
                    'rows' => $make('12:00', '13:00', 'Midi', array_slice($people, 0, 2)), 'page_break' => $layout === 'pages'],
            ];
        return new DocumentData(['date' => 'lundi 30 novembre 2026', 'ressource' => 'Toutes les ressources', 'nombre' => '5 réservations'],
            [self::DATASET => ['groups' => $groups]]);
    }
}
