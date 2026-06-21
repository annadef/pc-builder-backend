<?php

/**
 * Enum dello stato di una build StackPC: salvata (parziale) o completa.
 * Deriva automaticamente dal risultato di valutazione completezza di CompatibilityService.
 */

namespace App\Enums;

enum BuildStatus: string
{
    case Saved = 'saved';
    case Complete = 'complete';

    public function label(): string
    {
        return match ($this) {
            self::Saved => 'Salvata',
            self::Complete => 'Completa',
        };
    }

    public static function fromCompleteness(array $completeness): self
    {
        return ($completeness['is_complete'] ?? false)
            ? self::Complete
            : self::Saved;
    }
}
