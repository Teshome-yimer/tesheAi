<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LessonFile;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    public function download(LessonFile $file)
    {
        // Free files — anyone can download
        if (!$file->is_free) {
            if (!auth()->check()) {
                return redirect()->route('login')->with('error', 'Please login to download this file.');
            }
            if (!auth()->user()->isAdmin() && !auth()->user()->isEnrolledIn($file->course_id)) {
                return redirect()->route('course.show', $file->course->slug)
                    ->with('error', 'Enroll in this course to download files.');
            }
        }

        $path = ltrim($file->file_path, '/');

        // ትክክለኛውን የፋይል ዱካ በ Storage facade ማግኘት
        $fullPath = null;

        if (Storage::disk('public')->exists($path)) {
            $fullPath = Storage::disk('public')->path($path);
        } elseif (file_exists(storage_path('app/public/' . $path))) {
            $fullPath = storage_path('app/public/' . $path);
        } elseif (file_exists(storage_path('app/' . $path))) {
            $fullPath = storage_path('app/' . $path);
        }

        if (!$fullPath || !file_exists($fullPath)) {
            abort(404, 'File not found on disk path: ' . $path);
        }

        $fileName = ($file->title ?? 'download') . '.' . ($file->file_type ?? 'pdf');

        return response()->download($fullPath, $fileName);
    }
}
