<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VideoController extends Controller
{
    public function upload(Request $request, Lesson $lesson)
    {
        $request->validate([
            'video' => 'required|file|mimetypes:video/mp4,video/webm,video/ogg,video/avi,video/mov,video/mkv|max:512000', // 500MB
        ]);

        // 1. የቆየውን ቪዲዮ ከትክክለኛው ስቶሬጅ መሰረዝ (አሮጌ ከሆነ s3፣ አዲስ ከሆነ s3_new)
        if ($lesson->video_path) {
            $disk = str_contains($lesson->video_path, 's3_new') ? 's3_new' : 's3';
            // ከፈለክ በዳታቤዝ ውስጥ 'disk' የሚል ኮለም ጨምሮ መቆጣጠር ይቻላል፣ 
            // ለአሁን ግን አሮጌውን በ s3 እንለዋለን
            if (Storage::disk('s3')->exists($lesson->video_path)) {
                Storage::disk('s3')->delete($lesson->video_path);
            } elseif (Storage::disk('s3_new')->exists($lesson->video_path)) {
                Storage::disk('s3_new')->delete($lesson->video_path);
            }
        }

        // 2. 🚀 አዲሱን ቪዲዮ በቀጥታ ወደ አዲሱ Cloudflare R2 ('s3_new') 'videos' ፎልደር መጫን
        $path = $request->file('video')->store('videos', 's3_new');

        $lesson->update([
            'video_path' => $path,
            'video_type' => 'local',
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Video uploaded to new Cloudflare R2!']);
        }

        return back()->with('success', 'Video uploaded successfully!');
    }

    public function stream(Lesson $lesson)
    {
        // Check enrollment
        if (!auth()->user()->isAdmin() && !auth()->user()->isEnrolledIn($lesson->course_id)) {
            abort(403);
        }

        if (!$lesson->video_path) {
            abort(404, 'Video not found');
        }

        // 3. ቪዲዮው ያለው የትኛው ዲስክ ላይ እንደሆነ ቼክ በማድረግ ከዛው እናመጣዋለን (Backward Compatibility)
        $disk = 's3'; // ነባሩ አሮጌ ዲስክ
        if (Storage::disk('s3_new')->exists($lesson->video_path)) {
            $disk = 's3_new'; // አዲሱ ዲስክ ላይ ከሆነ
        }

        if (!Storage::disk($disk)->exists($lesson->video_path)) {
            abort(404, 'Video file not found on storage');
        }

        // ጊዜያዊ ደህንነቱ የተጠበቀ ሊንክ ከትክክለኛው ስቶሬጅ እናመነጫለን
        $url = Storage::disk($disk)->temporaryUrl($lesson->video_path, now()->addHours(2));

        return redirect()->secure($url);
    }

    public function delete(Lesson $lesson)
    {
        if ($lesson->video_path) {
            // 4. ቪዲዮው ሲሰረዝ ከየትኛው ስቶሬጅ መጥፋት እንዳለበት ፈልጎ ያጠፋል
            if (Storage::disk('s3')->exists($lesson->video_path)) {
                Storage::disk('s3')->delete($lesson->video_path);
            } elseif (Storage::disk('s3_new')->exists($lesson->video_path)) {
                Storage::disk('s3_new')->delete($lesson->video_path);
            }

            $lesson->update(['video_path' => null, 'video_type' => 'youtube']);
        }
        return back()->with('success', 'Video deleted!');
    }
}
