<?php

namespace App\Filament\Resources\Lecturers\Schemas;

use App\Filament\Support\ScholarFetchAction;
use App\Rules\LecturerPhoto;
use App\Support\AcademicOptions;
use App\Support\MediaDisk;
use App\Support\TrimTransparentPadding;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class LecturerForm
{
    public static function configure(Schema $schema): Schema
    {
        $syncPendidikan = function (Get $get, Set $set): void {
            $set('pendidikan_terakhir', AcademicOptions::pendidikanDariGelar(
                $get('gelar_depan'),
                $get('gelar_belakang'),
            ));
        };

        return $schema
            ->components([
                Section::make('Identitas & Foto')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        FileUpload::make('foto_path')
                            ->label('Foto Dosen')
                            ->helperText('PNG dengan background dihapus memberi hasil paling rapi. JPG/WebP diterima, foto HEIC dari iPhone dikonversi otomatis. Minimal 100×100 piksel, maksimal 20 MB.')
                            ->image()
                            ->mimeTypeMap([
                                'heic' => 'image/heic',
                                'heif' => 'image/heif',
                                'jpg' => 'image/jpeg',
                                'jpeg' => 'image/jpeg',
                                'jpe' => 'image/jpeg',
                                'jfif' => 'image/jpeg',
                                'png' => 'image/png',
                                'webp' => 'image/webp',
                            ])
                            ->rules([new LecturerPhoto])
                            ->validationMessages([
                                'max' => 'Ukuran foto maksimal 20 MB.',
                                'mimetypes' => 'Format foto harus PNG, JPG, atau WebP.',
                                'uploaded' => 'Foto gagal diunggah. Pastikan ukuran file di bawah 20 MB.',
                                'file' => 'Foto harus berupa file gambar.',
                            ])
                            ->disk(MediaDisk::name())
                            ->directory('lecturers/photos')
                            ->visibility('public')
                            ->maxSize(20480)
                            ->imagePreviewHeight('260')
                            ->saveUploadedFileUsing(function (FileUpload $component, TemporaryUploadedFile $file): ?string {
                                $path = $component->saveUploadedFile($file);

                                if ($path !== null) {
                                    $absolutePath = $component->getDisk()->path($path);

                                    if (str_ends_with(strtolower($path), '.png')) {
                                        $wasTrimmed = TrimTransparentPadding::apply($absolutePath);

                                        if (! $wasTrimmed && LecturerPhoto::isOpaquePng($absolutePath)) {
                                            Notification::make()
                                                ->title('Foto tanpa background transparan')
                                                ->body('Foto tetap tersimpan. Hapus background PNG agar tampil lebih rapi.')
                                                ->warning()
                                                ->send();
                                        }
                                    }
                                }

                                return $path;
                            })
                            ->columnSpanFull(),

                        TextInput::make('nidn')
                            ->label('NIDN')
                            ->required()
                            ->maxLength(20)
                            ->regex('/^\d{10}$/')
                            ->validationMessages([
                                'regex' => 'NIDN harus 10 digit angka.',
                            ])
                            ->unique(ignoreRecord: true),

                        TextInput::make('nip')
                            ->label('NIP')
                            ->maxLength(30)
                            ->regex('/^\d{18}$/')
                            ->validationMessages([
                                'regex' => 'NIP harus 18 digit angka.',
                            ]),

                        TextInput::make('nama')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),

                        Select::make('gelar_depan')
                            ->label('Gelar Depan')
                            ->options(AcademicOptions::gelarDepan())
                            ->placeholder('Pilih gelar depan')
                            ->live()
                            ->afterStateUpdated($syncPendidikan),

                        Select::make('gelar_belakang')
                            ->label('Gelar Belakang')
                            ->options(AcademicOptions::gelarBelakang())
                            ->placeholder('Pilih gelar belakang')
                            ->live()
                            ->afterStateUpdated($syncPendidikan),

                        Select::make('pendidikan_terakhir')
                            ->label('Pendidikan Terakhir')
                            ->options([
                                'S1' => 'S1',
                                'S2' => 'S2',
                                'S3' => 'S3',
                            ]),

                        Select::make('jenis_kelamin')
                            ->label('Jenis Kelamin')
                            ->options([
                                'L' => 'Laki-laki',
                                'P' => 'Perempuan',
                            ]),

                        Select::make('tempat_lahir')
                            ->label('Tempat Lahir')
                            ->options(fn (Get $get): array => AcademicOptions::tempatLahir()
                                + array_filter([$get('tempat_lahir') => $get('tempat_lahir')]))
                            ->searchable()
                            ->placeholder('Pilih tempat lahir'),

                        DatePicker::make('tanggal_lahir')
                            ->label('Tanggal Lahir')
                            ->displayFormat('d/m/Y')
                            ->minDate('1940-01-01')
                            ->maxDate(now()),
                    ]),

                Section::make('Kontak')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('email_kampus')
                            ->label('Email Kampus')
                            ->email()
                            ->maxLength(255),

                        TextInput::make('email_pribadi')
                            ->label('Email Pribadi')
                            ->email()
                            ->maxLength(255),

                        TextInput::make('no_hp')
                            ->label('No. HP')
                            ->tel()
                            ->maxLength(30)
                            ->regex('/^[0-9+\-\s()]{8,20}$/')
                            ->validationMessages([
                                'regex' => 'Nomor HP hanya boleh angka, spasi, +, -, dan tanda kurung (8-20 karakter).',
                            ]),

                        Textarea::make('alamat')
                            ->label('Alamat')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Akademik')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('jabatan_fungsional')
                            ->label('Jabatan Fungsional')
                            ->options([
                                'Asisten Ahli' => 'Asisten Ahli',
                                'Lektor' => 'Lektor',
                                'Lektor Kepala' => 'Lektor Kepala',
                                'Guru Besar' => 'Guru Besar',
                            ])
                            ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                if ($value === 'Guru Besar' && $get('pendidikan_terakhir') !== 'S3') {
                                    $fail('Jabatan Guru Besar mensyaratkan pendidikan terakhir S3.');
                                }
                            }),

                        Select::make('bidang_keahlian')
                            ->label('Bidang Keahlian')
                            ->options(fn (Get $get): array => AcademicOptions::bidangKeahlian()
                                + array_filter([$get('bidang_keahlian') => $get('bidang_keahlian')]))
                            ->searchable()
                            ->placeholder('Pilih bidang keahlian'),

                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'aktif' => 'Aktif',
                                'tugas belajar' => 'Tugas Belajar',
                                'pensiun' => 'Pensiun',
                                'nonaktif' => 'Nonaktif',
                            ])
                            ->default('aktif'),

                        DatePicker::make('tanggal_bergabung')
                            ->label('Tanggal Bergabung')
                            ->displayFormat('d/m/Y')
                            ->minDate(fn (Get $get) => $get('tanggal_lahir') ?: '1940-01-01')
                            ->maxDate(now()),
                    ]),

                Section::make('Profil')
                    ->columns(1)
                    ->columnSpanFull()
                    ->schema([
                        Textarea::make('bio')
                            ->label('Bio / Ringkasan Profil')
                            ->rows(6)
                            ->columnSpanFull(),

                        Toggle::make('is_published')
                            ->label('Tampilkan di situs publik')
                            ->default(true),
                    ]),

                Section::make('Tautan')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('scholar_url')
                            ->label('Google Scholar')
                            ->url()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->suffixAction(ScholarFetchAction::make()),

                        TextInput::make('scopus_id')
                            ->label('Scopus ID')
                            ->maxLength(50),

                        TextInput::make('orcid_id')
                            ->label('ORCID ID')
                            ->maxLength(19)
                            ->regex('/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/')
                            ->validationMessages([
                                'regex' => 'Format ORCID: 0000-0000-0000-0000 (digit terakhir boleh X).',
                            ]),

                        TextInput::make('sinta_id')
                            ->label('SINTA ID')
                            ->maxLength(50),

                        TextInput::make('linkedin_url')
                            ->label('LinkedIn')
                            ->url()
                            ->maxLength(255),

                        Hidden::make('pending_publications')
                            ->default([]),
                    ]),

                Section::make('Berkas & Tampilan')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        FileUpload::make('cv_path')
                            ->label('CV (PDF)')
                            ->acceptedFileTypes(['application/pdf'])
                            ->disk(MediaDisk::name())
                            ->directory('lecturers/cv')
                            ->visibility('public')
                            ->maxSize(8192)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
