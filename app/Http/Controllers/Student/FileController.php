<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LessonFile;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
  public function download(LessonFile $file)
    {
        // Free files — anyone can download (even guests)
        if (!$file->is_free) {
            // Must be logged in and enrolled
            if (!auth()->check()) {
                return redirect()->route('login')->with('error', 'Please login to download this file.');
            }
            if (!auth()->user()->isAdmin() && !auth()->user()->isEnrolledIn($file->course_id)) {
                return redirect()->route('course.show', $file->course->slug)
                    ->with('error', 'Enroll in this course to download files.');
            }
        }

        // የተለያዩ የዲቪ አቃፊዎችን ማረጋገጫ (Public Disk ወይም Local Storage)
        $filePath = $file->file_path;
        
        $fullPath = null;
        if (Storage::disk('public')->exists($filePath)) {
            $fullPath = Storage::disk('public')->path($filePath);
        } elseif (file_exists(storage_path('app/' . $filePath))) {
            $fullPath = storage_path('app/' . $filePath);
        } elseif (file_exists(public_path('storage/' . $filePath))) {
            $fullPath = public_path('storage/' . $filePath);
        }

        if (!$fullPath || !file_exists($fullPath)) {
            // ፋይሉ የት እንደጠፋ ለማወቅ ሎግ መፃፍ እንችላለን
            \Log::error("Download 404: File not found on disk. Path in DB: " . $filePath);
            abort(404, 'File not found on server');
        }

        $fileName = $file->title . '.' . $file->file_type;

        return response()->download($fullPath, $fileName);
    }
}
