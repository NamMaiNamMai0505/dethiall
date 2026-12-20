<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $paths = DB::table('scientific_research_files')->pluck('file_path')
            ->merge(DB::table('scientific_research_repository_documents')->pluck('file_path'))
            ->merge(Storage::disk('public')->allFiles('scientific-research/registration'))
            ->merge(Storage::disk('public')->allFiles('scientific-research/result'))
            ->merge(Storage::disk('public')->allFiles('scientific-research/repository'))
            ->filter(fn ($path) => is_string($path) && str_starts_with($path, 'scientific-research/'))
            ->unique();

        foreach ($paths as $path) {
            if (! Storage::disk('public')->exists($path)) {
                continue;
            }

            if (! Storage::disk('local')->exists($path)) {
                $stream = Storage::disk('public')->readStream($path);
                if ($stream === false) {
                    throw new RuntimeException('Không đọc được tệp NCKH: '.$path);
                }

                try {
                    if (! Storage::disk('local')->writeStream($path, $stream)) {
                        throw new RuntimeException('Không chuyển được tệp NCKH: '.$path);
                    }
                } finally {
                    fclose($stream);
                }
            }

            if (! Storage::disk('public')->delete($path)) {
                throw new RuntimeException('Không xóa được bản công khai của tệp NCKH: '.$path);
            }
        }
    }

    public function down(): void
    {
        // Tệp riêng tư không được đưa trở lại ổ công khai khi rollback.
    }
};
