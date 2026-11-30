<?php

namespace App\Http\Controllers;

use App\Models\Salon;
use App\Services\SmsGateway;
use App\Services\WaitlistOffers;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ModuleSettingsController extends Controller
{
    /** @var array<string, array{title: string, description: string}> */
    public const Modules = [
        'billing' => ['title' => 'admin_messages.szamlazz_invoices_and_receipts', 'description' => 'admin_messages.receipts_and_invoices_requires_provider_and_accountant_settings'],
        'statistics' => ['title' => 'admin_messages.statistics', 'description' => 'admin_messages.an_overview_of_bookings_and_staff_utilisation'],
        'vouchers' => ['title' => 'admin_messages.gift_vouchers', 'description' => 'admin_messages.issue_and_redeem_vouchers_without_taking_online_payments'],
        'reviews' => ['title' => 'admin_messages.request_a_review', 'description' => 'admin_messages.ask_for_a_google_review_with_the_client'],
        'phone_booking' => ['title' => 'admin_messages.phone_first_booking', 'description' => 'admin_messages.choose_which_client_contact_details_are_required'],
        'no_show_protection' => ['title' => 'admin_messages.no_show_protection', 'description' => 'admin_messages.restrict_bookings_after_repeated_no_shows'],
        'sharing' => ['title' => 'admin_messages.sharing_and_qr_codes', 'description' => 'admin_messages.shareable_booking_links_and_qr_codes'],
        'waitlist' => ['title' => 'admin_messages.waitlist', 'description' => 'admin_messages.manage_clients_waiting_for_an_appointment_to_open'],
        'waitlist_auto' => ['title' => 'admin_messages.automatic_offers_for_available_appointments', 'description' => 'admin_messages.waitlisted_clients_receive_an_offer_and_can_accept'],
        'sms' => ['title' => 'admin_messages.sms_reminders', 'description' => 'admin_messages.send_reminders_through_an_sms_provider'],
        'passes' => ['title' => 'admin_messages.visit_passes', 'description' => 'admin_messages.issue_passes_and_record_visits_used'],
        'loyalty' => ['title' => 'admin_messages.loyalty_points', 'description' => 'admin_messages.earn_and_redeem_points_for_salon_visits'],
        'financials' => ['title' => 'admin_messages.financial_summary', 'description' => 'admin_messages.an_overview_of_recorded_amounts_for_operational_use'],
    ];

    /** @var array<string, list<string>> */
    public const ModuleGroups = [
        'admin_messages.bookings_and_clients' => ['phone_booking', 'no_show_protection', 'waitlist', 'sms', 'waitlist_auto'],
        'admin_messages.finances_and_rewards' => ['billing', 'financials', 'vouchers', 'passes', 'loyalty'],
        'admin_messages.marketing_and_analytics' => ['reviews', 'sharing', 'statistics'],
    ];

    public function index(SmsGateway $smsGateway): View
    {
        $modules = array_map(static fn (array $module): array => ['title' => __($module['title']), 'description' => __($module['description'])], self::Modules);
        $groups = [];
        foreach (self::ModuleGroups as $label => $items) {
            $groups[__($label)] = $items;
        }

        return view('admin.modules', ['modules' => $modules, 'moduleGroups' => $groups, 'smsConfigured' => $smsGateway->configured()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(['features' => 'sometimes|array:'.implode(',', array_keys(self::Modules))]);
        if ($request->boolean('features.waitlist_auto') && (! $request->boolean('features.waitlist') || ! app(WaitlistOffers::class)->configured())) {
            throw ValidationException::withMessages(['features.waitlist_auto' => __('admin_messages.to_send_automatic_offers_enable_the_waitlist_and')]);
        }
        DB::transaction(function () use ($request): void {
            $salon = Salon::whereKey(Salon::current()->id)->lockForUpdate()->firstOrFail();
            if ($salon->currency !== 'HUF' && $request->boolean('features.billing')) {
                throw ValidationException::withMessages(['features.billing' => __('regional.billing')]);
            }
            $features = $salon->features ?? [];
            foreach (array_keys(self::Modules) as $key) {
                $features[$key] = $request->boolean('features.'.$key);
            }
            $salon->update(['features' => $features]);
        }, 5);

        return back()->with('success', __('admin_messages.module_settings_saved'));
    }
}
