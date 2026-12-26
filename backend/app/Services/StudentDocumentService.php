<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StudentDocumentService
{
    private const DISK = 'local';

    public function store(Student $student, UploadedFile $file, string $type, User $actor): StudentDocument
    {
        // Saved under a random name; the original name is only kept as text.
        $path = $file->store("student-documents/{$student->id}", self::DISK);
        abort_if($path === false, 500, 'The file could not be saved.');

        try {
            return DB::transaction(function () use ($student, $file, $type, $actor, $path) {
                $document = $student->documents()->create([
                    'type' => $type,
                    'original_name' => mb_substr($file->getClientOriginalName(), -255),
                    'path' => $path,
                    'size' => $file->getSize(),
                    'uploaded_by' => $actor->id,
                ]);
                $this->audit('uploaded', $document, $actor);

                return $document;
            });
        } catch (Throwable $exception) {
            Storage::disk(self::DISK)->delete($path);
            throw $exception;
        }
    }

    public function download(StudentDocument $document, User $actor): StreamedResponse
    {
        abort_unless(Storage::disk(self::DISK)->exists($document->path), 404, 'This file is missing from storage.');
        $this->audit('downloaded', $document, $actor);

        return Storage::disk(self::DISK)->download($document->path, $document->original_name, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function delete(StudentDocument $document, User $actor): void
    {
        DB::transaction(function () use ($document, $actor) {
            $this->audit('deleted', $document, $actor);
            $document->delete();
        });
        Storage::disk(self::DISK)->delete($document->path);
    }

    private function audit(string $verb, StudentDocument $document, User $actor): void
    {
        AuditLog::record("student_document.$verb", $actor, $document, $document->only('student_id', 'type', 'original_name'));
    }
}
