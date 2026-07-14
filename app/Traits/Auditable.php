<?php

namespace App\Traits;

use App\Models\Administration\Audit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

trait Auditable
{
    public static function bootAuditable()
    {
        static::created(function ($model) {
            $model->audit('created');
        });

        static::updated(function ($model) {
            $model->audit('updated');
        });

        static::deleted(function ($model) {
            $model->audit('deleted');
        });
    }

    public function audits()
    {
        return $this->morphMany(Audit::class, 'auditable');
    }

    protected function audit(string $event)
    {
        $oldValues = null;
        $newValues = null;

        if ($event === 'created') {
            $newValues = $this->getAttributes();
            // Filtrer les mots de passe si nécessaire
            unset($newValues['password']);
        } elseif ($event === 'updated') {
            $newValues = $this->getChanges();
            $oldValues = array_intersect_key($this->getOriginal(), $newValues);
            unset($newValues['password'], $oldValues['password']);
        } elseif ($event === 'deleted') {
            $oldValues = $this->getOriginal();
            unset($oldValues['password']);
        }

        // Ne pas enregistrer si rien n'a changé lors d'une mise à jour
        if ($event === 'updated' && empty($newValues)) {
            return;
        }

        Audit::create([
            'user_id' => Auth::id(),
            'event' => $event,
            'auditable_type' => get_class($this),
            'auditable_id' => $this->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'url' => Request::fullUrl(),
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'created_at' => now(),
        ]);
    }
}
