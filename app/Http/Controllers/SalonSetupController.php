<?php

namespace App\Http\Controllers;

use App\Models\Salon;
use App\Models\Service;
use App\Models\Staff;
use App\Services\BookingLinks;
use App\Services\ResponsiveSalonImages;
use App\Services\SalonSetup;
use App\Services\SmsGateway;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SalonSetupController extends Controller
{
    public function index(SalonSetup $setup): View
    {
        $salon = $this->salon();
        $steps = $setup->steps($salon);
        $ready = $setup->ready($steps);
        abort_if(request()->routeIs('admin.launch.share') && ! $salon->published, 404);
        $screen = match (true) {
            request()->routeIs('admin.launch.share') => 'share',
            request()->routeIs('admin.launch.welcome') => 'welcome',
            $ready && $salon->published => 'finished',
            default => 'guide',
        };

        return view('admin.launch', compact('screen', 'steps', 'ready'));
    }

    public function edit(string $step, SalonSetup $setup): View|RedirectResponse
    {
        $salon = $this->salon();
        $steps = $setup->steps($salon);

        if ($salon->published && $setup->ready($steps)) {
            return redirect()->route('admin.launch');
        }

        if ($step === 'hours' && $setup->needsDetailedHours($salon)) {
            return redirect()->to(route('admin.settings').'#settings-hours');
        }

        return view('admin.launch-step', compact('step', 'steps', 'setup'));
    }

    public function save(Request $request, string $step, SalonSetup $setup): RedirectResponse
    {
        $this->salon();
        DB::transaction(function () use ($request, $step, $setup): void {
            $salon = Salon::query()->lockForUpdate()->firstOrFail();
            if ($salon->published && $setup->ready($setup->steps($salon))) {
                abort(409);
            }
            switch ($step) {
                case 'business':
                    $data = $request->validate(['name' => 'required|string|max:120', 'address' => 'required|string|max:200', 'email' => 'required|email|max:200', 'phone' => 'required|string|max:40', 'tagline' => 'sometimes|nullable|string|max:150', 'about' => 'sometimes|nullable|string|max:5000']);
                    if (array_key_exists('tagline', $data)) {
                        $data['tagline'] ??= '';
                    }
                    if (app(SmsGateway::class)->isPlaceholderNumber($data['phone'])) {
                        throw ValidationException::withMessages(['phone' => __('admin_messages.before_publishing_replace_the_sample_phone_number_with')]);
                    }
                    $salon->update($data);
                    break;
                case 'hours':
                    if ($setup->needsDetailedHours($salon)) {
                        throw ValidationException::withMessages(['days' => __('launch.advanced_hours')]);
                    }
                    $data = $request->validate(['days' => 'required|array|min:1|max:7', 'days.*' => 'required|integer|between:1,7|distinct', 'start' => 'required|date_format:H:i', 'end' => 'required|date_format:H:i|after:start']);
                    $salon->update(['opening_hours' => array_fill_keys($data['days'], [[$data['start'], $data['end']]])]);
                    break;
                case 'services':
                    if ($request->input('entry') === 'custom') {
                        $data = $request->validate([
                            'name' => 'required|string|max:120',
                            'category' => 'required|string|max:80',
                            'duration_minutes' => 'required|integer|between:5,720',
                            'price' => 'required|integer|between:0,10000000',
                        ]);
                        Service::firstOrCreate($data, ['active' => true, 'sort_order' => Service::max('sort_order') + 1]);
                        break;
                    }

                    $theme = $request->validate(['theme' => ['required', Rule::in(['salon', 'barber', 'nails'])]])['theme'];
                    if (! Service::where('active', true)->exists()) {
                        foreach ($setup->template($theme, $salon->currency) as $index => $row) {
                            Service::create($row + ['category' => __('launch.'.$theme), 'sort_order' => $index + 1]);
                        }
                    }
                    break;
                case 'staff':
                    $data = $request->validate(['name' => 'required|string|max:120']);
                    if (! Staff::where('active', true)->exists()) {
                        $services = Service::where('active', true)->pluck('id');
                        if (collect($salon->opening_hours)->filter()->isEmpty() || $services->isEmpty()) {
                            throw ValidationException::withMessages(['staff' => __('launch.staff_requires')]);
                        }
                        $staff = Staff::create($data + ['weekly_hours' => $salon->opening_hours, 'active' => true]);
                        $staff->services()->sync($services);
                    }
                    break;
                case 'brand':
                    if (! $request->boolean('later')) {
                        $data = $request->validate(['accent' => 'required|regex:/^#[a-fA-F0-9]{6}$/', 'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048', 'hero_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096', 'content_rights' => 'sometimes|accepted']);
                        $salon->accent = $data['accent'];
                        $folder = ($salon->tenant_id > 1 ? 'tenants/'.$salon->tenant_id.'/' : '').'branding';
                        if ($request->hasFile('hero_image') || $request->hasFile('logo')) {
                            $request->validate(['content_rights' => 'accepted']);
                            $salon->content_rights_accepted_at = now();
                        }
                        if ($request->hasFile('hero_image')) {
                            $salon->hero_image = app(ResponsiveSalonImages::class)->store($request->file('hero_image'), $folder, 'hero_image');
                        }
                        if ($request->hasFile('logo')) {
                            $salon->logo = $request->file('logo')->store($folder, 'public');
                        }
                    }
                    $salon->branding_reviewed_at = now();
                    $salon->save();
                    break;
                case 'policy':
                    $data = $request->validate(['terms' => 'required|string|max:5000', 'privacy' => 'required|string|max:10000']);
                    if (! $setup->usablePrivacy($data['privacy'])) {
                        throw ValidationException::withMessages(['privacy' => __('admin_messages.before_publishing_replace_the_demo_privacy_notice_with')]);
                    }
                    $salon->update($data);
                    break;
            }
        }, 5);

        if ($step === 'services' && $request->input('entry') === 'custom' && $request->boolean('another')) {
            return redirect()->route('admin.launch.edit', 'services')->with('success', __('launch.saved'));
        }

        return redirect()->route('admin.launch')->with('success', __('launch.saved'));
    }

    public function publish(Request $request, SalonSetup $setup): RedirectResponse
    {
        $this->salon();
        DB::transaction(function () use ($setup, $request): void {
            $salon = Salon::query()->lockForUpdate()->firstOrFail();
            if (! $setup->ready($setup->steps($salon))) {
                throw ValidationException::withMessages(['published' => __('launch.incomplete')]);
            }
            if (! $salon->content_rights_accepted_at) {
                $request->validate(['content_rights' => 'accepted']);
                $salon->content_rights_accepted_at = now();
            }
            $salon->published = true;
            $salon->save();
        }, 5);

        return redirect()->route('admin.launch');
    }

    public function qr(BookingLinks $links): Response
    {
        abort_unless($this->salon()->published, 404);

        $qr = new \DOMDocument;
        $qr->loadXML($links->qr($links->url('qr')));
        $code = $qr->documentElement;
        $code->setAttribute('x', '100');
        $code->setAttribute('y', '202');
        $code->setAttribute('viewBox', '0 0 400 400');

        return response()->view('admin.launch-qr', ['qr' => $qr->saveXML($code), 'name' => $this->salon()->name], 200, ['Content-Type' => 'image/svg+xml', 'Content-Disposition' => 'attachment; filename="foglalasi-qr.svg"']);
    }

    private function salon(): Salon
    {
        $salon = Salon::current();
        abort_if($salon->demo, 404);

        return $salon;
    }
}
