<?php

namespace App\Events;

/**
 * Evenement du site que les extensions peuvent ecouter (`PluginProvider::listen`). Les webhooks les ecoutent aussi
 * (`Listeners\SendWebhooks`). Ajouter un evenement : une classe ici qui implemente cette interface, declenchee par
 * `event(...)` au bon endroit, et sa ligne dans la documentation des extensions.
 */
interface SiteEvent {}
