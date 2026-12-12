<?php

namespace App\Plugins;

use App\Models\TipVote;
use App\Models\User;

/**
 * Votes des comptes sur les astuces (« Le saviez-vous ? »), rangés dans la table centrale `tip_votes` du site.
 *
 * La clé est celle de l'astuce (`{extension}.{cle}`), si bien que le vote vaut pour les astuces de toutes les
 * extensions. Le site tient le magasin et l'autorisation (une astuce qu'on ne peut pas voir ne se vote pas) ;
 * une extension d'affichage (Astuces) montre les boutons et appelle ce service. Un seul vote par compte et par
 * astuce, modifiable, et qu'on peut retirer.
 */
class TipVotes
{
    public function __construct(private PluginTips $tips) {}

    /** Enregistre ou change le vote du compte. Refuse une valeur hors 1/-1 ou une astuce que le compte ne voit pas. */
    public function record(User $user, string $key, int $value): bool
    {
        if (! in_array($value, [TipVote::UP, TipVote::DOWN], true) || ! $this->tips->mayAccess($user, $key)) {
            return false;
        }

        TipVote::updateOrCreate(
            ['user_id' => $user->id, 'tip_key' => $key],
            ['value' => $value],
        );

        return true;
    }

    /** Retire le vote du compte sur une astuce (annule un pouce). Sans effet s'il n'y en avait pas. */
    public function clear(User $user, string $key): void
    {
        TipVote::where('user_id', $user->id)->where('tip_key', $key)->delete();
    }

    /**
     * Totaux des pouces en haut et en bas de chaque astuce demandée (zéro quand l'astuce n'a aucun vote).
     *
     * @param  list<string>  $keys
     * @return array<string, array{up: int, down: int}>
     */
    public function counts(array $keys): array
    {
        $totals = array_fill_keys($keys, ['up' => 0, 'down' => 0]);
        if ($keys === []) {
            return $totals;
        }

        TipVote::whereIn('tip_key', $keys)
            ->selectRaw('tip_key, value, count(*) as total')
            ->groupBy('tip_key', 'value')
            ->get()
            ->each(function (TipVote $row) use (&$totals) {
                $totals[$row->tip_key][$row->value === TipVote::UP ? 'up' : 'down'] = (int) $row->total;
            });

        return $totals;
    }

    /**
     * Vote du compte sur chaque astuce qu'il a votée (1 ou -1), pour afficher le bouton choisi.
     *
     * @param  list<string>  $keys
     * @return array<string, int>
     */
    public function userVotes(User $user, array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        return TipVote::where('user_id', $user->id)->whereIn('tip_key', $keys)
            ->pluck('value', 'tip_key')
            ->map(fn ($value) => (int) $value)
            ->all();
    }
}
