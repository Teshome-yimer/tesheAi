<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LessonFile;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    public function download(LessonFile $file)
    {
        // 1. የፋይሉን ትክክለኛ  getpath ማግኘት
        $path = $file->file_path;

        // 2. ፋይሉ በየትኛውም ዲስክ ላይ እንዳለ በነፃነት መፈለግ (Public ወይም Storage)
        $fullPath = null;
        
        if ($path) {
            if (Storage::disk('public')->exists($path)) {
                $fullPath = Storage::disk('public')->path($path);
            } elseif (file_exists(storage_path('app/public/' . $path))) {
                $fullPath = storage_path('app/public/' . $path);
            } elseif (file_exists(storage_path('app/' . $path))) {
                $fullPath = storage_path('app/' . $path);
            } elseif (file_exists(public_path('storage/' . $path))) {
                $fullPath = public_path('storage/' . $path);
            } elseif (file_exists($path)) {
                $fullPath = $path;
            }
        }

        // 3. ፋይሉ ከጠፋ ወይም ካልተገኘ ዝርዝር መልእክት እናሳያለን (404 ፋንታ)
        if (!$fullPath || !file_exists($fullPath)) {
            return response()->json([
                'error' => 'File not found on disk!',
                'db_path' => $path,
                'checked_id' => $file->id
            ], 404);
        }

        $fileName = ($file->title ?? 'download') . '.' . ($file->file_type ?? 'pdf');

        return response()->download($fullPath, $fileName);
    }
}
