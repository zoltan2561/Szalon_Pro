<?php

namespace App\Services;

use App\Models\Salon;

class PublicContent
{
    /** @return array<string, array<string, string>> */
    public function groups(): array
    {
        return [
            __('admin_messages.navigation_and_footer') => ['home_title' => __('admin_messages.homepage_title'), 'nav_services' => __('admin_messages.services_menu_label'), 'nav_about' => __('admin_messages.about_menu_label'), 'nav_contact' => __('admin_messages.contact_menu_label'), 'nav_booking' => __('admin_messages.mobile_booking_menu_label'), 'footer_tagline' => __('admin_messages.short_introduction_in_the_footer'), 'footer_privacy' => __('admin_messages.privacy_notice_link'), 'footer_login' => __('admin_messages.staff_sign_in_link'), 'footer_credit' => __('admin_messages.website_credit_in_the_footer'), 'mobile_cta' => __('admin_messages.bottom_booking_bar_text')],
            __('admin_messages.homepage_and_introduction') => ['hero_services' => __('admin_messages.link_to_services'), 'hero_note' => __('admin_messages.short_homepage_description'), 'studio_eyebrow' => __('admin_messages.text_above_the_introduction_heading'), 'studio_heading' => __('admin_messages.introduction_heading'), 'studio_text' => __('admin_messages.additional_introduction_text'), 'studio_booking' => __('admin_messages.booking_link_in_the_introduction')],
            __('admin_messages.services_specialists_and_gallery') => ['services_eyebrow' => __('admin_messages.text_above_the_services_heading'), 'services_heading' => __('admin_messages.services_heading'), 'services_intro' => __('admin_messages.introduction_to_services'), 'services_empty' => __('admin_messages.empty_service_list_message'), 'team_eyebrow' => __('admin_messages.text_above_the_team_heading'), 'team_heading' => __('admin_messages.team_heading'), 'team_intro' => __('admin_messages.team_introduction'), 'team_booking' => __('admin_messages.booking_link_for_a_specialist'), 'gallery_eyebrow' => __('admin_messages.text_above_the_gallery_heading'), 'gallery_heading' => __('admin_messages.gallery_heading')],
            __('admin_messages.how_booking_works') => ['journey_eyebrow' => __('admin_messages.text_above_the_booking_guide'), 'journey_heading' => __('admin_messages.booking_guide_heading'), 'journey_intro' => __('admin_messages.booking_guide_introduction'), 'journey_service' => __('admin_messages.step_one_title'), 'journey_service_text' => __('admin_messages.step_one_description'), 'journey_time' => __('admin_messages.step_two_title'), 'journey_time_text' => __('admin_messages.step_two_description'), 'journey_confirm' => __('admin_messages.step_three_title'), 'journey_confirm_text' => __('admin_messages.step_three_description'), 'booking_title' => __('admin_messages.booking_page_title'), 'booking_eyebrow' => __('admin_messages.text_above_the_booking_page_heading'), 'booking_heading' => __('admin_messages.booking_page_main_heading')],
            __('admin_messages.contact_details_and_opening_hours') => ['contact_eyebrow' => __('admin_messages.text_above_the_contact_heading'), 'contact_heading' => __('admin_messages.contact_section_heading'), 'opening_heading' => __('admin_messages.opening_hours_heading'), 'opening_closed' => __('admin_messages.label_for_closed_days'), 'contact_cta_heading' => __('admin_messages.booking_heading_in_the_contact_section')],
            __('admin_messages.privacy_notice_page') => ['privacy_title' => __('admin_messages.privacy_page_browser_title'), 'privacy_eyebrow' => __('admin_messages.text_above_the_privacy_page_heading'), 'privacy_heading' => __('admin_messages.privacy_notice_main_heading'), 'privacy_contact' => __('admin_messages.contact_label_on_the_privacy_page')],
        ];
    }

    /** @return array<string, string> */
    public function defaults(Salon $salon): array
    {
        $defaults = __('content');
        $defaults['footer_tagline'] = $salon->tagline ?? '';
        $defaults['studio_text'] = $salon->about ?? '';

        return $salon->demo && app()->getLocale() === 'hu'
            ? array_replace($defaults, config('branding.presets.'.$salon->theme.'.demo_copy', []))
            : $defaults;
    }

    /** @return array<string, string> */
    public function forSalon(Salon $salon): array
    {
        $defaults = $this->defaults($salon);
        $overrides = array_filter(array_intersect_key($salon->content ?? [], $defaults), static fn (mixed $value): bool => is_string($value) && trim($value) !== '');

        return array_replace($defaults, $overrides);
    }

    /** @return array<string, string> */
    public function rules(): array
    {
        $keys = array_keys(array_merge(...array_values($this->groups())));
        $rules = ['content' => 'sometimes|array:'.implode(',', $keys)];
        foreach ($keys as $key) {
            $rules['content.'.$key] = 'nullable|string|max:3000';
        }

        return $rules;
    }
}
