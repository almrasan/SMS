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
     * mimes checks the content and extensions the name; both must be allowed.
     *
     * @param  array<int, string>  $extensions
     * @return array<int, string>
     */
    public static function rules(array $extensions, int $maxMb): array
    {
        $list = implode(',', $extensions);

        return ['required', 'file', "mimes:$list", "extensions:$list", 'max:'.$maxMb * 1024];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function store(HasMany $files, string $folder, UploadedFile $file, array $attributes, User $actor): Model
    {
        return $this->save($files->make($attributes), $folder, $file, $actor, 'uploaded');
    }

    /** The old file is removed only after the new one is safely recorded. */
    public function replace(Model $record, string $folder, UploadedFile $file, User $actor): Model
    {
        $old = $record->path;
        $this->save($record, $folder, $file, $actor, 'replaced');
        Storage::disk(self::DISK)->delete($old);

        return $record;
    }

    private function save(Model $record, string $folder, UploadedFile $file, User $actor, string $verb): Model
    {
        // Saved under a random name; the original name is only kept as text.
        $path = $file->store($folder, self::DISK);
        abort_if($path === false, 500, 'The file could not be saved.');

        try {
            return DB::transaction(function () use ($record, $file, $actor, $path, $verb) {
                $record->fill([
                    'original_name' => mb_substr($file->getClientOriginalName(), -255),
                    'path' => $path,
                    'size' => $file->getSize(),
                    'uploaded_by' => $actor->id,
                ])->save();
                $this->audit($verb, $record, $actor);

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
