<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\AdmissionInquiries\AdmissionInquiryResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\AdmissionInquiry;
use App\Models\ContactMessage;
use App\Models\News;
use App\Models\Notice;
use App\Models\Person;
use App\Models\Program;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * At-a-glance counts on the admin dashboard, so staff see the state of the
 * site the moment they log in.
 */
class OverviewStats extends StatsOverviewWidget
{
    protected static ?int $sort = -3;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_active && $user->roles()->exists();
    }

    public static function canViewSubmissions(): bool
    {
        return self::canView() && AdmissionInquiryResource::canAccess() && ContactMessageResource::canAccess();
    }

    protected function getStats(): array
    {
        abort_unless(self::canView(), 403);

        $stats = [
            Stat::make('Programmes', Program::where('is_active', true)->count())
                ->description('Active degree programmes')
                ->color('success'),
            Stat::make('Faculty members', Person::where('type', Person::TYPE_FACULTY)->where('is_active', true)->count())
                ->description('Active teaching staff')
                ->color('info'),
            Stat::make('Published news', News::where('status', 'published')->count())
                ->description('Live news articles')
                ->color('gray'),
            Stat::make('Published notices', Notice::where('status', 'published')->count())
                ->description('Live notices')
                ->color('gray'),
        ];

        if (self::canViewSubmissions()) {
            $newInquiries = AdmissionInquiry::where('status', 'new')->count();
            $newMessages = ContactMessage::where('status', 'new')->count();
            $stats[] = Stat::make('New inquiries', $newInquiries)
                ->description('Admission inquiries to review')
                ->color($newInquiries > 0 ? 'warning' : 'gray')
                ->url(AdmissionInquiryResource::getUrl('index'));
            $stats[] = Stat::make('New messages', $newMessages)
                ->description('Contact messages to review')
                ->color($newMessages > 0 ? 'warning' : 'gray')
                ->url(ContactMessageResource::getUrl('index'));
        }

        return $stats;
    }
}
