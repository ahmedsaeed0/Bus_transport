<?php

namespace App\Filament\Resources\Students\Schemas;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Models\Driver;
use App\Models\Student;
use App\Models\UniversityBranch;
use App\Models\UniversityTransportSchedule;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('الطالبة')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->required(),
                Select::make('university_id')
                    ->label('الجامعة')
                    ->relationship('university', 'name')
                    ->searchable()
                    ->live()
                    ->required(),
                Select::make('university_branch_id')
                    ->label('فرع الجامعة')
                    ->options(fn () => UniversityBranch::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                Select::make('area_id')
                    ->label('منطقة السكن')
                    ->relationship('area', 'name')
                    ->searchable()
                    ->required(),
                Select::make('driver_id')
                    ->label('السائق')
                    ->options(fn () => Driver::query()
                        ->with('user')
                        ->orderBy('id')
                        ->get()
                        ->mapWithKeys(fn (Driver $driver) => [$driver->id => $driver->user?->name ?? ('سائق رقم '.$driver->id)]))
                    ->searchable()
                    ->nullable(),
                Select::make('service_type')
                    ->label('نوع الترحيل')
                    ->options(ServiceType::class)
                    ->default('outbound')
                    ->required(),
                Select::make('transport_schedule_id')
                    ->label('موعد الترحيل')
                    ->options(fn (Get $get) => UniversityTransportSchedule::query()
                        ->where('university_id', $get('university_id'))
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->get()
                        ->mapWithKeys(fn (UniversityTransportSchedule $schedule) => [$schedule->id => $schedule->displayName()]))
                    ->searchable()
                    ->nullable(),
                Textarea::make('address')
                    ->label('العنوان / وصف البيت')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('latitude')
                    ->label('خط العرض')
                    ->required()
                    ->numeric()
                    ->visibleOn('create'),
                TextInput::make('longitude')
                    ->label('خط الطول')
                    ->required()
                    ->numeric()
                    ->visibleOn('create'),
                Hidden::make('latitude')
                    ->required()
                    ->visibleOn('edit'),
                Hidden::make('longitude')
                    ->required()
                    ->visibleOn('edit'),
                Html::make(fn (?Student $record): HtmlString => self::locationAndLandmarkPreview($record))
                    ->visibleOn('edit')
                    ->columnSpanFull(),
                FileUpload::make('landmark_image_path')
                    ->label('تغيير صورة المعلم البارز')
                    ->disk('public')
                    ->directory('student-landmarks')
                    ->visibility('public')
                    ->image()
                    ->required(),
                Textarea::make('notes')
                    ->label('ملاحظات')
                    ->columnSpanFull(),
                Select::make('application_status')
                    ->label('حالة الطلب')
                    ->options(ApplicationStatus::class)
                    ->default('draft')
                    ->required(),
                Textarea::make('rejection_reason')
                    ->label('سبب الرفض')
                    ->columnSpanFull(),
                Select::make('payment_status')
                    ->label('حالة الدفع')
                    ->options(PaymentStatus::class)
                    ->default('unpaid')
                    ->required(),
            ]);
    }

    private static function locationAndLandmarkPreview(?Student $student): HtmlString
    {
        if (! $student?->latitude || ! $student?->longitude) {
            return new HtmlString('<div style="padding: 14px; border: 1px solid #f2caca; border-radius: 14px; color: #991b1b; background: #fff7f7;">لا يوجد موقع محفوظ لهذه الطالبة.</div>');
        }

        $mapUrl = e(self::mapEmbedUrl((float) $student->latitude, (float) $student->longitude));
        $openMapUrl = e('https://www.google.com/maps?q='.$student->latitude.','.$student->longitude);
        $imageUrl = self::landmarkImageSource($student);

        $imageHtml = $imageUrl
            ? '<img src="'.$imageUrl.'" alt="صورة المعلم البارز" style="width: 100%; height: 260px; object-fit: cover; border-radius: 16px; border: 1px solid #e5e7eb;">'
            : '<div style="height: 260px; display: grid; place-items: center; border-radius: 16px; border: 1px dashed #d1d5db; color: #6b7280; background: #f9fafb;">لا توجد صورة معلم محفوظة</div>';

        return new HtmlString(<<<HTML
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; margin-top: 8px;">
    <div>
        <div style="font-weight: 700; margin-bottom: 8px;">موقع البيت على الخريطة</div>
        <iframe src="{$mapUrl}" style="width: 100%; height: 260px; border: 1px solid #e5e7eb; border-radius: 16px;" loading="lazy"></iframe>
        <a href="{$openMapUrl}" target="_blank" rel="noopener" style="display: inline-flex; margin-top: 8px; color: #b45309; font-weight: 700;">فتح الموقع في Google Maps</a>
    </div>
    <div>
        <div style="font-weight: 700; margin-bottom: 8px;">صورة المعلم البارز</div>
        {$imageHtml}
    </div>
</div>
HTML);
    }

    private static function mapEmbedUrl(float $latitude, float $longitude): string
    {
        $padding = 0.01;
        $left = $longitude - $padding;
        $right = $longitude + $padding;
        $top = $latitude + $padding;
        $bottom = $latitude - $padding;

        return "https://www.openstreetmap.org/export/embed.html?bbox={$left}%2C{$bottom}%2C{$right}%2C{$top}&layer=mapnik&marker={$latitude}%2C{$longitude}";
    }

    private static function landmarkImageSource(Student $student): ?string
    {
        if (! $student->landmark_image_path) {
            return null;
        }

        $storage = Storage::disk('public');

        if (! $storage->exists($student->landmark_image_path)) {
            return null;
        }

        $mimeType = $storage->mimeType($student->landmark_image_path) ?: 'image/jpeg';
        $contents = $storage->get($student->landmark_image_path);

        return e("data:{$mimeType};base64,".base64_encode($contents));
    }
}
