<?php

namespace App\Filament\SuperAdmin\Resources;

use App\Filament\SuperAdmin\Resources\TenantResource\Pages;
use App\Http\Controllers\TenantImpersonationController;
use App\Models\Salon;
use App\Models\Tenant;
use App\Services\Money;
use App\Services\OwnerInvitations;
use App\Services\SalonRegionalSettings;
use App\Services\SalonSetup;
use App\Services\SubdomainLinker;
use App\Services\TenantContext;
use App\Services\TenantLaunchChecklist;
use App\Services\TenantProvisioner;
use App\Services\TenantReachability;
use App\Services\TenantSubscription;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use UnitEnum;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static ?string $slug = 'tenants';

    protected static ?string $modelLabel = 'ügyfélpéldány';

    protected static ?string $pluralModelLabel = 'Ügyfélpéldányok';

    protected static ?string $navigationLabel = 'Ügyfélpéldányok';

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $isScopedToTenant = false;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('slug')->label('Aldomain neve')->required()->maxLength(40)
                ->regex('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/')
                ->helperText('Kisbetű, szám és kötőjel. Létrehozás után az aldomain nem módosítható.')
                ->visibleOn('create'),
            TextInput::make('name')->label('Szalon neve')->required()->maxLength(120),
            Select::make('theme')->label('Kiinduló arculat')->options(['salon' => 'Fodrászat', 'barber' => 'Barber', 'nails' => 'Műköröm'])->default('salon')->required()->visibleOn('create'),
            TextInput::make('owner_name')->label('Tulajdonos neve')->maxLength(120)->visibleOn('create'),
            TextInput::make('admin_email')->label('Tulajdonos e-mail-címe')->email()->required()->maxLength(200)
                ->helperText('Ez lesz a tulajdonos belépési címe. A meghívót később másik e-mail-címre is elküldheted.')
                ->visibleOn('create'),
            TextInput::make('domain')->label('Webcím')->disabled()->dehydrated(false)->visibleOn('edit'),
            CheckboxList::make('enabled_locales')->label('Engedélyezett nyelvek')->options(['hu' => 'Magyar', 'en' => 'Angol', 'uk' => 'Ukrán'])->required()->default(['hu']),
            Select::make('default_locale')->label('Alapértelmezett nyelv')->options(['hu' => 'Magyar', 'en' => 'Angol', 'uk' => 'Ukrán'])->required()->default('hu'),
            Select::make('currency')->label('Pénznem')->options(array_combine(Money::Currencies, Money::Currencies))->required()->default('HUF'),
            Checkbox::make('confirm_currency')->label(__('regional.confirm'))->visibleOn('edit'),
        ]);
    }

    /** @param array<string, mixed> $data */
    public static function saveRegionalSettings(Tenant $tenant, array $data): void
    {
        $actorId = auth()->id();
        try {
            app(TenantContext::class)->run($tenant, fn () => app(SalonRegionalSettings::class)->update(
                array_intersect_key($data, array_flip(['enabled_locales', 'default_locale', 'currency'])),
                'superadmin', $actorId, (bool) ($data['confirm_currency'] ?? false)
            ));
        } catch (ValidationException $exception) {
            $messages = [];
            foreach ($exception->errors() as $key => $errors) {
                $messages['data.'.$key] = $errors;
            }
            throw ValidationException::withMessages($messages);
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn (Tenant $record): string => self::getUrl('view', ['record' => $record]))
            ->contentGrid(['lg' => 2, '2xl' => 3])
            ->columns([Stack::make([
                TextColumn::make('name')->label('Szalon')->searchable()->sortable()->weight('bold'),
                TextColumn::make('domain')->label('Webcím')->searchable()->wrap(),
                TextColumn::make('status')->label('Állapot')->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'active' ? 'Aktív' : 'Felfüggesztve'),
                TextColumn::make('reachability_status')->state(fn (Tenant $record): string => TenantReachability::label($record->reachability_status)),
                TextColumn::make('invitation')->state(fn (Tenant $record): string => OwnerInvitations::label($record)),
                TextColumn::make('last_delivery')->state(fn (Tenant $record): ?string => OwnerInvitations::lastDelivery($record))->prefix('Utolsó küldés: ')->wrap(),
                TextColumn::make('subscription_label')->label(__('subscription.title'))->state(fn (Tenant $record): string => TenantSubscription::label($record))->wrap(),
                TextColumn::make('overview')->state(fn (Tenant $record): string => self::overview($record))->wrap(),
            ])])
            ->filters([SelectFilter::make('status')->label('Elérhetőség')->options(['active' => 'Aktív', 'suspended' => 'Felfüggesztve'])])
            ->recordActions([ActionGroup::make([
                ...self::supportActions(),
            ])->label('Műveletek')])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Még nincs ügyfélpéldány')
            ->emptyStateDescription('Az új példány saját beállításokkal és üres vendégkörrel indul.');
    }

    public static function supportActions(): array
    {
        return [
            EditAction::make()->label('Szerkesztés'),
            Action::make('subscription')->label(__('subscription.edit'))->authorize(fn (Tenant $record): bool => self::canEdit($record))
                ->visible(fn (Tenant $record): bool => (int) $record->id !== 1)
                ->fillForm(fn (Tenant $record): array => $record->only(['subscription_plan', 'subscription_status', 'trial_ends_on', 'next_billing_on', 'billing_note']))
                ->schema([
                    TextInput::make('subscription_plan')->label(__('subscription.plan'))->required()->maxLength(40)->alphaDash(),
                    Select::make('subscription_status')->label(__('subscription.title'))->required()->options(__('subscription.statuses')),
                    DatePicker::make('trial_ends_on')->label(__('subscription.end')),
                    DatePicker::make('next_billing_on')->label(__('subscription.next')),
                    Textarea::make('billing_note')->label(__('subscription.note'))->maxLength(2000),
                ])->action(fn (Tenant $record, array $data) => app(TenantSubscription::class)->save($record, $data)),
            Action::make('suspend')->label('Felfüggesztés')->color('warning')->requiresConfirmation()
                ->modalDescription('A szalon és az admin átmenetileg nem lesz elérhető. Az adatok megmaradnak.')
                ->visible(fn (Tenant $record): bool => $record->status === 'active' && (int) $record->id !== 1)
                ->authorize(fn (): bool => self::canViewAny())
                ->action(fn (Tenant $record) => app(TenantProvisioner::class)->update($record, ['name' => $record->name, 'status' => 'suspended']))
                ->successNotificationTitle('Az ügyfélpéldány felfüggesztve.'),
            Action::make('activate')->label('Újraaktiválás')->color('success')->requiresConfirmation()
                ->visible(fn (Tenant $record): bool => (int) $record->id !== 1 && $record->status === 'suspended')
                ->authorize(fn (): bool => self::canViewAny())
                ->action(fn (Tenant $record) => app(TenantProvisioner::class)->update($record, ['name' => $record->name, 'status' => 'active']))
                ->successNotificationTitle('Az ügyfélpéldány újra aktív.'),
            Action::make('impersonate')->label('Belépés a szalonba')->requiresConfirmation()
                ->modalDescription('A szalon tulajdonosaként lépsz be. A belépés naplózva lesz, és egyszer használható hivatkozással történik.')
                ->visible(fn (Tenant $record): bool => (int) $record->id !== 1 && $record->status === 'active'
                    && DB::table('salons')->where('tenant_id', $record->id)->where('demo', false)->exists())
                ->authorize(fn (): bool => self::canViewAny())
                ->action(function (Tenant $record, Component $livewire): void {
                    $response = app(TenantImpersonationController::class)->start(request(), $record);
                    $livewire->redirect($response->getTargetUrl());
                }),
            Action::make('linkSubdomain')->label('Aldomain bekötése')->requiresConfirmation()
                ->visible(fn (Tenant $record): bool => (int) $record->id !== 1 && $record->reachability_status === 'placeholder')
                ->authorize(fn (): bool => self::canViewAny())
                ->action(function (Tenant $record): void {
                    try {
                        $message = app(SubdomainLinker::class)->link($record, false);
                    } catch (\RuntimeException $exception) {
                        Notification::make()->danger()->title('Az aldomain bekötése megállt')
                            ->body(nl2br(e($exception->getMessage())))->persistent()->send();

                        return;
                    }
                    Notification::make()->success()->title('Aldomain bekötve')->body($message)->send();
                }),
            TenantOnboardingActions::check(),
            TenantOnboardingActions::invite(),
            TenantOnboardingActions::showLink(),
        ];
    }

    public static function overview(Tenant $record): string
    {
        $salon = DB::table('salons')->where('tenant_id', $record->id)->first(['published', 'enabled_locales', 'currency']);
        $bookings = DB::table('bookings')->where('tenant_id', $record->id)
            ->selectRaw('count(*) as total, max(created_at) as latest')->first();
        $services = DB::table('services')->where('tenant_id', $record->id)->count();

        return implode(' · ', [
            $salon?->published ? 'Közzétéve' : 'Előkészítés alatt',
            $services.' szolgáltatás',
            $bookings->total.' foglalás',
            'Utolsó foglalás: '.($bookings->latest ? substr($bookings->latest, 0, 10) : 'még nincs'),
            implode(', ', json_decode($salon?->enabled_locales ?? '["hu"]', true) ?: ['hu']),
            $salon?->currency ?? 'HUF',
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Indítási ellenőrzőlista')
                ->visible(fn (Tenant $record): bool => (int) $record->id !== 1)
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('launch_steps')
                        ->hiddenLabel()->state(fn (Tenant $record): array => array_values(app(TenantLaunchChecklist::class)->steps($record)))
                        ->grid(['default' => 1, 'lg' => 2])
                        ->schema([
                            TextEntry::make('title')->hiddenLabel()->weight(FontWeight::Bold),
                            TextEntry::make('ready')->hiddenLabel()->badge()->formatStateUsing(fn (bool $state): string => $state ? 'Kész' : 'Hiányzik')
                                ->color(fn (bool $state): string => $state ? 'success' : 'warning'),
                            TextEntry::make('detail')->hiddenLabel(),
                        ]),
                ]),
            TextEntry::make('name')->label('Szalon'),
            TextEntry::make('domain')->label('Webcím')->url(fn (Tenant $record): string => $record->url())->openUrlInNewTab(),
            TextEntry::make('owner_email')->label('Tulajdonos')->state(fn (Tenant $record): ?string => OwnerInvitations::ownerQuery($record)->value('email')),
            TextEntry::make('launch_status')->label('Indulási állapot')->state(fn (Tenant $record): string => app(TenantContext::class)->run($record, function (): string {
                $salon = Salon::current();

                return $salon->published ? 'Éles' : collect(app(SalonSetup::class)->steps($salon))->filter(fn (string $step): bool => $step === 'done')->count().' / 6 kész';
            })),
            TextEntry::make('subscription_label')->label(__('subscription.title'))->state(fn (Tenant $record): string => TenantSubscription::label($record)),
            TextEntry::make('subscription_plan')->label(__('subscription.plan')),
            TextEntry::make('next_billing_on')->label(__('subscription.next')),
            TextEntry::make('billing_note')->label(__('subscription.note')),
            TextEntry::make('overview')->label('Áttekintés')->state(fn (Tenant $record): string => self::overview($record)),
            TextEntry::make('reachability_status')->label('Elérhetőség')->state(fn (Tenant $record): string => TenantReachability::label($record->reachability_status)),
            TextEntry::make('invitation')->label('Meghívó')->state(fn (Tenant $record): string => OwnerInvitations::label($record)),
            TextEntry::make('last_delivery')->label('Utolsó meghívó küldése')->state(fn (Tenant $record): ?string => OwnerInvitations::lastDelivery($record))->placeholder('Még nem küldtünk meghívót.'),
        ]);
    }

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        if ($action === 'update' && (int) $record?->id === 1) {
            return Response::deny();
        }
        $allowed = auth()->user()?->is_super_admin && (int) auth()->user()->tenant_id === 1
            && ! auth()->user()->isDemoViewer() && app(TenantContext::class)->isCentralHost();

        return $allowed && in_array($action, ['viewAny', 'view', 'create', 'update'], true) ? Response::allow() : Response::deny();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTenants::route('/'),
            'create' => Pages\CreateTenant::route('/create'),
            'view' => Pages\ViewTenant::route('/{record}'),
            'edit' => Pages\EditTenant::route('/{record}/edit'),
        ];
    }
}
