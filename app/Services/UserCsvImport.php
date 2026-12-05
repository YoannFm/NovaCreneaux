<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Support\CsvReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Import de comptes depuis un CSV "Nom, Prenom, Classe, Email" (Admin > Utilisateurs > Import).
 *
 * Le fichier est lu par CsvReader (separateur et encodage des tableurs). Tout ou rien :
 * une erreur annule l'import entier, aucun compte n'est cree a moitie. Chaque ligne ignoree garde son motif.
 */
class UserCsvImport
{
    /** @return array{created: int, skipped: list<string>} skipped : "ligne N : motif" */
    public function import(string $path): array
    {
        $rows = $this->rows((string) file_get_contents($path));
        $defaultRoleId = Role::defaultUser()?->id;
        $created = 0;
        $skipped = [];

        DB::transaction(function () use ($rows, $defaultRoleId, &$created, &$skipped) {
            foreach ($rows as $line => $row) {
                [$nom, $prenom, $classe, $email] = array_pad($row, 4, '');
                $email = User::normalizeEmail($email); // "Lea.Martin@..." et "lea.martin@..." sont le meme compte
                $reason = match (true) {
                    $email === '' => 'adresse e-mail absente',
                    !filter_var($email, FILTER_VALIDATE_EMAIL) => "adresse e-mail invalide ({$email})",
                    User::where('email', $email)->exists() => "adresse déjà utilisée ({$email})",
                    default => null,
                };
                if ($reason !== null) {
                    $skipped[] = "ligne {$line} : {$reason}";
                    continue;
                }

                User::create([
                    'name' => mb_substr(trim("{$prenom} {$nom}"), 0, 255),
                    'email' => $email,
                    'password' => Hash::make(Str::random(32)),
                    'classe' => $classe !== '' ? mb_substr($classe, 0, User::CLASSE_MAX) : null,
                    'role_id' => $defaultRoleId,
                    'is_active' => true,
                ]);
                $created++;
            }
        });

        return ['created' => $created, 'skipped' => $skipped];
    }

    /**
     * Lignes utiles, numerotees comme dans le fichier : sans ligne vide ni ligne d'en-tete.
     * @return array<int, list<string>>
     */
    private function rows(string $content): array
    {
        $rows = CsvReader::rows($content);
        $first = array_key_first($rows);
        if ($first !== null && Str::lower(Str::ascii($rows[$first][0])) === 'nom') {
            unset($rows[$first]);
        }

        return $rows;
    }
}
