<?php

namespace App\Exceptions;

use Exception;

class TenantException extends Exception
{
    public static function saccoNotFound(int $saccoId): self
    {
        return new self("FC avec l'ID {$saccoId} introuvable.", 404);
    }
    
    public static function saccoInactive(int $saccoId, string $status): self
    {
        return new self("La FC {$saccoId} est inactive (status: {$status}).", 403);
    }
    
    public static function noSaccoAssigned(): self
    {
        return new self("Aucune FC assignée à l'utilisateur.", 403);
    }
    
    public static function onlySuperAdminCanSetContext(): self
    {
        return new self("Seul un Super Admin peut changer le contexte de la FC.", 403);
    }
}
