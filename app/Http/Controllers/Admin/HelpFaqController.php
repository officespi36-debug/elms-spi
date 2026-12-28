<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HelpFaq;
use App\Services\DiscussionDesk;
use App\Services\HelpService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The common questions shown on the students' help page. */
class HelpFaqController extends Controller
{
    public function store(Request $request)
    {
        HelpService::ready();
        HelpFaq::create($this->read($request) + ['position' => (int) HelpFaq::max('position') + 1]);

        return back()->with('success', 'បានបន្ថែមសំណួរ។ (The question is added.)');
    }

    public function update(Request $request, HelpFaq $faq)
    {
        $faq->update($this->read($request));

        return back()->with('success', 'បានរក្សាទុក។ (Saved.)');
    }

    public function destroy(HelpFaq $faq)
    {
        $faq->delete();

        return back()->with('success', 'បានលុបសំណួរ។ (The question is deleted.)');
    }

    private function read(Request $request): array
    {
        return $request->validate([
            'category' => ['required', Rule::in(DiscussionDesk::TICKET_CATEGORIES)],
            'question_km' => ['required', 'string', 'max:250'],
            'question_en' => ['nullable', 'string', 'max:250'],
            'answer_km' => ['required', 'string', 'max:3000'],
            'answer_en' => ['nullable', 'string', 'max:3000'],
            'published' => ['required', 'boolean'],
        ], [
            'question_km.*' => 'សូមសរសេរសំណួរជាភាសាខ្មែរ។ (Write the question in Khmer.)',
            'answer_km.*' => 'សូមសរសេរចម្លើយជាភាសាខ្មែរ។ (Write the answer in Khmer.)',
        ]);
    }
}
