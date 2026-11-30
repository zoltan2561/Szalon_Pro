<?php

namespace App\Http\Controllers;

use App\Models\Salon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingPolicyController extends Controller
{
    public function reviews(Request $request): RedirectResponse
    {
        abort_unless(Salon::current()->featureEnabled('reviews'), 404);
        Salon::current()->update($request->validate(['review_url' => 'required|url:https|max:1000', 'review_delay_hours' => 'required|integer|min:0|max:168']));

        return back()->with('success', __('admin_messages.review_request_settings_saved'));
    }

    public function contact(Request $request): RedirectResponse
    {
        abort_unless(Salon::current()->featureEnabled('phone_booking'), 404);
        Salon::current()->update($request->validate(['contact_mode' => ['required', Rule::in(['email', 'phone', 'both'])]]));

        return back()->with('success', __('admin_messages.required_contact_details_saved'));
    }

    public function noShow(Request $request): RedirectResponse
    {
        abort_unless(Salon::current()->featureEnabled('no_show_protection'), 404);
        $data = $request->validate(['no_show_limit' => 'required|integer|min:0|max:100', 'cancel_notice_hours' => 'required|integer|min:0|max:168', 'terms' => 'required|string|max:5000']);
        Salon::current()->update($data);

        return back()->with('success', __('admin_messages.booking_rules_saved'));
    }
}
