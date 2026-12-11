<?php

namespace App\Http\Controllers\School;

use App\Application\Localization\TranslationService;
use App\Domain\Localization\Models\Announcement;
use App\Domain\Localization\Models\TranslationRecord;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    public function index(TranslationService $translations)
    {
        return view('school.announcements', [
            'announcements' => Announcement::with('translations.translator', 'author')->latest()->paginate(15),
            'machine' => $translations->machineAvailable(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
            'source_locale' => ['required', Rule::in(array_keys(config('siges.locales')))],
            'audience' => ['required', Rule::in(Announcement::AUDIENCES)],
        ]);
        Announcement::create($data + ['author_id' => $request->user()->id, 'published_at' => now()]);

        return back()->with('success', __('Announcement published.'));
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();

        return back()->with('success', __('Deleted.'));
    }

    public function translate(Request $request, Announcement $announcement, TranslationService $translations)
    {
        $data = $request->validate([
            'target_locale' => ['required', Rule::in(array_keys(config('siges.locales')))],
            'title' => ['nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:5000'],
        ]);
        $translations->translate($announcement, 'title', $announcement->source_locale, $data['target_locale'], $request->user(), $data['title'] ?? null);
        $translations->translate($announcement, 'body', $announcement->source_locale, $data['target_locale'], $request->user(), $data['body'] ?? null);

        return back()->with('success', __('Translation saved. The original text is unchanged.'));
    }

    public function validateTranslation(Request $request, TranslationRecord $translation, TranslationService $translations)
    {
        $translations->validate($translation, $request->user());

        return back()->with('success', __('Translation validated.'));
    }
}
