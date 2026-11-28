<?php

namespace App\Plugins;

use App\Services\ActivityLogger;
use App\Services\SettingService;
use App\Support\ActivityChanges;
use Illuminate\Validation\Rule;

/**
 * Reglages des extensions, decrits dans plugin.json (`settings`) et enregistres dans la table des reglages sous
 * `plugin.{id}.{cle}`. Le formulaire est celui du site (Admin > Extensions) : une extension n'a rien a ecrire.
 * Dans le code d'une extension : `$this->setting('cle')` dans son fournisseur, `app(PluginSettings::class)->get('id', 'cle')` ailleurs.
 */
class PluginSettings
{
    public function __construct(private SettingService $settings, private PluginManager $plugins) {}

    public static function storageKey(string $pluginId, string $key): string
    {
        return "plugin.{$pluginId}.{$key}";
    }

    /** Valeur d'un reglage d'une extension chargee, du type declare (valeur par defaut si rien n'est enregistre). */
    public function get(string $pluginId, string $key): mixed
    {
        $spec = $this->plugins->loaded($pluginId)?->settings()[$key]
            ?? throw new \LogicException("Réglage « {$key} » inconnu pour l'extension « {$pluginId} » (non déclaré dans plugin.json ou extension inactive).");

        return $this->cast($spec, $this->settings->get(self::storageKey($pluginId, $key)));
    }

    /** @return array<string, mixed> cle => valeur, pour le formulaire et le journal */
    public function values(Plugin $plugin): array
    {
        $values = [];
        foreach ($plugin->settings() as $key => $spec) {
            $values[$key] = $this->cast($spec, $this->settings->get(self::storageKey($plugin->id, $key)));
        }

        return $values;
    }

    /** @return array{rules: array<string, array>, attributes: array<string, string>} validation de `settings[cle]` */
    public function validation(Plugin $plugin): array
    {
        $rules = [];
        $attributes = [];
        foreach ($plugin->settings() as $key => $spec) {
            $field = "settings.{$key}";
            $attributes[$field] = $spec['label'];
            $rules[$field] = match ($spec['type']) {
                'text' => ['nullable', 'string', 'max:' . Manifest::SETTING_TEXT_MAX],
                'boolean' => ['required', 'boolean'],
                'number' => array_values(array_filter(['required', 'integer',
                    $spec['min'] !== null ? "min:{$spec['min']}" : null, $spec['max'] !== null ? "max:{$spec['max']}" : null])),
                'select' => ['required', 'string', Rule::in(array_map('strval', array_keys($spec['options'])))],
            };
        }

        return ['rules' => $rules, 'attributes' => $attributes];
    }

    /** Enregistre des valeurs deja validees (voir validation) et inscrit l'avant / apres au journal d'activite. */
    public function save(Plugin $plugin, array $values): void
    {
        $before = $this->values($plugin);
        foreach ($plugin->settings() as $key => $spec) {
            $value = $values[$key] ?? null;
            $this->settings->set(self::storageKey($plugin->id, $key), match ($spec['type']) {
                'boolean' => $value ? '1' : '0',
                default => (string) $value,
            });
        }

        ActivityLogger::log("Réglages d'extension modifiés", $plugin->name(), ActivityChanges::diff($before, $this->values($plugin)));
    }

    /** Valeur enregistree (texte) convertie dans le type declare ; vide ou hors des choix = valeur par defaut. */
    private function cast(array $spec, mixed $stored): mixed
    {
        if ($stored === null || $stored === '') {
            return $spec['default'];
        }

        return match ($spec['type']) {
            'boolean' => in_array($stored, [true, 1, '1'], true),
            'number' => is_numeric($stored) ? (int) $stored : $spec['default'],
            'select' => array_key_exists($stored, $spec['options']) ? (string) $stored : $spec['default'],
            default => (string) $stored,
        };
    }
}
