<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\Device;
use App\Models\FinancialEntry;
use App\Models\Product;
use App\Models\ServiceOrder;
use App\Models\TechnicalDoc;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TeamRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasCurrentTeam($user);
    }

    public function create(User $user): bool
    {
        return $this->hasCurrentTeam($user);
    }

    public function view(User $user, Model $record): bool
    {
        return $this->inCurrentTeam($user, $record) && $user->allowed($this->module($record), 'view');
    }

    public function update(User $user, Model $record): bool
    {
        return $this->inCurrentTeam($user, $record) && $user->allowed($this->module($record), 'edit');
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->inCurrentTeam($user, $record) && $user->allowed($this->module($record), 'delete');
    }

    private function hasCurrentTeam(User $user): bool
    {
        return $user->active && $user->currentTeam !== null && $user->belongsToTeam($user->currentTeam);
    }

    private function inCurrentTeam(User $user, Model $record): bool
    {
        if ($record instanceof User) {
            if (! $record->active && ! $record->teams()->exists()) {
                return $this->hasCurrentTeam($user) && $user->allowed('users', 'edit');
            }

            return $this->hasCurrentTeam($user) && $record->belongsToTeam($user->currentTeam);
        }

        return $this->hasCurrentTeam($user)
            && $record->getAttribute('team_id') !== null
            && (int) $record->getAttribute('team_id') === (int) $user->current_team_id;
    }

    private function module(Model $record): string
    {
        return match (true) {
            $record instanceof Client => 'clients',
            $record instanceof Device => 'devices',
            $record instanceof ServiceOrder => 'orders',
            $record instanceof Product => 'products',
            $record instanceof FinancialEntry => 'finance',
            $record instanceof TechnicalDoc => 'docs',
            $record instanceof User => 'users',
            default => 'unknown',
        };
    }
}
