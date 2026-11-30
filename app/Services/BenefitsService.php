<?php

namespace App\Services;

use App\Models\BenefitSettings;
use App\Models\Booking;
use App\Models\Guest;
use App\Models\GuestPass;
use App\Models\LoyaltyEntry;
use App\Models\PassPlan;
use App\Models\PassUse;
use App\Models\Salon;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BenefitsService
{
    public function completeBooking(Booking $booking, ?int $guestPassId = null): void
    {
        DB::transaction(function () use ($booking, $guestPassId): void {
            Salon::whereKey(Salon::current()->id)->increment('lock_version');
            $booking = Booking::with('service', 'guest')->findOrFail($booking->id);
            if ($booking->status !== 'completed') {
                $this->error(__('admin_messages.pass_visits_and_loyalty_points_can_only_be'));
            }
            if ($booking->guest->anonymized_at) {
                if ($guestPassId !== null) {
                    $this->error(__('admin_messages.a_pass_cannot_be_used_on_a_deleted'));
                }

                return;
            }

            $existingUse = PassUse::where('booking_id', $booking->id)->first();
            if ($existingUse?->reversed_at) {
                $this->error(__('admin_messages.the_pass_entry_for_this_booking_has_already'));
            }
            if ($existingUse && $guestPassId !== null && $existingUse->guest_pass_id !== $guestPassId) {
                $this->error(__('admin_messages.a_different_pass_has_already_been_used_for'));
            }

            $salon = Salon::current();
            if ($guestPassId !== null && ! $existingUse) {
                if (! $salon->featureEnabled('passes')) {
                    $this->error(__('admin_messages.the_visit_pass_module_is_turned_off'));
                }
                $guestPass = GuestPass::findOrFail($guestPassId);
                if ($guestPass->guest_id !== $booking->guest_id || $guestPass->service_id !== $booking->service_id || ! $guestPass->isUsable()) {
                    $this->error(__('admin_messages.the_selected_pass_cannot_be_used_for_this'));
                }
                if (GuestPass::whereKey($guestPass->id)->where('visits_remaining', '>', 0)->whereNull('voided_at')->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->decrement('visits_remaining') !== 1) {
                    $this->error(__('admin_messages.there_are_no_visits_left_on_this_pass'));
                }
                PassUse::create(['guest_pass_id' => $guestPass->id, 'booking_id' => $booking->id]);
            }

            if ($salon->featureEnabled('loyalty') && ! LoyaltyEntry::where('request_key', 'booking:'.$booking->id.':earned')->exists()) {
                $points = $booking->service->loyalty_points ?? BenefitSettings::current()->loyalty_points_per_visit;
                LoyaltyEntry::create(['guest_id' => $booking->guest_id, 'booking_id' => $booking->id, 'kind' => 'earned', 'points_delta' => $points, 'description' => 'Elvégzett látogatás: '.$booking->service_name, 'request_key' => 'booking:'.$booking->id.':earned']);
            }
        }, 5);
    }

    public function reverseBooking(Booking $booking): void
    {
        DB::transaction(function () use ($booking): void {
            Salon::whereKey(Salon::current()->id)->increment('lock_version');
            $booking = Booking::findOrFail($booking->id);
            if ($booking->status === 'completed') {
                $this->error(__('admin_messages.first_undo_the_completed_status_of_the_appointment'));
            }

            $use = PassUse::where('booking_id', $booking->id)->whereNull('reversed_at')->first();
            if ($use) {
                $use->update(['reversed_at' => now()]);
                GuestPass::whereKey($use->guest_pass_id)->increment('visits_remaining');
            }
            $earned = LoyaltyEntry::where('request_key', 'booking:'.$booking->id.':earned')->first();
            if ($earned) {
                LoyaltyEntry::firstOrCreate(['request_key' => 'booking:'.$booking->id.':reversed'], ['guest_id' => $earned->guest_id, 'booking_id' => $booking->id, 'kind' => 'reversed', 'points_delta' => -$earned->points_delta, 'description' => 'Látogatás jóváírásának visszavonása']);
            }
        }, 5);
    }

    public function issuePass(Guest $guest, PassPlan $plan, User $actor, string $requestKey): GuestPass
    {
        abort_unless($actor->role === 'owner', 403);

        return DB::transaction(function () use ($guest, $plan, $actor, $requestKey): GuestPass {
            Salon::whereKey(Salon::current()->id)->increment('lock_version');
            $existing = GuestPass::where('issue_key', $requestKey)->first();
            if ($existing) {
                if ($existing->guest_id !== $guest->id || $existing->pass_plan_id !== $plan->id) {
                    $this->error(__('admin_messages.this_issue_reference_already_belongs_to_a_different'));
                }

                return $existing;
            }
            if (! Salon::current()->featureEnabled('passes') || ! $plan->active || ! $plan->service->active || $guest->anonymized_at) {
                $this->error(__('admin_messages.this_pass_cannot_currently_be_issued_to_this'));
            }

            return GuestPass::create(['guest_id' => $guest->id, 'pass_plan_id' => $plan->id, 'service_id' => $plan->service_id, 'issued_by_user_id' => $actor->id, 'name' => $plan->name, 'visits_total' => $plan->visits_total, 'visits_remaining' => $plan->visits_total, 'expires_at' => $plan->validity_days ? CarbonImmutable::now(Salon::current()->timezone)->addDays($plan->validity_days)->utc() : null, 'issue_key' => $requestKey]);
        }, 5);
    }

    public function voidPass(GuestPass $guestPass): void
    {
        DB::transaction(function () use ($guestPass): void {
            Salon::whereKey(Salon::current()->id)->increment('lock_version');
            $guestPass->refresh();
            if (! $guestPass->voided_at) {
                $guestPass->update(['voided_at' => now()]);
            }
        }, 5);
    }

    public function redeemReward(Guest $guest, string $requestKey): LoyaltyEntry
    {
        return DB::transaction(function () use ($guest, $requestKey): LoyaltyEntry {
            Salon::whereKey(Salon::current()->id)->increment('lock_version');
            $key = 'reward:'.$requestKey;
            $existing = LoyaltyEntry::where('request_key', $key)->first();
            if ($existing) {
                if ($existing->guest_id !== $guest->id) {
                    $this->error(__('admin_messages.this_reward_reference_already_belongs_to_another_client'));
                }

                return $existing;
            }
            if (! Salon::current()->featureEnabled('loyalty') || $guest->anonymized_at) {
                $this->error(__('admin_messages.loyalty_points_cannot_currently_be_redeemed'));
            }
            $settings = BenefitSettings::current();
            if ($this->loyaltyBalance($guest) < $settings->loyalty_reward_threshold) {
                $this->error(__('admin_messages.there_are_not_enough_points_for_this_reward'));
            }

            return LoyaltyEntry::create(['guest_id' => $guest->id, 'kind' => 'reward', 'points_delta' => -$settings->loyalty_reward_threshold, 'description' => $settings->loyalty_reward_label, 'request_key' => $key]);
        }, 5);
    }

    public function loyaltyBalance(Guest $guest): int
    {
        return (int) LoyaltyEntry::where('guest_id', $guest->id)->sum('points_delta');
    }

    public function usablePassesFor(Booking $booking): Collection
    {
        if (! Salon::current()->featureEnabled('passes') || $booking->guest->anonymized_at) {
            return new Collection;
        }

        return GuestPass::where('guest_id', $booking->guest_id)->where('service_id', $booking->service_id)->where('visits_remaining', '>', 0)->whereNull('voided_at')->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->orderBy('expires_at')->get();
    }

    /**
     * @return array{benefitSettings: BenefitSettings, guestPasses: Collection, passPlans: Collection, loyaltyEntries: Collection, loyaltyBalance: int}
     */
    public function guestData(Guest $guest): array
    {
        return ['benefitSettings' => BenefitSettings::current(), 'guestPasses' => GuestPass::with('service')->where('guest_id', $guest->id)->orderByDesc('id')->get(), 'passPlans' => PassPlan::with('service')->where('active', true)->whereHas('service', fn ($query) => $query->where('active', true))->orderBy('name')->get(), 'loyaltyEntries' => LoyaltyEntry::where('guest_id', $guest->id)->orderByDesc('id')->limit(20)->get(), 'loyaltyBalance' => $this->loyaltyBalance($guest)];
    }

    private function error(string $message): never
    {
        throw ValidationException::withMessages(['benefits' => $message]);
    }
}
