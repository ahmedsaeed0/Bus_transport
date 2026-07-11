<?php

namespace App\Filament\Resources\Students\Schemas;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Enums\StudyPeriod;
use App\Models\UniversityBranch;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')->relationship('user', 'name')->required(),
                Select::make('university_id')->relationship('university', 'name')->required(),
                Select::make('university_branch_id')
                    ->label('University Branch')
                    ->options(fn () => UniversityBranch::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                Select::make('area_id')->relationship('area', 'name')->required(),
                Select::make('driver_id')->relationship('driver', 'id')->searchable()->nullable(),
                Select::make('study_period')->options(StudyPeriod::class)->default('morning')->required(),
                Select::make('service_type')->options(ServiceType::class)->default('outbound')->required(),
                Textarea::make('address')->required()->columnSpanFull(),
                TextInput::make('latitude')->required()->numeric(),
                TextInput::make('longitude')->required()->numeric(),
                FileUpload::make('landmark_image_path')->image()->required(),
                Textarea::make('notes')->columnSpanFull(),
                Select::make('application_status')->options(ApplicationStatus::class)->default('draft')->required(),
                Textarea::make('rejection_reason')->columnSpanFull(),
                Select::make('payment_status')->options(PaymentStatus::class)->default('unpaid')->required(),
            ]);
    }
}
