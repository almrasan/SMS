<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Files outside the public folder. Records need path, original_name, size and uploaded_by columns.
 * Callers must check access first.
 */
class PrivateFileService
{
    private const DISK = 'local';

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function store(HasMany $files, string $folder, UploadedFile $file, array $attributes, User $actor): Model
    {
        // Saved under a random name; the original name is only kept as text.
        $path = $file->store($folder, self::DISK);
        abort_if($path === false, 500, 'The file could not be saved.');

        try {
            return DB::transaction(function () use ($files, $file, $attributes, $actor, $path) {
                $record = $files->create([
                    ...$attributes,
                    'original_name' => mb_substr($file->getClientOriginalName(), -255),
                    'path' => $path,
                    'size' => $file->getSize(),
                    'uploaded_by' => $actor->id,
                ]);
                $this->audit('uploaded', $record, $actor);

                return $record;
            });
        } catch (Throwable $exception) {
            Storage::disk(self::DISK)->delete($path);
            throw $exception;
        }
    }

    /** Give an actor for sensitive files: the download is then recorded in the audit log. */
    public function download(Model $record, ?User $actor = null): StreamedResponse
    {
        abort_unless(Storage::disk(self::DISK)->exists($record->path), 404, 'This file is missing from storage.');
        if ($actor) {
            $this->audit('downloaded', $record, $actor);
        }

        return Storage::disk(self::DISK)->download($record->path, $record->original_name, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function delete(Model $record, User $actor): void
    {
        DB::transaction(function () use ($record, $actor) {
            $this->audit('deleted', $record, $actor);
            $record->delete();
        });
        Storage::disk(self::DISK)->delete($record->path);
    }

    private function audit(string $verb, Model $record, User $actor): void
    {
        $action = str(class_basename($record))->snake().'.'.$verb;
        AuditLog::record($action, $actor, $record, $record->attributesToArray());
    }
}
