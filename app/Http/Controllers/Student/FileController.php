<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LessonFile;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    public function download(LessonFile $file)
    {
        // 1. Free ፋይል ካልሆነ የተማሪውን መመዝገብ (Enrollment) ማረጋገጥ
        if (!$file->is_free) {
            if (!auth()->check()) {
                return redirect()->route('login')->with('error', 'Please login to download this file.');
            }
            if (!auth()->user()->isAdmin() && !auth()->user()->isEnrolledIn($file->course_id)) {
                return redirect()->route('course.show', $file->course->slug)
                    ->with('error', 'Enroll in this course to download files.');
            }
        }

        // 2. ፋይሉ ያለው በ Cloudflare R2 (s3) ስለሆነ ዱካውን (Path) እናረጋግጣለን
        $path = $file->file_path;

        if (!$path || !Storage::disk('s3')->exists($path)) {
            abort(404, 'File not found on Cloudflare R2 storage.');
        }

        // 3. ከ Cloudflare R2 ደህንነቱ የተጠበቀ ጊዜያዊ ሊንክ (Temporary URL) ማመንጨት 
        // (ወይም R2 bucket-ህ Public ከሆነ Storage::disk('s3')->url($path) ማለት ይቻላል)
        $url = Storage::disk('s3')->temporaryUrl(
            $path, now()->addMinutes(30)
        );

        // 4. ተማሪውን በቀጥታ ወደ Cloudflare ፋይል ሊንክ ማዞር (Redirect)
        return redirect()->away($url);
    }
}
