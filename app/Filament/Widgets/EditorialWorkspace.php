<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\HomepageSettings;
use App\Filament\Resources\AdmissionInquiries\AdmissionInquiryResource;
use App\Filament\Resources\Departments\DepartmentResource;
use App\Filament\Resources\FacultyMembers\FacultyMemberResource;
use App\Filament\Resources\GalleryAlbums\GalleryAlbumResource;
use App\Filament\Resources\MenuItems\MenuItemResource;
use App\Filament\Resources\News\NewsResource;
use App\Filament\Resources\Notices\NoticeResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Programs\ProgramResource;
use App\Filament\Resources\Sliders\SliderResource;
use App\Models\User;
use Filament\Widgets\Widget;

final class EditorialWorkspace extends Widget
{
    protected string $view = 'filament.widgets.editorial-workspace';

    protected static ?int $sort = -4;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_active && $user->roles()->exists();
    }

    /** @return list<array{title: string, note: string, url: string}> */
    public function tasks(): array
    {
        abort_unless(self::canView(), 403);

        $items = [];
        if (HomepageSettings::canAccess()) {
            $items[] = [
                'title' => 'Homepage text',
                'note' => 'Welcome, section headings and recognition.',
                'url' => HomepageSettings::getUrl(),
            ];
        }

        foreach ([
            [NoticeResource::class, 'Notices', 'Publish official announcements and circulars.'],
            [NewsResource::class, 'News', 'Write and update campus stories.'],
            [PageResource::class, 'Pages', 'Maintain university information and office pages.'],
            [SliderResource::class, 'Hero photographs', 'Manage photographs, order and display focus.'],
            [GalleryAlbumResource::class, 'Gallery', 'Organize albums and campus photographs.'],
            [DepartmentResource::class, 'Departments', 'Maintain department information.'],
            [ProgramResource::class, 'Programmes', 'Manage degree and admission information.'],
            [FacultyMemberResource::class, 'Faculty profiles', 'Keep teaching staff profiles accurate.'],
            [MenuItemResource::class, 'Navigation', 'Manage menu labels and links.'],
            [AdmissionInquiryResource::class, 'Admission inquiries', 'Review prospective student inquiries.'],
        ] as [$resource, $title, $note]) {
            if (! $resource::canAccess()) {
                continue;
            }

            $items[] = [
                'title' => $title,
                'note' => $note,
                'url' => $resource::getUrl('index'),
            ];
        }

        return $items;
    }

    protected function getViewData(): array
    {
        return ['tasks' => $this->tasks()];
    }
}
