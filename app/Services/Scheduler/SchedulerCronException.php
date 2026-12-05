<?php

namespace App\Services\Scheduler;

/** La tache planifiee n'a pas pu etre inscrite : le message s'affiche tel quel a l'administrateur. */
class SchedulerCronException extends \RuntimeException {}
