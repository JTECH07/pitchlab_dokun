<?php

namespace App\Services;

use App\Models\LoyaltyEvent;
use App\Models\Mission;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Missions hebdomadaires ƉƆKUN (cahier des charges §10.3).
 *
 * La progression d'une mission est le nombre d'événements de fidélité
 * (LoyaltyEvent) de la semaine en cours correspondant à sa métrique.
 * Dès que la cible est atteinte, la récompense XP est attribuée une
 * seule fois par semaine (événement `mission_completed` dans le journal).
 */
class MissionService
{
    public function __construct(private LoyaltyService $loyalty)
    {
    }

    public static function weekKey(?Carbon $date = null): string
    {
        $date ??= now();

        return $date->isoWeekYear . '-W' . str_pad((string) $date->isoWeek, 2, '0', STR_PAD_LEFT);
    }

    public function weekStart(?Carbon $date = null): Carbon
    {
        return ($date ?? now())->copy()->startOfWeek();
    }

    public function weekEnd(?Carbon $date = null): Carbon
    {
        return ($date ?? now())->copy()->endOfWeek();
    }

    /**
     * Récompense les missions atteintes cette semaine (idempotent).
     * @return Collection<Mission> missions nouvellement complétées
     */
    public function sync($user): Collection
    {
        $newlyCompleted = collect();
        $week = self::weekKey();

        foreach ($this->activeMissions() as $mission) {
            if ($this->progress($user, $mission) < $mission->target) {
                continue;
            }
            if ($this->alreadyRewarded($user, $mission, $week)) {
                continue;
            }

            $this->loyalty->awardPoints($user, 'mission_completed', $mission->xp_reward, [
                'mission' => $mission->code,
                'week' => $week,
            ]);
            $newlyCompleted->push($mission);
        }

        return $newlyCompleted;
    }

    /**
     * Progression de chaque mission active pour l'utilisateur.
     * @return Collection<array{mission: Mission, progress: int, target: int, completed: bool, xp_reward: int}>
     */
    public function progressFor($user): Collection
    {
        $this->sync($user);
        $week = self::weekKey();

        return $this->activeMissions()->map(fn (Mission $mission) => [
            'mission' => $mission,
            'progress' => $this->progress($user, $mission),
            'target' => $mission->target,
            'completed' => $this->alreadyRewarded($user, $mission, $week),
            'xp_reward' => $mission->xp_reward,
        ]);
    }

    private function activeMissions(): Collection
    {
        return Mission::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
    }

    private function progress($user, Mission $mission): int
    {
        return LoyaltyEvent::where('user_id', $user->id)
            ->where('code', $mission->metric)
            ->whereBetween('created_at', [$this->weekStart(), $this->weekEnd()])
            ->count();
    }

    private function alreadyRewarded($user, Mission $mission, string $week): bool
    {
        return LoyaltyEvent::where('user_id', $user->id)
            ->where('code', 'mission_completed')
            ->whereJsonContains('meta->mission', $mission->code)
            ->whereJsonContains('meta->week', $week)
            ->exists();
    }
}
